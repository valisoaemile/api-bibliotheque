<?php

namespace App\Http\Middleware;

use App\Models\Borrow;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckBorrowLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($user->subscription_status ?? 'free') === 'free') {
            $activeBorrowsCount = Borrow::where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                      ->orWhere('user_name', $user->name);
            })->whereNull('returned_at')->count();

            if ($activeBorrowsCount >= 2) {
                return response()->json([
                    'success' => false,
                    'message' => 'Limite atteinte : l\'abonnement gratuit (free) est limité à 2 emprunts actifs simultanés. Passez à Premium pour des emprunts illimités.'
                ], 403);
            }
        }

        return $next($request);
    }
}