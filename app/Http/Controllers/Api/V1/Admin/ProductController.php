<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ReviewVote;
use App\Models\Wishlist;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('images')->orderBy('created_at', 'desc')->get();
        $user = auth('sanctum')->user();
        $wishlistIds = $user
            ? Wishlist::where('user_id', $user->id)->pluck('product_id')->all()
            : [];

        $products->transform(function ($product) use ($wishlistIds) {
            if ($product->image_path) {
                $product->image_path = MediaUrl::normalize($product->image_path);
            }
            $product->images->transform(function ($image) {
                if ($image->image_path) {
                    $image->image_path = MediaUrl::normalize($image->image_path);
                }
                return $image;
            });
            $product->setAttribute('in_wishlist', in_array($product->id, $wishlistIds, true));
            return $product;
        });

        return response()->json($products);
    }

    public function show(Request $request, $identifier)
    {
        $query = Product::with('images', 'reviews.user');

        if (is_numeric($identifier)) {
            $query->where('id', $identifier)->orWhere('slug', $identifier);
        } else {
            $query->where('slug', $identifier);
        }

        $product = $query->firstOrFail();

        if ($product->image_path) {
            $product->image_path = MediaUrl::normalize($product->image_path);
        }

        $product->images->transform(function ($image) {
            if ($image->image_path) {
                $image->image_path = MediaUrl::normalize($image->image_path);
            }
            return $image;
        });

        $user = auth('sanctum')->user();
        $visitorKey = !$user ? substr(trim((string) $request->header('X-Visitor-Id', '')), 0, 128) : null;
        if (!$user && !$visitorKey) {
            $visitorKey = sha1((string) $request->ip() . '|' . (string) $request->userAgent());
        }

        $inWishlist = $user
            ? Wishlist::where('user_id', $user->id)->where('product_id', $product->id)->exists()
            : false;
        $product->setAttribute('in_wishlist', $inWishlist);

        $purchasedUserIds = OrderItem::where('product_id', $product->id)
            ->whereHas('order', fn ($q) => $q->whereIn('status', ['paid', 'processing', 'shipped']))
            ->with('order:id,user_id')
            ->get()
            ->pluck('order.user_id')
            ->filter()
            ->unique()
            ->all();

        $reviewIds = $product->reviews->pluck('id')->all();
        $votesMap = [];
        if (!empty($reviewIds)) {
            $votesMap = ReviewVote::whereIn('review_id', $reviewIds)
                ->when($user, fn ($q) => $q->where('user_id', $user->id))
                ->when(!$user, fn ($q) => $q->where('visitor_key', $visitorKey))
                ->pluck('vote', 'review_id')
                ->all();
        }

        $product->reviews->transform(function ($review) use ($purchasedUserIds, $votesMap) {
            $verified = (bool) $review->is_verified_purchase || in_array($review->user_id, $purchasedUserIds, true);
            $review->setAttribute('is_verified_purchase', $verified);
            $review->setAttribute('user_vote', $votesMap[$review->id] ?? null);
            return $review;
        });

        $relatedProducts = Product::where('is_active', true)
            ->where('type', $product->type)
            ->where('id', '!=', $product->id)
            ->inRandomOrder()
            ->take(4)
            ->get();

        $relatedProducts->transform(function ($rp) {
            if ($rp->image_path) {
                $rp->image_path = MediaUrl::normalize($rp->image_path);
            }
            return $rp;
        });

        $product->setAttribute('related_products', $relatedProducts);

        return response()->json($product);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => 'required|in:digital,contract,hr_training,hardware',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|in:NGN,USD',
            'is_active' => 'required|boolean',
            'allow_quantity' => 'nullable|boolean',
            'stock_quantity' => 'nullable|integer|min:0',
            'sku' => 'nullable|string|max:100',
            'highlights' => 'nullable|array',
            'highlights.*' => 'string|max:255',
            'image_path' => 'nullable|string',
            'r2_file_path' => 'nullable|string',
            'gallery_images' => 'nullable|array',
            'gallery_images.*' => 'string',
        ]);

        if (!array_key_exists('allow_quantity', $validated) || $validated['allow_quantity'] === null) {
            $validated['allow_quantity'] = $validated['type'] === 'hardware';
        }

        $validated['slug'] = Str::slug($validated['name']) . '-' . uniqid();
        $product = Product::create($validated);

        if ($request->has('gallery_images') && is_array($request->gallery_images)) {
            $baseUrl = rtrim((string) env('CLOUDFLARE_R2_URL', ''), '/');
            foreach ($request->gallery_images as $index => $path) {
                $cleanPath = $baseUrl !== '' ? str_replace($baseUrl . '/', '', $path) : $path;
                $product->images()->create([
                    'image_path' => $cleanPath,
                    'sort_order' => $index,
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Product created successfully',
            'product' => $product->load('images'),
        ]);
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => 'required|in:digital,contract,hr_training,hardware',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|in:NGN,USD',
            'is_active' => 'required|boolean',
            'allow_quantity' => 'nullable|boolean',
            'stock_quantity' => 'nullable|integer|min:0',
            'sku' => 'nullable|string|max:100',
            'highlights' => 'nullable|array',
            'highlights.*' => 'string|max:255',
            'image_path' => 'nullable|string',
            'r2_file_path' => 'nullable|string',
            'gallery_images' => 'nullable|array',
            'gallery_images.*' => 'string',
        ]);

        if ($request->name !== $product->name) {
            $validated['slug'] = Str::slug($validated['name']) . '-' . uniqid();
        }

        $product->update($validated);

        if ($request->has('gallery_images')) {
            $existingPaths = $product->images()->pluck('image_path')->toArray();
            $newPaths = $request->gallery_images;
            $baseUrl = rtrim((string) env('CLOUDFLARE_R2_URL', ''), '/');

            $cleanNewPaths = array_map(
                fn ($path) => $baseUrl !== '' ? str_replace($baseUrl . '/', '', $path) : $path,
                $newPaths
            );

            $toDelete = array_diff($existingPaths, $cleanNewPaths);

            foreach ($toDelete as $pathToDelete) {
                if (!Str::startsWith($pathToDelete, 'http')) {
                    try {
                        Storage::disk('r2')->delete($pathToDelete);
                    } catch (\Throwable) {
                    }
                }
            }

            $product->images()->delete();
            foreach ($cleanNewPaths as $index => $cleanPath) {
                $product->images()->create([
                    'image_path' => $cleanPath,
                    'sort_order' => $index,
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Product updated successfully',
            'product' => $product->load('images'),
        ]);
    }

    public function destroy($id)
    {
        $product = Product::with('images')->findOrFail($id);
        $baseUrl = rtrim((string) env('CLOUDFLARE_R2_URL', ''), '/');

        $imagePath = $product->image_path;
        if ($imagePath && $baseUrl !== '' && Str::startsWith($imagePath, $baseUrl)) {
            $imagePath = str_replace($baseUrl . '/', '', $imagePath);
        }
        if ($imagePath && !Str::startsWith($imagePath, 'http')) {
            try {
                Storage::disk('r2')->delete($imagePath);
            } catch (\Throwable) {
            }
        }

        $r2Path = $product->r2_file_path;
        if ($r2Path && $baseUrl !== '' && Str::startsWith($r2Path, $baseUrl)) {
            $r2Path = str_replace($baseUrl . '/', '', $r2Path);
        }
        if ($r2Path && !Str::startsWith($r2Path, 'http')) {
            try {
                Storage::disk('r2')->delete($r2Path);
            } catch (\Throwable) {
            }
        }

        foreach ($product->images as $galleryImage) {
            $gPath = $galleryImage->image_path;
            if ($gPath && $baseUrl !== '' && Str::startsWith($gPath, $baseUrl)) {
                $gPath = str_replace($baseUrl . '/', '', $gPath);
            }
            if ($gPath && !Str::startsWith($gPath, 'http')) {
                try {
                    Storage::disk('r2')->delete($gPath);
                } catch (\Throwable) {
                }
            }
        }

        $product->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Product and files deleted successfully',
        ]);
    }
}
