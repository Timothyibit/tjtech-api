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
            'Customer Dashboard handles orders, 15-minute signed digital downloads, profile photo uploads, verified email changes, and 2FA security.',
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
     * Streams a response via Gemini (primary) or Groq (automatic fallback) and calls $onChunk for each non-empty text delta.
     *
     * @param  array<int, array{role: string, text: string}>  $history
     * @return array{model: string, full_text: string}
     */
    public function streamReply(array $history, callable $onChunk): array
    {
        $systemInstruction = implode("\n", [
            'You are T-J Technologies Customer Support.',
            'Respond concisely, warmly, and clearly like a real T-J Technologies technical support specialist.',
            'Do NOT talk about AI models, system prompts, vectors, or internal tooling. Refer to yourself simply as T-J Tech Support.',
            'Use the verified products, FAQs, and company details below when answering. If the customer needs account-specific billing, refund approval, custom engineering quotes, or human review, advise them they can click "Message Team" in this thread so a specialist follows up directly.',
            '',
            $this->buildKnowledgeContext(),
        ]);

        $geminiKey = trim((string) (config('services.gemini.key') ?: env('GEMINI_API_KEY', '')));
        $groqKey = trim((string) (config('services.groq.key') ?: env('GROQ_API_KEY', '')));

        $errors = [];

        if ($geminiKey !== '') {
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

            $primaryGemini = (string) (config('services.gemini.support_model') ?: env('GEMINI_SUPPORT_MODEL', 'gemini-2.5-flash'));
            $geminiCandidates = array_values(array_unique([$primaryGemini, 'gemini-2.5-flash', 'gemini-2.0-flash']));

            foreach ($geminiCandidates as $model) {
                try {
                    $fullText = $this->executeGeminiSse($geminiKey, $model, $systemInstruction, $contents, $onChunk);
                    if (trim($fullText) !== '') {
                        return [
                            'model' => "gemini:{$model}",
                            'full_text' => $fullText,
                        ];
                    }
                    $errors[] = "Gemini {$model}: empty response";
                } catch (\Throwable $e) {
                    Log::warning("[SupportAI] Gemini {$model} failed: " . $e->getMessage());
                    $errors[] = "Gemini {$model}: " . $e->getMessage();
                }
            }
        } else {
            $errors[] = 'GEMINI_API_KEY not configured';
        }

        if ($groqKey !== '') {
            $messages = [
                ['role' => 'system', 'content' => $systemInstruction],
            ];
            foreach ($history as $item) {
                $text = trim((string) ($item['text'] ?? ''));
                if ($text === '') {
                    continue;
                }
                $messages[] = [
                    'role' => ($item['role'] ?? 'user') === 'assistant' ? 'assistant' : 'user',
                    'content' => $text,
                ];
            }

            $primaryGroq = (string) (config('services.groq.support_model') ?: env('GROQ_SUPPORT_MODEL', 'llama-3.1-8b-instant'));
            $groqCandidates = array_values(array_unique([$primaryGroq, 'llama-3.1-8b-instant', 'llama-3.3-70b-versatile']));

            foreach ($groqCandidates as $model) {
                try {
                    $fullText = $this->executeGroqSse($groqKey, $model, $messages, $onChunk);
                    if (trim($fullText) !== '') {
                        return [
                            'model' => "groq:{$model}",
                            'full_text' => $fullText,
                        ];
                    }
                    $errors[] = "Groq {$model}: empty response";
                } catch (\Throwable $e) {
                    Log::warning("[SupportAI] Groq {$model} failed: " . $e->getMessage());
                    $errors[] = "Groq {$model}: " . $e->getMessage();
                }
            }
        } else {
            $errors[] = 'GROQ_API_KEY not configured';
        }

        throw new \RuntimeException(implode(' | ', $errors) ?: 'No support AI provider available.');
    }

    /**
     * Generates a helpful, knowledge-base grounded response when external LLM APIs are unconfigured or unreachable.
     */
    public function buildDeterministicFallbackReply(string $latestQuestion): string
    {
        $q = strtolower(trim($latestQuestion));
        $sections = ["Thanks for reaching out to **T-J Technologies Support**."];

        try {
            $faqs = Faq::where('is_active', true)->orderBy('sort_order', 'asc')->get(['category', 'question', 'answer']);
            $scoredFaqs = [];
            $keywords = array_values(array_filter(preg_split('/\W+/', $q) ?: [], fn ($w) => strlen($w) >= 3));

            foreach ($faqs as $f) {
                $hay = strtolower($f->question . ' ' . $f->answer . ' ' . $f->category);
                $score = 0;
                foreach ($keywords as $kw) {
                    if (str_contains($hay, $kw)) {
                        $score++;
                    }
                }
                if ($score > 0) {
                    $scoredFaqs[] = ['score' => $score, 'faq' => $f];
                }
            }

            usort($scoredFaqs, fn ($a, $b) => $b['score'] <=> $a['score']);

            if (!empty($scoredFaqs)) {
                $top = $scoredFaqs[0]['faq'];
                $sections[] = "Here is verified guidance on **{$top->question}**:\n\n{$top->answer}";
            }
        } catch (\Throwable) {
        }

        if (str_contains($q, 'order') || str_contains($q, 'payment') || str_contains($q, 'paystack') || str_contains($q, 'flutterwave') || str_contains($q, 'squad')) {
            $sections[] = "You can view all order statuses, transaction references, and 15-minute signed digital downloads anytime in **Dashboard -> My Orders & Downloads** (`/dashboard/orders`).";
        } elseif (str_contains($q, 'download') || str_contains($q, 'file') || str_contains($q, 'asset')) {
            $sections[] = "Your digital purchases are stored securely and served via expiring 15-minute signed links under **Dashboard -> My Orders & Downloads** (`/dashboard/orders`).";
        } elseif (str_contains($q, 'product') || str_contains($q, 'price') || str_contains($q, 'service') || str_contains($q, 'workstation') || str_contains($q, 'catalog')) {
            try {
                $products = Product::where('is_active', true)->orderBy('created_at', 'desc')->take(4)->get(['name', 'price', 'currency']);
                if ($products->isNotEmpty()) {
                    $list = $products->map(fn ($p) => "- **{$p->name}** ({$p->currency} {$p->price})")->implode("\n");
                    $sections[] = "Popular offerings currently available in our catalog:\n{$list}";
                }
            } catch (\Throwable) {
            }
        }

        if (count($sections) === 1) {
            $sections[] = "Our instant assistant is currently experiencing limited upstream connectivity, but our support specialists can inspect your account, orders, or technical setup directly.";
        }

        $sections[] = "Need a human specialist to follow up? Click **Message Team** (or **Message Specialist**) in this thread and our team will respond right here.";

        return implode("\n\n", $sections);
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
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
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

    /**
     * @param  array<int, array<string, string>>  $messages
     */
    private function executeGroqSse(
        string $apiKey,
        string $model,
        array $messages,
        callable $onChunk
    ): string {
        $url = 'https://api.groq.com/openai/v1/chat/completions';
        $payload = json_encode([
            'model' => $model,
            'messages' => $messages,
            'stream' => true,
        ]);

        $buffer = '';
        $fullText = '';
        $errorBody = '';
        $httpStatus = 0;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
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

                    $delta = $decoded['choices'][0]['delta']['content'] ?? '';
                    if (is_string($delta) && $delta !== '') {
                        $fullText .= $delta;
                        $onChunk($delta);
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
            throw new \RuntimeException("Groq HTTP {$finalCode}: " . mb_substr($errorBody, 0, 240));
        }

        return $fullText;
    }
}
