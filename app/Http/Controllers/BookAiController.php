<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class BookAiController extends Controller
{
    public function generateSummary($id)
    {
        $book = Book::with('author')->find($id);
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Livre introuvable'], 404);
        }

        if (!empty($book->summary)) {
            return response()->json([
                'success' => true,
                'data' => [
                    'book_id' => $book->id,
                    'title' => $book->title,
                    'summary' => $book->summary,
                    'generated_by' => 'cache',
                ]
            ]);
        }

        $apiKey = env('OPENAI_API_KEY');
        if (empty($apiKey) || str_contains($apiKey, 'votre_cle')) {
            $book->summary = "Résumé généré (mode test) : {$book->title} est un ouvrage de référence publié en {$book->year} qui présente les concepts fondamentaux et les bonnes pratiques essentielles du domaine.";
            $book->save();

            return response()->json([
                'success' => true,
                'data' => [
                    'book_id' => $book->id,
                    'title' => $book->title,
                    'summary' => $book->summary,
                    'generated_by' => 'simulation-local',
                ]
            ]);
        }

        try {
            $authorName = $book->author ? "{$book->author->first_name} {$book->author->last_name}" : 'Auteur inconnu';
            $response = Http::withToken($apiKey)
                ->timeout(20)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
                    'messages' => [
                        ['role' => 'system', 'content' => 'Tu es un bibliothécaire expert. Rédige un résumé clair et captivant en 3 phrases maximum en français.'],
                        ['role' => 'user', 'content' => "Livre : {$book->title} ({$book->year}) écrit par {$authorName}."],
                    ],
                ]);

            if ($response->failed()) {
                return response()->json(['success' => false, 'message' => 'Erreur OpenAI : ' . $response->body()], 503);
            }

            $summary = $response->json('choices.0.message.content');
            $book->summary = $summary;
            $book->save();

            return response()->json([
                'success' => true,
                'data' => [
                    'book_id' => $book->id,
                    'title' => $book->title,
                    'summary' => $book->summary,
                    'generated_by' => env('OPENAI_MODEL', 'gpt-4o-mini'),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Service OpenAI indisponible : ' . $e->getMessage()], 503);
        }
    }

    public function getSummary($id)
    {
        $book = Book::find($id);
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Livre introuvable'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'book_id' => $book->id,
                'title' => $book->title,
                'summary' => $book->summary,
            ]
        ]);
    }

    public function smartSearch(Request $request)
    {
        $request->validate(['query' => 'required|string|min:2']);
        $queryText = $request->input('query');
        $apiKey = env('OPENAI_API_KEY');
        $keywords = explode(' ', strtolower($queryText));

        if (!empty($apiKey) && !str_contains($apiKey, 'votre_cle')) {
            try {
                $response = Http::withToken($apiKey)
                    ->timeout(15)
                    ->post('https://api.openai.com/v1/chat/completions', [
                        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
                        'messages' => [
                            ['role' => 'system', 'content' => 'Extrais 3 à 5 mots-clés pertinents (en français ou anglais) pour rechercher un livre. Réponds uniquement par une liste séparée par des virgules.'],
                            ['role' => 'user', 'content' => $queryText],
                        ],
                    ]);

                if ($response->successful()) {
                    $raw = $response->json('choices.0.message.content');
                    $keywords = array_filter(array_map('trim', explode(',', $raw)));
                }
            } catch (\Exception $e) {
                // Fallback
            }
        }

        $books = Book::with('author')
            ->where(function ($q) use ($keywords, $queryText) {
                $q->where('title', 'LIKE', "%{$queryText}%")
                  ->orWhere('summary', 'LIKE', "%{$queryText}%");
                foreach ($keywords as $kw) {
                    $q->orWhere('title', 'LIKE', "%{$kw}%")
                      ->orWhere('summary', 'LIKE', "%{$kw}%");
                }
            })
            ->get();

        return response()->json([
            'success' => true,
            'query' => $queryText,
            'keywords' => array_values($keywords),
            'count' => $books->count(),
            'data' => $books,
        ]);
    }
}