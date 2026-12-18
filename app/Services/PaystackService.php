<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PaystackService
{
    protected $secretKey;
    protected $baseUrl = 'https://api.paystack.co';

    public function __construct()
    {
        $this->secretKey = env('PAYSTACK_SECRET_KEY');
    }

    public function verifyTransaction($reference)
    {
        $response = Http::withToken($this->secretKey)
            ->get("{$this->baseUrl}/transaction/verify/{$reference}");

        if ($response->successful() && $response->json('data.status') === 'success') {
            return $response->json('data');
        }

        return null;
    }

    public function initializeTransaction($order, $customer)
    {
        $amount = (int) ($order->total_amount * 100);

        $response = Http::withToken($this->secretKey)
            ->post("{$this->baseUrl}/transaction/initialize", [
                'email' => $customer['email'],
                'amount' => $amount,
                'currency' => $order->currency,
                'reference' => $order->reference_number,
                'callback_url' => env('FRONTEND_URL', 'http://localhost:3000') . '/payment/verify',
                'metadata' => [
                    'order_id' => $order->id,
                    'gateway' => 'paystack',
                ],
            ]);

        if ($response->failed()) {
            throw new \Exception('Paystack initialization failed: ' . $response->body());
        }

        return $response->json('data.authorization_url');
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
            $payload = ['transaction' => $reference];
            if ($amount !== null && $amount > 0) {
                $payload['amount'] = (int) round($amount * 100);
            }
            if ($reason) {
                $payload['merchant_note'] = $reason;
            }

            $response = Http::withToken($this->secretKey)
                ->timeout(15)
                ->post("{$this->baseUrl}/refund", $payload);

            if ($response->successful() && $response->json('status') === true) {
                return [
                    'success' => true,
                    'skipped' => false,
                    'reference' => (string) ($response->json('data.id') ?? $response->json('data.transaction.reference') ?? $reference),
                    'message' => $response->json('message') ?? 'Refund queued on Paystack.',
                ];
            }

            return [
                'success' => false,
                'skipped' => false,
                'message' => $response->json('message') ?? ('Paystack refund returned HTTP ' . $response->status()),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'skipped' => false,
                'message' => 'Paystack connection error: ' . $e->getMessage(),
            ];
        }
    }
}
