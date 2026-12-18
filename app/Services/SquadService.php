<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class SquadService
{
    protected $secretKey;
    protected $baseUrl;

    public function __construct()
    {
        $this->secretKey = env('SQUAD_SECRET_KEY');
        $this->baseUrl = env('SQUAD_BASE_URL', 'https://sandbox-api-d.squadco.com');
    }

    public function initializeTransaction($order, $customer)
    {
        $amount = (int) ($order->total_amount * 100);

        $response = Http::withToken($this->secretKey)
            ->post("{$this->baseUrl}/transaction/initiate", [
                'amount' => $amount,
                'email' => $customer['email'],
                'currency' => $order->currency,
                'initiate_type' => 'inline',
                'transaction_ref' => $order->reference_number,
                'callback_url' => env('FRONTEND_URL', 'http://localhost:3000') . '/payment/verify',
            ]);

        if ($response->failed()) {
            throw new \Exception('Squad initialization failed: ' . $response->body());
        }

        return $response->json('data.checkout_url');
    }

    public function verifyTransaction($reference)
    {
        $response = Http::withToken($this->secretKey)
            ->get("{$this->baseUrl}/transaction/verify/{$reference}");

        if ($response->successful() && $response->json('data.transaction_status') === 'success') {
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
            $payload = [
                'transaction_ref' => $reference,
                'gateway_transaction_ref' => $reference,
                'reason_for_refund' => $reason ?: 'Admin initiated refund',
                'refund_type' => 'Full',
            ];
            if ($amount !== null && $amount > 0) {
                $payload['refund_amount'] = (int) round($amount * 100);
            }

            $response = Http::withToken($this->secretKey)
                ->timeout(15)
                ->post("{$this->baseUrl}/transaction/refund", $payload);

            if ($response->successful() && ($response->json('status') === 200 || $response->json('success') === true)) {
                return [
                    'success' => true,
                    'skipped' => false,
                    'reference' => (string) ($response->json('data.gateway_refund_ref') ?? $reference),
                    'message' => $response->json('message') ?? 'Refund submitted to Squad.',
                ];
            }

            return [
                'success' => false,
                'skipped' => false,
                'message' => $response->json('message') ?? ('Squad refund returned HTTP ' . $response->status()),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'skipped' => false,
                'message' => 'Squad connection error: ' . $e->getMessage(),
            ];
        }
    }
}
