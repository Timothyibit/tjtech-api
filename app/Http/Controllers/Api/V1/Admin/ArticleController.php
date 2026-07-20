<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Traits\VectorizesContent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    use VectorizesContent;

    public function index()
    {
        return response()->json(Article::orderBy('created_at', 'desc')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|array', // Updated to accept the new JSON block array
            'excerpt' => 'nullable|string',
            'status' => 'required|in:draft,published,archived',
            'image' => 'nullable|array',
            'authors' => 'nullable|array',
            'badge' => 'nullable|array',
        ]);

        $article = Article::create([
            'user_id' => auth()->id() ?? 1,
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']) . '-' . uniqid(),
            'content' => $validated['content'],
            'excerpt' => $validated['excerpt'],
            'status' => $validated['status'],
            'image' => $validated['image'] ?? null,
            'authors' => $validated['authors'] ?? null,
            'badge' => $validated['badge'] ?? null,
            'published_at' => $validated['status'] === 'published' ? now() : null,
        ]);

        // Safely extract text from the JSON block array for Gemini embeddings
        $parsedText = $this->extractTextFromBlocks($article->content);
        $textToEmbed = "Title: {$article->title}. Content: {$parsedText}";
        $embedding = $this->getGeminiEmbedding($textToEmbed);
        
        if ($embedding) {
            $article->update(['embedding' => $embedding]);
        }

        return response()->json($article, 201);
    }

    public function show($slug)
    {
        // Use where('slug', ...) instead of findOrFail($id)
        $article = Article::where('slug', $slug)->firstOrFail();
        
        return response()->json($article);
    }

    public function update(Request $request, $id)
    {
        $article = Article::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|array', // Updated to accept the new JSON block array
            'excerpt' => 'nullable|string',
            'status' => 'sometimes|required|in:draft,published,archived',
            'image' => 'nullable|array',
            'authors' => 'nullable|array',
            'badge' => 'nullable|array',
        ]);

        if (isset($validated['title']) && $validated['title'] !== $article->title) {
            $validated['slug'] = Str::slug($validated['title']) . '-' . uniqid();
        }

        if (isset($validated['status']) && $validated['status'] === 'published' && !$article->published_at) {
            $validated['published_at'] = now();
        }

        $article->update($validated);

        // Safely extract text from the JSON block array for Gemini embeddings
        $parsedText = $this->extractTextFromBlocks($article->content);
        $textToEmbed = "Title: {$article->title}. Content: {$parsedText}";
        $embedding = $this->getGeminiEmbedding($textToEmbed);
        
        if ($embedding) {
            $article->update(['embedding' => $embedding]);
        }

        return response()->json($article);
    }

    public function destroy($id)
    {
        Article::findOrFail($id)->delete();
        return response()->json(['status' => 'success']);
    }

    /**
     * Recursively digs through the JSON blocks to extract raw text strings.
     * This prevents Array-to-String conversion errors and strips out URLs, 
     * block IDs, and component types to ensure clean data for the vectorizer.
     */
    private function extractTextFromBlocks($blocks)
    {
        if (!is_array($blocks)) return '';
        
        $textExtracts = [];
        
        array_walk_recursive($blocks, function($value, $key) use (&$textExtracts) {
            if (
                is_string($value) && 
                !filter_var($value, FILTER_VALIDATE_URL) && 
                $key !== 'id' && 
                $key !== 'type' && 
                $key !== 'layout' && 
                $key !== 'style' &&
                $key !== 'platform' &&
                $key !== 'language'
            ) {
                // Strip markdown formatting and HTML tags for a clean embedding string
                $cleanText = strip_tags($value);
                $cleanText = preg_replace('/[#_*\[\]]/', '', $cleanText); 
                $textExtracts[] = trim($cleanText);
            }
        });
        
        return implode(' ', array_filter($textExtracts));
    }
}