<?php

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AuthorController extends Controller
{
    public function index(): JsonResponse
    {
        $authors = Author::all();
        return response()->json([
            'success' => true,
            'data'    => $authors,
            'message' => 'Liste des auteurs',
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name'  => 'required|string|max:100',
            'last_name'   => 'required|string|max:100',
            'nationality' => 'required|string|max:100',
        ]);

        $author = Author::create($validated);

        return response()->json([
            'success' => true,
            'data'    => $author,
            'message' => 'Auteur créé avec succès',
        ], 201);
    }

    public function show(Author $author): JsonResponse
    {
        $author->load('books');
        return response()->json([
            'success' => true,
            'data'    => $author,
            'message' => 'Détails de l\'auteur',
        ], 200);
    }

    // PUT /api/v1/authors/{id}
    public function update(Request $request, Author $author): JsonResponse
    {
        $validated = $request->validate([
            'first_name'  => 'sometimes|required|string|max:100',
            'last_name'   => 'sometimes|required|string|max:100',
            'nationality' => 'sometimes|required|string|max:100',
        ]);

        $author->update($validated);

        return response()->json([
            'success' => true,
            'data'    => $author,
            'message' => 'Auteur mis à jour',
        ], 200);
    }

    // DELETE /api/v1/authors/{id}
    public function destroy(Author $author): JsonResponse
    {
        $author->delete();
        return response()->json(null, 204);
    }
}