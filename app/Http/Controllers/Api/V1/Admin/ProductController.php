<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('images')->orderBy('created_at', 'desc')->get();

        $products->transform(function ($product) {
            if ($product->image_path) {
                $product->image_path = MediaUrl::normalize($product->image_path);
            }

            $product->images->transform(function ($image) {
                if ($image->image_path) {
                    $image->image_path = MediaUrl::normalize($image->image_path);
                }
                return $image;
            });

            return $product;
        });

        return response()->json($products);
    }

    public function show($identifier)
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
            'image_path' => 'nullable|string',
            'r2_file_path' => 'nullable|string',
            'gallery_images' => 'nullable|array',
            'gallery_images.*' => 'string',
        ]);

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
