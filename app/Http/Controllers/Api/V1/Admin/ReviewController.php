<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $allReviews = Review::with(['user:id,name,email,avatar', 'product:id,name,slug,type,image_path'])
            ->orderBy('created_at', 'desc')
            ->get();

        $totalReviews = $allReviews->count();
        $avgRating = $totalReviews > 0 ? round($allReviews->avg('rating'), 2) : 0;
        $verifiedCount = $allReviews->where('is_verified_purchase', true)->count();
        $helpfulTotal = (int) $allReviews->sum('helpful_count');

        $distribution = [];
        for ($star = 5; $star >= 1; $star--) {
            $count = $allReviews->where('rating', $star)->count();
            $distribution[(string) $star] = [
                'star' => $star,
                'count' => $count,
                'percentage' => $totalReviews > 0 ? (int) round(($count / $totalReviews) * 100) : 0,
            ];
        }

        $topProducts = Product::withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->having('reviews_count', '>', 0)
            ->orderByDesc('reviews_count')
            ->orderByDesc('reviews_avg_rating')
            ->limit(10)
            ->get()
            ->map(function ($p) use ($allReviews) {
                $pReviews = $allReviews->where('product_id', $p->id);
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'slug' => $p->slug,
                    'type' => $p->type,
                    'reviews_count' => (int) $p->reviews_count,
                    'average_rating' => round((float) ($p->reviews_avg_rating ?? 0), 1),
                    'helpful_votes' => (int) $pReviews->sum('helpful_count'),
                    'five_star_count' => $pReviews->where('rating', 5)->count(),
                ];
            })
            ->values();

        $filtered = $allReviews->filter(function ($r) use ($request) {
            if ($request->filled('rating') && (int) $request->rating !== (int) $r->rating) {
                return false;
            }
            if ($request->filled('product_id') && (int) $request->product_id !== (int) $r->product_id) {
                return false;
            }
            if ($request->filled('search')) {
                $q = mb_strtolower(trim((string) $request->search));
                $haystack = mb_strtolower(
                    ($r->comment ?? '') . ' ' .
                    ($r->user?->name ?? '') . ' ' .
                    ($r->user?->email ?? '') . ' ' .
                    ($r->product?->name ?? '')
                );
                if (!str_contains($haystack, $q)) {
                    return false;
                }
            }
            return true;
        })->values();

        return response()->json([
            'status' => 'success',
            'stats' => [
                'total_reviews' => $totalReviews,
                'average_rating' => $avgRating,
                'verified_reviews_count' => $verifiedCount,
                'helpful_votes_total' => $helpfulTotal,
                'five_star_count' => $distribution['5']['count'] ?? 0,
                'rating_distribution' => array_values($distribution),
                'top_reviewed_products' => $topProducts,
            ],
            'reviews' => $filtered,
        ]);
    }

    public function reply(Request $request, $id)
    {
        $validated = $request->validate([
            'admin_reply' => 'nullable|string|max:1500',
        ]);

        $review = Review::findOrFail($id);
        $replyText = trim((string) ($validated['admin_reply'] ?? ''));

        $review->update([
            'admin_reply' => $replyText !== '' ? $replyText : null,
            'admin_replied_at' => $replyText !== '' ? now() : null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => $replyText !== '' ? 'Official response published.' : 'Official response cleared.',
            'review' => $review->fresh(['user:id,name,email,avatar', 'product:id,name,slug']),
        ]);
    }

    public function destroy($id)
    {
        $review = Review::findOrFail($id);
        $review->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Review removed by administrator.',
        ]);
    }
}
