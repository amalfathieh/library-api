<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Loan\ReturnLoanRequest;
use App\Http\Requests\Loan\StoreLoanRequest;
use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    public function __construct(private readonly LoanService $loanService) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $query = Loan::query()
            ->select(['id', 'book_id', 'user_id', 'borrowed_at', 'due_date', 'returned_at'])
            ->with([
                'book:id,title,author,isbn',
                'user:id,name,email',
            ])
            ->latest('borrowed_at');

        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        $paginator = $query->paginate($perPage);

        return ApiResponse::paginated($paginator, 'Loans retrieved successfully.');
    }

    public function overdue(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $paginator = $this->loanService->getOverdueLoans($perPage);

        return ApiResponse::paginated($paginator, 'Overdue loans retrieved successfully.');
    }

    public function store(StoreLoanRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $book = Book::query()->findOrFail($validated['book_id']);
        $member = User::query()->findOrFail($validated['user_id']);

        $loan = $this->loanService->borrowBook(
            $book,
            $member,
            $validated['borrowed_at'] ?? null
        );

        return ApiResponse::success($loan, 'Book borrowed successfully.', 201);
    }

    public function returnLoan(ReturnLoanRequest $request, Loan $loan): JsonResponse
    {
        $updatedLoan = $this->loanService->returnBook(
            $loan,
            $request->validated('returned_at')
        );

        return ApiResponse::success($updatedLoan, 'Book returned successfully.');
    }
}
