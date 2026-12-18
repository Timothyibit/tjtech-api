<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use App\Support\MediaUrl;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $items = Wishlist::with('product.images')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->filter(fn ($w) => $w->product !== null)
            ->values();

        $products = $items->map(function ($w) {
            $p = $w->product;
            if ($p->image_path) {
                $p->image_path = MediaUrl::normalize($p->image_path);
            }
            $p->setAttribute('wishlisted_at', $w->created_at?->toISOString());
            $p->setAttribute('in_wishlist', true);
            return $p;
        });

        return response()->json([
            'status' => 'success',
            'product_ids' => $products->pluck('id')->values(),
            'products' => $products,
        ]);
    }

    public function toggle(Request $request, $productId)
    {
        $product = Product::findOrFail($productId);
        $userId = $request->user()->id;

        $existing = Wishlist::where('user_id', $userId)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $inWishlist = false;
        } else {
            Wishlist::create([
                'user_id' => $userId,
                'product_id' => $product->id,
            ]);
            $inWishlist = true;
        }

        $ids = Wishlist::where('user_id', $userId)->pluck('product_id')->values();

        return response()->json([
            'status' => 'success',
            'in_wishlist' => $inWishlist,
            'product_ids' => $ids,
        ]);
    }

    public function destroy(Request $request, $productId)
    {
        Wishlist::where('user_id', $request->user()->id)
            ->where('product_id', $productId)
            ->delete();

        $ids = Wishlist::where('user_id', $request->user()->id)->pluck('product_id')->values();

        return response()->json([
            'status' => 'success',
            'in_wishlist' => false,
            'product_ids' => $ids,
        ]);
    }
}
