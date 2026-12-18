<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewVote;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, $productId)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1500',
        ]);

        $product = Product::findOrFail($productId);
        $user = $request->user();

        $existingReview = Review::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existingReview) {
            return response()->json([
                'status' => 'error',
                'message' => 'You have already reviewed this product. Edit your existing review below.',
            ], 403);
        }

        $hasPurchased = Order::where('user_id', $user->id)
            ->whereIn('status', ['paid', 'processing', 'shipped'])
            ->whereHas('items', function ($q) use ($product) {
                $q->where('product_id', $product->id);
            })
            ->exists();

        $review = Review::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => $request->rating,
            'comment' => $request->comment,
            'is_verified_purchase' => $hasPurchased,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Review submitted successfully',
            'review' => $review->load('user'),
            'average_rating' => $product->fresh()->average_rating,
            'reviews_count' => $product->fresh()->reviews_count,
        ]);
    }

    public function update(Request $request, $productId, $reviewId)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1500',
        ]);

        $review = Review::where('product_id', $productId)->findOrFail($reviewId);

        if ($review->user_id !== $request->user()->id && !$request->user()->hasRole('admin')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized to edit this review.',
            ], 403);
        }

        $review->update([
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        $product = Product::find($productId);

        return response()->json([
            'status' => 'success',
            'message' => 'Review updated successfully',
            'review' => $review->fresh()->load('user'),
            'average_rating' => $product?->average_rating ?? 0,
            'reviews_count' => $product?->reviews_count ?? 0,
        ]);
    }

    public function destroy(Request $request, $productId, $reviewId)
    {
        $review = Review::where('product_id', $productId)->findOrFail($reviewId);

        if ($review->user_id !== $request->user()->id && !$request->user()->hasRole('admin')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized to delete this review.',
            ], 403);
        }

        $review->delete();
        $product = Product::find($productId);

        return response()->json([
            'status' => 'success',
            'message' => 'Review deleted successfully',
            'average_rating' => $product?->average_rating ?? 0,
            'reviews_count' => $product?->reviews_count ?? 0,
        ]);
    }

    public function vote(Request $request, $productId, $reviewId)
    {
        $validated = $request->validate([
            'vote' => 'required|string|in:helpful,not_helpful',
        ]);

        $review = Review::where('product_id', $productId)->findOrFail($reviewId);
        $user = auth('sanctum')->user();
        $visitorKey = !$user ? substr(trim((string) $request->header('X-Visitor-Id', '')), 0, 128) : null;

        if (!$user && !$visitorKey) {
            $visitorKey = sha1((string) $request->ip() . '|' . (string) $request->userAgent());
        }

        $voteType = $validated['vote'];

        $existing = ReviewVote::where('review_id', $review->id)
            ->when($user, fn ($q) => $q->where('user_id', $user->id))
            ->when(!$user, fn ($q) => $q->where('visitor_key', $visitorKey))
            ->first();

        $activeVote = $voteType;

        if ($existing) {
            if ($existing->vote === $voteType) {
                $existing->delete();
                $activeVote = null;
            } else {
                $existing->update(['vote' => $voteType]);
            }
        } else {
            ReviewVote::create([
                'review_id' => $review->id,
                'user_id' => $user?->id,
                'visitor_key' => $user ? null : $visitorKey,
                'vote' => $voteType,
            ]);
        }

        $helpfulCount = ReviewVote::where('review_id', $review->id)->where('vote', 'helpful')->count();
        $notHelpfulCount = ReviewVote::where('review_id', $review->id)->where('vote', 'not_helpful')->count();

        $review->update([
            'helpful_count' => $helpfulCount,
            'not_helpful_count' => $notHelpfulCount,
        ]);

        return response()->json([
            'status' => 'success',
            'review_id' => $review->id,
            'helpful_count' => $helpfulCount,
            'not_helpful_count' => $notHelpfulCount,
            'user_vote' => $activeVote,
        ]);
    }
}
