<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PaystackService
{
    protected $secretKey;
    protected $baseUrl = 'https://api.paystack.co';

    public function __construct()
    {
        // Pull directly from .env instead of config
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
        // Paystack expects amounts in the lowest denomination (kobo/cents)
        $amount = (int) ($order->total_amount * 100);

        $response = Http::withToken($this->secretKey)
            ->post("{$this->baseUrl}/transaction/initialize", [
                'email' => $customer['email'],
                'amount' => $amount,
                'currency' => $order->currency,
                'reference' => $order->reference_number,
                // We will build this Nuxt page in the next step
                'callback_url' => env('FRONTEND_URL', 'http://localhost:3000') . '/payment/verify', 
                'metadata' => [
                    'order_id' => $order->id,
                    'gateway' => 'paystack'
                ]
            ]);

        if ($response->failed()) {
            throw new \Exception('Paystack initialization failed: ' . $response->body());
        }

        return $response->json('data.authorization_url');
    }
}