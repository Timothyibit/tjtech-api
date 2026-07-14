<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Faq;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class VectorizeKnowledgeBase extends Command
{
    protected $signature = 'tjtech:vectorize';
    protected $description = 'Generate Gemini embeddings for all empty FAQs and Articles.';

    public function handle()
    {
        $geminiKey = env('GEMINI_API_KEY');
        if (!$geminiKey) {
            $this->error('Missing GEMINI_API_KEY in .env file.');
            return;
        }

        $this->info('Starting Gemini Vectorization Engine...');

        // 1. Process FAQs
        $faqs = Faq::whereNull('embedding')->get();
        foreach ($faqs as $faq) {
            $textToEmbed = "Category: {$faq->category}. Question: {$faq->question} Answer: {$faq->answer}";
            $embedding = $this->fetchGeminiEmbedding($textToEmbed, $geminiKey);
            
            if ($embedding) {
                $faq->update(['embedding' => $embedding]);
                $this->line("✅ Embedded FAQ: {$faq->question}");
            }
        }

        // 2. Process Articles
        $articles = Article::whereNull('embedding')->get();
        foreach ($articles as $article) {
            $textToEmbed = "Title: {$article->title}. Content: {$article->content}";
            $embedding = $this->fetchGeminiEmbedding($textToEmbed, $geminiKey);
            
            if ($embedding) {
                $article->update(['embedding' => $embedding]);
                $this->line("✅ Embedded Article: {$article->title}");
            }
        }

        $this->info('Knowledge Base is fully vectorized and ready for RAG.');
    }

    private function fetchGeminiEmbedding(string $text, string $key): ?array
    {
        // Call the active Google gemini-embedding-2 endpoint
        $response = Http::withHeaders([
            'x-goog-api-key' => $key,
            'Content-Type' => 'application/json'
        ])->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-2:embedContent', [
            'content' => [
                'parts' => [['text' => $text]]
            ],
            // Use MRL to truncate the 3072D vector down to 768D to match your database
            'outputDimensionality' => 768
        ]);

        if ($response->successful()) {
            return $response->json('embedding.values');
        }

        $this->error("Failed to embed: " . $response->body());
        return null;
    }
}