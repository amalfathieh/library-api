<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoanRulesTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
    }

    private function createMember(string $email = 'member@test.com'): User
    {
        return User::create([
            'name' => 'Member User',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => 'member',
        ]);
    }

    private function createBook(string $isbn, bool $available = true): Book
    {
        return Book::create([
            'title' => 'Book ' . $isbn,
            'author' => 'Author',
            'isbn' => $isbn,
            'is_available' => $available,
        ]);
    }

    public function test_member_cannot_exceed_three_active_loans(): void
    {
        $admin = $this->createAdmin();
        $member = $this->createMember();

        $books = [
            $this->createBook('ISBN-1'),
            $this->createBook('ISBN-2'),
            $this->createBook('ISBN-3'),
            $this->createBook('ISBN-4'),
        ];

        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($admin, 'sanctum')
                ->postJson('/api/loans', [
                    'book_id' => $books[$i]->id,
                    'user_id' => $member->id,
                ])
                ->assertStatus(201);
        }

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/loans', [
                'book_id' => $books[3]->id,
                'user_id' => $member->id,
            ]);

        $response->assertStatus(422);
        $this->assertTrue($books[3]->fresh()->is_available);
    }

    public function test_cannot_borrow_unavailable_book_and_return_restores_availability(): void
    {
        $admin = $this->createAdmin();
        $member1 = $this->createMember('m1@test.com');
        $member2 = $this->createMember('m2@test.com');
        $book = $this->createBook('ISBN-100');

        $loanResponse = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/loans', [
                'book_id' => $book->id,
                'user_id' => $member1->id,
            ])
            ->assertStatus(201);

        $loanId = $loanResponse->json('data.id');

        // محاولة إعارة نفس الكتاب وهو غير متاح
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/loans', [
                'book_id' => $book->id,
                'user_id' => $member2->id,
            ])
            ->assertStatus(422);

        // إرجاع الكتاب وإعادة إتاحته
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/loans/{$loanId}/return")
            ->assertStatus(200);

        $this->assertTrue($book->fresh()->is_available);
    }

    public function test_overdue_endpoint_returns_member_name_and_overdue_days(): void
    {
        $admin = $this->createAdmin();
        $member = $this->createMember('late@test.com');
        $book = $this->createBook('ISBN-200', false);

        Loan::create([
            'book_id' => $book->id,
            'user_id' => $member->id,
            'borrowed_at' => now()->subDays(18),
            'due_date' => now()->subDays(4),
            'returned_at' => null,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/loans/overdue')
            ->assertStatus(200);

        $response->assertJsonFragment([
            'member_name' => 'Member User',
            'overdue_days' => 4,
        ]);
    }
}
