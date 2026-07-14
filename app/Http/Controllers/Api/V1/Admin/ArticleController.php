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
            'content' => 'required|string',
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

        $textToEmbed = "Title: {$article->title}. Content: {$article->content}";
        $embedding = $this->getGeminiEmbedding($textToEmbed);
        
        if ($embedding) {
            $article->update(['embedding' => $embedding]);
        }

        return response()->json($article, 201);
    }

    public function show($id)
    {
        return response()->json(Article::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $article = Article::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|string',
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

        // Because we set $guarded = [] on the Model, we can pass the validated array directly.
        // It will safely update image, authors, and badge if they exist in the request.
        $article->update($validated);

        $textToEmbed = "Title: {$article->title}. Content: {$article->content}";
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
}