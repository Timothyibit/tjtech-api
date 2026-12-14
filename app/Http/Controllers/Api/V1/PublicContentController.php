<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Faq;
use App\Support\MediaUrl;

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
                'badge',
            ]);

        $articles->transform(function ($article) {
            if (is_array($article->image) && !empty($article->image['src'])) {
                $img = $article->image;
                $img['src'] = MediaUrl::normalize((string) $img['src']);
                $article->image = $img;
            }
            return $article;
        });

        return response()->json($articles);
    }

    public function article($slug)
    {
        $article = Article::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        if (is_array($article->image) && !empty($article->image['src'])) {
            $img = $article->image;
            $img['src'] = MediaUrl::normalize((string) $img['src']);
            $article->image = $img;
        }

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
