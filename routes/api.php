<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BorrowController;
use App\Http\Controllers\BookAiController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Middleware\CheckBorrowLimit;

Route::prefix('v1')->group(function () {

    // 1. Authentification (Public)
    Route::post('/auth/login', [AuthController::class, 'login']);

    // 2. Routes publiques (Lecture seule + Smart Search + Webhook)
    Route::get('/authors', [AuthorController::class, 'index']);
    Route::get('/authors/{author}', [AuthorController::class, 'show']);
    Route::get('/books', [BookController::class, 'index']);
    Route::get('/books/{book}', [BookController::class, 'show']);

    // Nouveaux endpoints publics (Séance 6)
    Route::get('/books/{id}/summary', [BookAiController::class, 'getSummary']);
    Route::post('/books/smart-search', [BookAiController::class, 'smartSearch']);
    Route::post('/webhooks/stripe', [SubscriptionController::class, 'handleWebhook']);

    // 3. Routes protégées (Auth: Oui -> Authorization: Bearer {token})
    Route::middleware('auth:sanctum')->group(function () {
        // Authors
        Route::post('/authors', [AuthorController::class, 'store']);
        Route::put('/authors/{author}', [AuthorController::class, 'update']);
        Route::delete('/authors/{author}', [AuthorController::class, 'destroy']);

        // Books
        Route::post('/books', [BookController::class, 'store']);
        Route::put('/books/{book}', [BookController::class, 'update']);
        Route::delete('/books/{book}', [BookController::class, 'destroy']);
        Route::post('/books/{id}/summary', [BookAiController::class, 'generateSummary']);

        // Subscriptions (Séance 6)
        Route::post('/subscriptions/payment-intent', [SubscriptionController::class, 'createPaymentIntent']);
        Route::get('/subscriptions/status', [SubscriptionController::class, 'status']);

        // Borrows (avec Middleware limite 2 emprunts pour free)
        Route::get('/borrows', [BorrowController::class, 'index']);
        Route::post('/borrows', [BorrowController::class, 'store'])->middleware(CheckBorrowLimit::class);
        Route::patch('/borrows/{borrow}/return', [BorrowController::class, 'returnBook']);
    });
});