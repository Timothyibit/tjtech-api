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
        $products = Product::orderBy('created_at', 'desc')->get();
        $baseUrl = rtrim(env('CLOUDFLARE_R2_URL'), '/');

        $products->transform(function ($product) use ($baseUrl) {
            if ($product->image_path && !Str::startsWith($product->image_path, 'http')) {
                $product->image_path = $baseUrl . '/' . $product->image_path;
            }
            return $product;
        });

        return response()->json($products);
    }

    public function show($identifier)
    {
        $query = Product::query();

        // FIXED: Prevent PostgreSQL from crashing when checking string slugs against integer IDs
        if (is_numeric($identifier)) {
            $query->where('id', $identifier)->orWhere('slug', $identifier);
        } else {
            $query->where('slug', $identifier);
        }

        $product = $query->firstOrFail();

        $baseUrl = rtrim(env('CLOUDFLARE_R2_URL'), '/');
        
        if ($product->image_path && !Str::startsWith($product->image_path, 'http')) {
            $product->image_path = $baseUrl . '/' . $product->image_path;
        }
        
        return response()->json($product);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => 'required|in:digital,hr_training,hardware',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|in:NGN,USD',
            'is_active' => 'required|boolean',
            'image_path' => 'nullable|string',
            'r2_file_path' => 'nullable|string'
        ]);

        $validated['slug'] = Str::slug($validated['name']) . '-' . uniqid();
        $product = Product::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Product created successfully',
            'product' => $product
        ]);
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'type' => 'required|in:digital,hr_training,hardware',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|in:NGN,USD',
            'is_active' => 'required|boolean',
            'image_path' => 'nullable|string',
            'r2_file_path' => 'nullable|string'
        ]);

        if ($request->name !== $product->name) {
            $validated['slug'] = Str::slug($validated['name']) . '-' . uniqid();
        }

        $product->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Product updated successfully',
            'product' => $product
        ]);
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $baseUrl = rtrim(env('CLOUDFLARE_R2_URL'), '/');

        $imagePath = $product->image_path;
        if ($imagePath && Str::startsWith($imagePath, $baseUrl)) {
            $imagePath = str_replace($baseUrl . '/', '', $imagePath);
        }

        $r2Path = $product->r2_file_path;
        if ($r2Path && Str::startsWith($r2Path, $baseUrl)) {
            $r2Path = str_replace($baseUrl . '/', '', $r2Path);
        }

        if ($imagePath && !Str::startsWith($imagePath, 'http')) {
            Storage::disk('r2')->delete($imagePath);
        }
        if ($r2Path && !Str::startsWith($r2Path, 'http')) {
            Storage::disk('r2')->delete($r2Path);
        }

        $product->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Product deleted successfully'
        ]);
    }
}