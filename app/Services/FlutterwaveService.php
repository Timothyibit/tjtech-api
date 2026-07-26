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
                    'gateway' => 'flutterwave'
                ]
            ]);

        if ($response->failed()) {
            throw new \Exception('Flutterwave initialization failed: ' . $response->body());
        }

        return $response->json('data.link');
    }

    public function verifyTransaction($reference)
    {
        // Changed to use the verify_by_reference endpoint!
        $response = Http::withToken($this->secretKey)
            ->get("{$this->baseUrl}/transactions/verify_by_reference?tx_ref={$reference}");

        if ($response->successful() && $response->json('data.status') === 'successful') {
            return $response->json('data');
        }

        return null;
    }
}