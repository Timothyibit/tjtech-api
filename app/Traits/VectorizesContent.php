<?php

namespace App\Traits;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

trait VectorizesContent
{
    /**
     * Helper to get a live runtime embedding matching your database dimensionality
     */
    protected function getGeminiEmbedding(string $text): ?array
    {
        $geminiKey = env('GEMINI_API_KEY');
        if (!$geminiKey) {
            Log::warning('Gemini API key missing. Skipping vectorization.');
            return null;
        }

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $geminiKey,
                'Content-Type' => 'application/json'
            ])->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-2:embedContent', [
                'content' => [
                    'parts' => [['text' => $text]]
                ],
                'outputDimensionality' => 768
            ]);

            if ($response->successful()) {
                return $response->json('embedding.values');
            }
            
            Log::error('Gemini embedding failed: ' . $response->body());
        } catch (\Exception $e) {
            Log::error('Gemini API exception: ' . $e->getMessage());
        }

        return null;
    }
}