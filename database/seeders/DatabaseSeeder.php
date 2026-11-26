<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. المشرف
        $admin = User::create([
            'name' => 'أحمد المشرف',
            'email' => 'admin@library.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // 2. الأعضاء
        $member1 = User::create([
            'name' => 'سارة العضوة',
            'email' => 'sara@library.test',
            'password' => Hash::make('password'),
            'role' => 'member',
        ]);

        $member2 = User::create([
            'name' => 'عمر العضو',
            'email' => 'omar@library.test',
            'password' => Hash::make('password'),
            'role' => 'member',
        ]);

        // 3. الكتب
        $book1 = Book::create([
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'isbn' => '9780132350884',
            'is_available' => true,
        ]);

        $book2 = Book::create([
            'title' => 'Designing Data-Intensive Applications',
            'author' => 'Martin Kleppmann',
            'isbn' => '9781449373320',
            'is_available' => false, // معار حالياً
        ]);

        $book3 = Book::create([
            'title' => 'The Pragmatic Programmer',
            'author' => 'Andrew Hunt',
            'isbn' => '9780135957059',
            'is_available' => false, // معار ومتأخر
        ]);

        $book4 = Book::create([
            'title' => 'Refactoring',
            'author' => 'Martin Fowler',
            'isbn' => '9780134757599',
            'is_available' => true,
        ]);

        // 4. الإعارات
        // إعارة نشطة ضمن المدة
        Loan::create([
            'book_id' => $book2->id,
            'user_id' => $member1->id,
            'borrowed_at' => now()->subDays(5),
            'due_date' => now()->addDays(9),
            'returned_at' => null,
        ]);

        // إعارة متأخرة (مرت عليها 19 يوماً، أي متأخرة 5 أيام)
        Loan::create([
            'book_id' => $book3->id,
            'user_id' => $member2->id,
            'borrowed_at' => now()->subDays(19),
            'due_date' => now()->subDays(5),
            'returned_at' => null,
        ]);

        // إعارة سابقة مُرجَعة
        Loan::create([
            'book_id' => $book1->id,
            'user_id' => $member1->id,
            'borrowed_at' => now()->subDays(30),
            'due_date' => now()->subDays(16),
            'returned_at' => now()->subDays(17),
        ]);
    }
}
