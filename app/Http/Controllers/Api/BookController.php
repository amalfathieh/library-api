<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Requests\Book\UpdateBookRequest;
use App\Models\Book;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $query = Book::query()
            ->select(['id', 'title', 'author', 'isbn', 'is_available', 'created_at']);

        if ($user->isAdmin()) {
            if ($request->has('available')) {
                $query->where('is_available', $request->boolean('available'));
            }
        } else {
            $query->where('is_available', true);
        }

        $paginator = $query->latest('id')->paginate($perPage);

        return ApiResponse::paginated($paginator, 'Books retrieved successfully.');
    }

    public function show(Request $request, Book $book): JsonResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && ! $book->is_available) {
            return ApiResponse::error('This book is currently unavailable.', 404);
        }

        return ApiResponse::success($book, 'Book retrieved successfully.');
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $book = Book::query()->create([
            'title' => $validated['title'],
            'author' => $validated['author'],
            'isbn' => $validated['isbn'],
            'is_available' => $validated['is_available'] ?? true,
        ]);

        return ApiResponse::success($book, 'Book created successfully.', 201);
    }

    public function update(UpdateBookRequest $request, Book $book): JsonResponse
    {
        $book->update($request->validated());

        return ApiResponse::success($book->fresh(), 'Book updated successfully.');
    }

    public function destroy(Book $book): JsonResponse
    {
        if ($book->loans()->whereNull('returned_at')->exists()) {
            return ApiResponse::error('Cannot delete a book with an active loan.', 422);
        }

        $book->delete();

        return ApiResponse::success(null, 'Book deleted successfully.');
    }
}
