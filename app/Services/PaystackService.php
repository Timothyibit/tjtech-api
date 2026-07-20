<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PaystackService
{
    protected $secretKey;
    protected $baseUrl = 'https://api.paystack.co';

    public function __construct()
    {
        $this->secretKey = config('services.paystack.secret');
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
                'callback_url' => config('app.frontend_url') . '/payment/verify', 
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