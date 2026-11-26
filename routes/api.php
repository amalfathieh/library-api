<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\MemberController;

use App\Http\Controllers\Api\LoanController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// مصادقة عامة
Route::post('/login', [AuthController::class, 'login']);

// مسارات تتطلب Token صالح
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // الكتب (العضو يرى المتاح فقط؛ المشرف يرى الكل)
    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/{book}', [BookController::class, 'show']);

    // مسارات المشرف فقط
    Route::middleware('role:admin')->group(function () {
        Route::post('/books', [BookController::class, 'store']);
        Route::put('/books/{book}', [BookController::class, 'update']);
        Route::patch('/books/{book}', [BookController::class, 'update']);
        Route::delete('/books/{book}', [BookController::class, 'destroy']);

        Route::get('/members', [MemberController::class, 'index']);
        Route::post('/members', [MemberController::class, 'store']);
        Route::delete('/members/{member}', [MemberController::class, 'destroy']);
    });

    Route::get('/loans', [LoanController::class, 'index']);

    Route::middleware('role:admin')->group(function () {
        Route::get('/loans/overdue', [LoanController::class, 'overdue']);
        Route::post('/loans', [LoanController::class, 'store']);
        Route::post('/loans/{loan}/return', [LoanController::class, 'returnLoan']);
    });
});
