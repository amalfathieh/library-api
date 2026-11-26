<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class LoanService
{
    public const MAX_ACTIVE_LOANS = 3;
    public const LOAN_DURATION_DAYS = 14;

    public function borrowBook(Book $book, User $member, ?string $borrowedAt = null): Loan
    {
        $borrowDate = $borrowedAt ? now()->parse($borrowedAt) : now();

        return DB::transaction(function () use ($book, $member, $borrowDate): Loan {
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->id);
            $lockedMember = User::query()
                ->select(['id', 'name', 'email', 'role'])
                ->lockForUpdate()
                ->findOrFail($member->id);

            $this->ensureMemberCanBorrow($lockedMember);
            $this->ensureBookIsAvailable($lockedBook);

            $loan = Loan::query()->create([
                'book_id' => $lockedBook->id,
                'user_id' => $lockedMember->id,
                'borrowed_at' => $borrowDate,
                'due_date' => $borrowDate->copy()->addDays(self::LOAN_DURATION_DAYS),
            ]);

            $lockedBook->update(['is_available' => false]);

            return $loan->load([
                'book:id,title,author,isbn,is_available',
                'user:id,name,email,role',
            ]);
        });
    }

    public function returnBook(Loan $loan, ?string $returnedAt = null): Loan
    {
        $returnDate = $returnedAt ? now()->parse($returnedAt) : now();

        return DB::transaction(function () use ($loan, $returnDate): Loan {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            if ($lockedLoan->returned_at !== null) {
                throw new BusinessRuleException('This loan is already returned.');
            }

            $lockedLoan->update(['returned_at' => $returnDate]);

            Book::query()
                ->whereKey($lockedLoan->book_id)
                ->update(['is_available' => true]);

            return $lockedLoan->fresh([
                'book:id,title,author,isbn,is_available',
                'user:id,name,email,role',
            ]);
        });
    }

    public function getOverdueLoans(int $perPage = 15): LengthAwarePaginator
    {
        $now = now();

        $paginator = Loan::query()
            ->select(['id', 'book_id', 'user_id', 'borrowed_at', 'due_date', 'returned_at'])
            ->with([
                'user:id,name,email',
                'book:id,title,isbn',
            ])
            ->whereNull('returned_at')
            ->where('due_date', '<', $now)
            ->orderBy('due_date')
            ->paginate($perPage);

        $paginator->through(fn (Loan $loan) => [
            'loan_id' => $loan->id,
            'member_name' => $loan->user->name,
            'member_email' => $loan->user->email,
            'book_title' => $loan->book->title,
            'book_isbn' => $loan->book->isbn,
            'borrowed_at' => $loan->borrowed_at->toDateTimeString(),
            'due_date' => $loan->due_date->toDateTimeString(),
            'overdue_days' => max(1, (int) $loan->due_date->diffInDays($now)),
        ]);

        return $paginator;
    }

    private function ensureMemberCanBorrow(User $member): void
    {
        if ($member->role !== 'member') {
            throw new BusinessRuleException('Loans can only be assigned to member accounts.');
        }

        $activeLoansCount = Loan::query()
            ->where('user_id', $member->id)
            ->whereNull('returned_at')
            ->count();

        if ($activeLoansCount >= self::MAX_ACTIVE_LOANS) {
            throw new BusinessRuleException(
                'Member has reached the maximum limit of ' . self::MAX_ACTIVE_LOANS . ' active loans.'
            );
        }
    }

    private function ensureBookIsAvailable(Book $book): void
    {
        $hasActiveLoan = Loan::query()
            ->where('book_id', $book->id)
            ->whereNull('returned_at')
            ->exists();

        if (! $book->is_available || $hasActiveLoan) {
            throw new BusinessRuleException('Book is currently unavailable for loan.');
        }
    }
}
