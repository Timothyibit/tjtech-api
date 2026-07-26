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
                'callback_url' => env('FRONTEND_URL', 'http://localhost:3000') . '/payment/verify'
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
}