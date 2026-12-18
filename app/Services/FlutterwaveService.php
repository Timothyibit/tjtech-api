<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class FlutterwaveService
{
    protected $secretKey;
    protected $baseUrl = 'https://api.flutterwave.com/v3';

    public function __construct()
    {
        $this->secretKey = env('FLUTTERWAVE_SECRET_KEY');
    }

    public function initializeTransaction($order, $customer)
    {
        $response = Http::withToken($this->secretKey)
            ->post("{$this->baseUrl}/payments", [
                'tx_ref' => $order->reference_number,
                'amount' => $order->total_amount,
                'currency' => $order->currency,
                'redirect_url' => env('FRONTEND_URL', 'http://localhost:3000') . '/payment/verify',
                'customer' => [
                    'email' => $customer['email'],
                    'name' => $customer['name'],
                ],
                'meta' => [
                    'order_id' => $order->id,
                    'gateway' => 'flutterwave',
                ],
            ]);

        if ($response->failed()) {
            throw new \Exception('Flutterwave initialization failed: ' . $response->body());
        }

        return $response->json('data.link');
    }

    public function verifyTransaction($reference)
    {
        $response = Http::withToken($this->secretKey)
            ->get("{$this->baseUrl}/transactions/verify_by_reference?tx_ref={$reference}");

        if ($response->successful() && $response->json('data.status') === 'successful') {
            return $response->json('data');
        }

        return null;
    }

    public function refundTransaction(string $reference, ?float $amount = null, ?string $reason = null): array
    {
        if (empty($this->secretKey)) {
            return [
                'success' => false,
                'skipped' => true,
                'message' => 'Automated gateway refund is not enabled right now; refund has been recorded on the order.',
            ];
        }

        try {
            $verified = $this->verifyTransaction($reference);
            $transactionId = $verified['id'] ?? null;
            if (!$transactionId) {
                return [
                    'success' => false,
                    'skipped' => false,
                    'message' => 'Could not locate settled Flutterwave transaction ID for refund.',
                ];
            }

            $payload = [];
            if ($amount !== null && $amount > 0) {
                $payload['amount'] = $amount;
            }
            if ($reason) {
                $payload['comments'] = $reason;
            }

            $response = Http::withToken($this->secretKey)
                ->timeout(15)
                ->post("{$this->baseUrl}/transactions/{$transactionId}/refund", $payload);

            if ($response->successful() && $response->json('status') === 'success') {
                return [
                    'success' => true,
                    'skipped' => false,
                    'reference' => (string) ($response->json('data.id') ?? $transactionId),
                    'message' => $response->json('message') ?? 'Refund initiated on Flutterwave.',
                ];
            }

            return [
                'success' => false,
                'skipped' => false,
                'message' => $response->json('message') ?? ('Flutterwave refund returned HTTP ' . $response->status()),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'skipped' => false,
                'message' => 'Flutterwave connection error: ' . $e->getMessage(),
            ];
        }
    }
}
