<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class FlutterwaveService
{
    protected $secretKey;
    protected $baseUrl = 'https://api.flutterwave.com/v3';

    public function __construct()
    {
        $this->secretKey = config('services.flutterwave.secret');
    }

    public function initializeTransaction($order, $customer)
    {
        $response = Http::withToken($this->secretKey)
            ->post("{$this->baseUrl}/payments", [
                'tx_ref' => $order->reference_number,
                'amount' => $order->total_amount, // Flutterwave takes standard numerical values
                'currency' => $order->currency,
                'redirect_url' => config('app.frontend_url') . '/payment/verify',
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
}