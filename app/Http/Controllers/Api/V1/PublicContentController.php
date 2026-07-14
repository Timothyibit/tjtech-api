<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Faq;

class PublicContentController extends Controller
{
    public function articles()
    {
        $articles = Article::where('status', 'published')
            ->orderBy('published_at', 'desc')
            ->get([
                'id', 
                'title', 
                'slug', 
                'excerpt', 
                'published_at', 
                'image', 
                'authors', 
                'badge'
            ]);

        return response()->json($articles);
    }

    public function article($slug)
    {
        $article = Article::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return response()->json($article);
    }

    public function faqs()
    {
        $faqs = Faq::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->get(['category', 'question', 'answer']);

        return response()->json($faqs);
    }
}