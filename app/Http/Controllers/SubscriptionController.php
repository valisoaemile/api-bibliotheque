<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Borrow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SubscriptionController extends Controller
{
    public function createPaymentIntent(Request $request)
    {
        $user = $request->user();
        $stripeSecret = env('STRIPE_SECRET');

        if (empty($stripeSecret) || str_contains($stripeSecret, 'votre_cle')) {
            return response()->json([
                'success' => true,
                'data' => [
                    'client_secret' => 'pi_test_simulated_secret_' . uniqid(),
                    'payment_intent_id' => 'pi_test_' . uniqid(),
                    'amount' => 500,
                    'currency' => 'eur',
                ]
            ]);
        }

        try {
            $response = Http::withBasicAuth($stripeSecret, '')
                ->asForm()
                ->post('https://api.stripe.com/v1/payment_intents', [
                    'amount' => 500,
                    'currency' => 'eur',
                    'metadata[user_id]' => $user->id,
                    'metadata[email]' => $user->email,
                ]);

            if ($response->failed()) {
                return response()->json(['success' => false, 'message' => 'Erreur Stripe : ' . $response->body()], 503);
            }

            $intent = $response->json();

            return response()->json([
                'success' => true,
                'data' => [
                    'client_secret' => $intent['client_secret'],
                    'payment_intent_id' => $intent['id'],
                    'amount' => $intent['amount'],
                    'currency' => $intent['currency'],
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Service Stripe indisponible : ' . $e->getMessage()], 503);
        }
    }

    public function status(Request $request)
    {
        $user = $request->user();
        
        $activeBorrows = Borrow::where('user_id', $user->id)
            ->where(function ($query) {
                $query->whereNull('returned_at')
                      ->orWhere('status', 'active');
            })
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'user_id' => $user->id,
                'subscription_status' => $user->subscription_status ?? 'free',
                'active_borrows_count' => $activeBorrows,
                'borrow_limit' => ($user->subscription_status === 'premium') ? null : 2,
            ]
        ]);
    }

    public function handleWebhook(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $webhookSecret = env('STRIPE_WEBHOOK_SECRET');

        if (empty($sigHeader) || empty($webhookSecret)) {
            return response()->json(['success' => false, 'message' => 'Signature Stripe manquante'], 401);
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $sigHeader) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, null);
            if ($k === 't') $timestamp = $v;
            if ($k === 'v1') $signatures[] = $v;
        }

        if (!$timestamp || empty($signatures)) {
            return response()->json(['success' => false, 'message' => 'Format de signature invalide'], 401);
        }

        $expectedSig = hash_hmac('sha256', "{$timestamp}.{$payload}", $webhookSecret);
        $valid = false;
        foreach ($signatures as $sig) {
            if (hash_equals($expectedSig, $sig)) {
                $valid = true;
                break;
            }
        }

        if (!$valid) {
            return response()->json(['success' => false, 'message' => 'Signature HMAC invalide'], 401);
        }

        $event = json_decode($payload, true);
        if (($event['type'] ?? '') === 'payment_intent.succeeded') {
            $userId = $event['data']['object']['metadata']['user_id'] ?? null;
            if ($userId) {
                $user = User::find($userId);
                if ($user) {
                    $user->subscription_status = 'premium';
                    $user->save();
                }
            }
        }

        return response()->json(['received' => true], 200);
    }
}