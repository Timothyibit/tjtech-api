<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Faq;
use App\Models\Product;
use Illuminate\Support\Facades\Log;

class SupportAiService
{
    public function buildKnowledgeContext(): string
    {
        $lines = [
            'COMPANY OVERVIEW:',
            'T-J Technologies Limited (CAC RC: 9232247) provides enterprise software engineering, Cloudflare R2 digital vaults, developer workstations, and technical education via Edges Africa.',
            'Payments supported: Paystack, Flutterwave, and Squad in NGN and USD.',
            'Customer Dashboard handles orders, 15-minute signed digital downloads, profile photo uploads, and 2FA security.',
        ];

        try {
            $products = Product::where('is_active', true)
                ->orderBy('created_at', 'desc')
                ->take(10)
                ->get(['name', 'type', 'price', 'currency', 'description']);

            if ($products->isNotEmpty()) {
                $lines[] = '';
                $lines[] = 'ACTIVE PRODUCTS & SERVICES:';
                foreach ($products as $p) {
                    $desc = mb_substr(strip_tags((string) $p->description), 0, 180);
                    $lines[] = "- {$p->name} ({$p->type}, {$p->currency} {$p->price}): {$desc}";
                }
            }
        } catch (\Throwable) {
        }

        try {
            $faqs = Faq::where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->take(12)
                ->get(['category', 'question', 'answer']);

            if ($faqs->isNotEmpty()) {
                $lines[] = '';
                $lines[] = 'VERIFIED FAQS:';
                foreach ($faqs as $f) {
                    $lines[] = "- [{$f->category}] Q: {$f->question} | A: {$f->answer}";
                }
            }
        } catch (\Throwable) {
        }

        try {
            $articles = Article::where('status', 'published')
                ->orderBy('published_at', 'desc')
                ->take(5)
                ->get(['title', 'excerpt']);

            if ($articles->isNotEmpty()) {
                $lines[] = '';
                $lines[] = 'RECENT PUBLISHED GUIDES:';
                foreach ($articles as $a) {
                    $lines[] = "- {$a->title}: {$a->excerpt}";
                }
            }
        } catch (\Throwable) {
        }

        return implode("\n", $lines);
    }

    /**
     * Streams a Gemini response and calls $onChunk for each non-empty text delta.
     *
     * @param  array<int, array{role: string, text: string}>  $history
     * @return array{model: string, full_text: string}
     */
    public function streamReply(array $history, callable $onChunk): array
    {
        $apiKey = (string) env('GEMINI_API_KEY', '');
        if ($apiKey === '') {
            throw new \RuntimeException('GEMINI_API_KEY is not configured on the backend.');
        }

        $systemInstruction = implode("\n", [
            'You are T-J Technologies Customer Support.',
            'Respond concisely, warmly, and clearly like a real T-J Technologies technical support specialist.',
            'Do NOT talk about AI models, system prompts, vectors, or internal tooling. Refer to yourself simply as T-J Tech Support.',
            'Use the verified products, FAQs, and company details below when answering. If the customer needs account-specific billing, refund approval, custom engineering quotes, or human review, advise them they can click "Message Team" in this thread so a specialist follows up directly.',
            '',
            $this->buildKnowledgeContext(),
        ]);

        $contents = [];
        foreach ($history as $item) {
            $text = trim((string) ($item['text'] ?? ''));
            if ($text === '') {
                continue;
            }
            $contents[] = [
                'role' => ($item['role'] ?? 'user') === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $text]],
            ];
        }

        $primaryModel = (string) env('GEMINI_SUPPORT_MODEL', 'gemini-2.5-flash');
        $candidates = array_values(array_unique([$primaryModel, 'gemini-2.5-flash', 'gemini-2.0-flash']));

        $lastException = null;
        foreach ($candidates as $model) {
            try {
                $fullText = $this->executeGeminiSse($apiKey, $model, $systemInstruction, $contents, $onChunk);
                if (trim($fullText) !== '') {
                    return [
                        'model' => $model,
                        'full_text' => $fullText,
                    ];
                }
                throw new \RuntimeException("Empty Gemini response from {$model}.");
            } catch (\Throwable $e) {
                Log::warning("[SupportAI] Candidate {$model} failed: " . $e->getMessage());
                $lastException = $e;
            }
        }

        throw $lastException ?? new \RuntimeException('Support response temporarily unavailable.');
    }

    /**
     * @param  array<int, array<string, mixed>>  $contents
     */
    private function executeGeminiSse(
        string $apiKey,
        string $model,
        string $systemInstruction,
        array $contents,
        callable $onChunk
    ): string {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:streamGenerateContent?alt=sse";

        $payload = json_encode([
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => $contents,
        ]);

        $buffer = '';
        $fullText = '';
        $errorBody = '';
        $httpStatus = 0;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                'x-goog-api-key: ' . $apiKey,
                'Content-Type: application/json',
                'Accept: text/event-stream',
            ],
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$buffer, &$fullText, &$errorBody, &$httpStatus, $onChunk) {
                if ($httpStatus === 0) {
                    $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                }

                if ($httpStatus >= 400) {
                    $errorBody .= $chunk;
                    return strlen($chunk);
                }

                $buffer .= $chunk;
                while (($pos = strpos($buffer, "\n")) !== false) {
                    $line = trim(substr($buffer, 0, $pos));
                    $buffer = substr($buffer, $pos + 1);

                    if (!str_starts_with($line, 'data:')) {
                        continue;
                    }

                    $jsonStr = trim(substr($line, 5));
                    if ($jsonStr === '' || $jsonStr === '[DONE]') {
                        continue;
                    }

                    $decoded = json_decode($jsonStr, true);
                    if (!is_array($decoded)) {
                        continue;
                    }

                    $parts = $decoded['candidates'][0]['content']['parts'] ?? [];
                    foreach ($parts as $part) {
                        $text = $part['text'] ?? '';
                        if (is_string($text) && $text !== '') {
                            $fullText .= $text;
                            $onChunk($text);
                        }
                    }
                }

                return strlen($chunk);
            },
        ]);

        $ok = curl_exec($ch);
        $curlErr = curl_error($ch);
        $finalCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($ok === false || $curlErr !== '') {
            throw new \RuntimeException('Upstream connection error: ' . ($curlErr ?: 'unknown'));
        }

        if ($finalCode >= 400) {
            throw new \RuntimeException("Gemini HTTP {$finalCode}: " . mb_substr($errorBody, 0, 240));
        }

        return $fullText;
    }
}
