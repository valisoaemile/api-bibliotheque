<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrow;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BorrowController extends Controller
{
    public function index(): JsonResponse
    {
        $borrows = Borrow::with('book')->whereNull('returned_at')->get();

        return response()->json([
            'success' => true,
            'data'    => $borrows,
            'message' => 'Liste des emprunts en cours',
        ], 200);
    }

    // POST /api/v1/borrows : Enregistrer un emprunt
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_name' => 'required|string|max:150',
            'book_id'   => 'required|exists:books,id',
        ]);

        $book = Book::findOrFail($validated['book_id']);

        if (!$book->available) {
            return response()->json([
                'success' => false,
                'message' => 'Ce livre est déjà emprunté',
                'errors'  => ['book_id' => ['Livre indisponible.']],
            ], 422);
        }

        $borrow = Borrow::create([
            'user_name'   => $validated['user_name'],
            'book_id'     => $book->id,
            'borrowed_at' => now(),
            'returned_at' => null,
        ]);

        // Rendre le livre indisponible
        $book->update(['available' => false]);

        return response()->json([
            'success' => true,
            'data'    => $borrow,
            'message' => 'Emprunt enregistré',
        ], 201);
    }

    // PATCH /api/v1/borrows/{id}/return : Marquer un livre comme rendu
    public function returnBook(Borrow $borrow): JsonResponse
    {
        if ($borrow->returned_at !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Ce livre a déjà été rendu',
                'errors'  => null,
            ], 422);
        }

        $borrow->update(['returned_at' => now()]);
        $borrow->book()->update(['available' => true]);

        return response()->json([
            'success' => true,
            'data'    => $borrow->fresh(),
            'message' => 'Livre marqué comme rendu',
        ], 200);
    }
}