<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index()
    {
        // Eager load images so the frontend receives the gallery array
        $products = Product::with('images')->orderBy('created_at', 'desc')->get();
        $baseUrl = rtrim((string) env('CLOUDFLARE_R2_URL', ''), '/');

        $products->transform(function ($product) use ($baseUrl) {
            if ($product->image_path && !Str::startsWith($product->image_path, 'http')) {
                $product->image_path = ($baseUrl !== '' ? $baseUrl . '/' . $product->image_path : $product->image_path);
            }
            
            // Format the gallery image URLs
            $product->images->transform(function ($image) use ($baseUrl) {
                if ($image->image_path && !Str::startsWith($image->image_path, 'http')) {
                    $image->image_path = ($baseUrl !== '' ? $baseUrl . '/' . $image->image_path : $image->image_path);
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
        $baseUrl = rtrim((string) env('CLOUDFLARE_R2_URL', ''), '/');
        
        if ($product->image_path && !Str::startsWith($product->image_path, 'http')) {
            $product->image_path = ($baseUrl !== '' ? $baseUrl . '/' . $product->image_path : $product->image_path);
        }

        $product->images->transform(function ($image) use ($baseUrl) {
            if ($image->image_path && !Str::startsWith($image->image_path, 'http')) {
                $image->image_path = ($baseUrl !== '' ? $baseUrl . '/' . $image->image_path : $image->image_path);
            }
            return $image;
        });
        
        // ==========================================
        // PHASE 2: CROSS-SELLING ENGINE
        // ==========================================
        
        // Fetch up to 4 active products of the same type, excluding the current one
        $relatedProducts = Product::where('is_active', true)
            ->where('type', $product->type)
            ->where('id', '!=', $product->id)
            ->inRandomOrder()
            ->take(4)
            ->get();

        // Format the image URLs for the related products so the frontend can display them
        $relatedProducts->transform(function ($rp) use ($baseUrl) {
            if ($rp->image_path && !Str::startsWith($rp->image_path, 'http')) {
                $rp->image_path = ($baseUrl !== '' ? $baseUrl . '/' . $rp->image_path : $rp->image_path);
            }
            return $rp;
        });

        // Attach the related products to the main product object
        $product->setAttribute('related_products', $relatedProducts);
        
        // ==========================================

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
            'gallery_images' => 'nullable|array', // Accept the array from Vue
            'gallery_images.*' => 'string'
        ]);

        $validated['slug'] = Str::slug($validated['name']) . '-' . uniqid();
        $product = Product::create($validated);

        // Save the gallery images to the database
        if ($request->has('gallery_images') && is_array($request->gallery_images)) {
            foreach ($request->gallery_images as $index => $path) {
                $baseUrl = rtrim((string) env('CLOUDFLARE_R2_URL', ''), '/');
                $cleanPath = ($baseUrl !== '' ? str_replace($baseUrl . '/', '', $path) : $path);
                
                $product->images()->create([
                    'image_path' => $cleanPath,
                    'sort_order' => $index
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Product created successfully',
            'product' => $product->load('images')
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
            'gallery_images' => 'nullable|array', // Accept the array from Vue
            'gallery_images.*' => 'string'
        ]);

        if ($request->name !== $product->name) {
            $validated['slug'] = Str::slug($validated['name']) . '-' . uniqid();
        }

        $product->update($validated);

        // Sync the gallery images
        if ($request->has('gallery_images')) {
            $existingPaths = $product->images()->pluck('image_path')->toArray();
            $newPaths = $request->gallery_images;
            $baseUrl = rtrim((string) env('CLOUDFLARE_R2_URL', ''), '/');
            
            // Clean the incoming URLs so we can compare them to the DB
            $cleanNewPaths = array_map(function($path) use ($baseUrl) {
                return ($baseUrl !== '' ? str_replace($baseUrl . '/', '', $path) : $path);
            }, $newPaths);
            
            // Delete removed images from Cloudflare R2
            $toDelete = array_diff($existingPaths, $cleanNewPaths);
            foreach ($toDelete as $pathToDelete) {
                if (!Str::startsWith($pathToDelete, 'http')) {
                    Storage::disk('r2')->delete($pathToDelete);
                }
            }
            
            // Rebuild the gallery in the database
            $product->images()->delete();
            foreach ($cleanNewPaths as $index => $cleanPath) {
                $product->images()->create([
                    'image_path' => $cleanPath,
                    'sort_order' => $index
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Product updated successfully',
            'product' => $product->load('images')
        ]);
    }

    public function destroy($id)
    {
        $product = Product::with('images')->findOrFail($id);
        $baseUrl = rtrim((string) env('CLOUDFLARE_R2_URL', ''), '/');

        $imagePath = $product->image_path;
        if ($imagePath && ($baseUrl !== '' && Str::startsWith($imagePath, $baseUrl))) {
            $imagePath = str_replace($baseUrl . '/', '', $imagePath);
        }
        if ($imagePath && !Str::startsWith($imagePath, 'http')) {
            Storage::disk('r2')->delete($imagePath);
        }

        $r2Path = $product->r2_file_path;
        if ($r2Path && ($baseUrl !== '' && Str::startsWith($r2Path, $baseUrl))) {
            $r2Path = str_replace($baseUrl . '/', '', $r2Path);
        }
        if ($r2Path && !Str::startsWith($r2Path, 'http')) {
            Storage::disk('r2')->delete($r2Path);
        }

        // Delete all gallery files from R2
        foreach ($product->images as $galleryImage) {
            $gPath = $galleryImage->image_path;
            if ($gPath && ($baseUrl !== '' && Str::startsWith($gPath, $baseUrl))) {
                $gPath = str_replace($baseUrl . '/', '', $gPath);
            }
            if ($gPath && !Str::startsWith($gPath, 'http')) {
                Storage::disk('r2')->delete($gPath);
            }
        }

        $product->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Product and files deleted successfully'
        ]);
    }
}