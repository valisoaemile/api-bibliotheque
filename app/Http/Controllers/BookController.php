<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Book::with('author:id,first_name,last_name');

        if ($request->has('available')) {
            $available = filter_var($request->query('available'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($available !== null) {
                $query->where('available', $available);
            }
        }

        $books = $query->get();

        return response()->json([
            'success' => true,
            'data'    => $books,
            'message' => $request->has('available')
                ? 'Liste des livres filtrés'
                : 'Liste des livres',
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title'     => 'required|string|max:255',
            'isbn'      => 'required|string|unique:books,isbn|max:50',
            'year'      => 'required|integer|min:1000|max:2030',
            'available' => 'sometimes|boolean',
            'author_id' => 'required|exists:authors,id',
        ], [
            'title.required' => 'Le titre est requis.',
            'isbn.required'  => 'L\'ISBN est requis.',
            'isbn.unique'    => 'Cet ISBN existe déjà.',
        ]);

        $book = Book::create($validated);
        $book->load('author:id,first_name,last_name');

        return response()->json([
            'success' => true,
            'data'    => $book,
            'message' => 'Livre ajouté avec succès',
        ], 201);
    }

    public function show(Book $book): JsonResponse
    {
        $book->load('author');
        return response()->json([
            'success' => true,
            'data'    => $book,
            'message' => 'Détails du livre',
        ], 200);
    }

    public function update(Request $request, Book $book): JsonResponse
    {
        $validated = $request->validate([
            'title'     => 'sometimes|required|string|max:255',
            'isbn'      => 'sometimes|required|string|max:50|unique:books,isbn,' . $book->id,
            'year'      => 'sometimes|required|integer|min:1000|max:2030',
            'available' => 'sometimes|boolean',
            'author_id' => 'sometimes|required|exists:authors,id',
        ]);

        $book->update($validated);
        $book->load('author:id,first_name,last_name');

        return response()->json([
            'success' => true,
            'data'    => $book,
            'message' => 'Livre mis à jour',
        ], 200);
    }

    // DELETE /api/v1/books/{id}
    public function destroy(Book $book): JsonResponse
    {
        $book->delete();
        return response()->json(null, 204);
    }
}