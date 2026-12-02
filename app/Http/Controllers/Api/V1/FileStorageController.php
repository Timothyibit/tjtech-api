<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Product;
use App\Models\OrderItem;

class FileStorageController extends Controller
{
    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $file = $request->file('avatar');
        $extension = $file->getClientOriginalExtension();
        $filename = 'user_' . auth()->id() . '_' . time() . '.' . $extension;

        $path = $file->storeAs('avatars', $filename, 'r2');

        // Setting visibility to public ensures the frontend can render it directly
        Storage::disk('r2')->setVisibility($path, 'public');

        return response()->json([
            'status' => 'success',
            'message' => 'Avatar uploaded to cloud storage.',
            'path' => $path,
        ]);
    }

    public function generateExpiringDownloadUrl(Request $request, $productId)
    {
        $request->merge(['product_id' => $productId]);
        return $this->generateSecureLink($request);
    }

    public function generateSecureLink(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $user = $request->user();
        $productId = $request->product_id;

        // 1. Audit Check: Did this specific user pay for this specific product?
        $hasPurchased = OrderItem::whereHas('order', function ($query) use ($user) {
            $query->where('user_id', $user->id)
                  ->where('status', 'paid');
        })->where('product_id', $productId)->exists();

        if (!$hasPurchased) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. You do not have a paid license for this asset.'
            ], 403);
        }

        $product = Product::find($productId);

        if (!$product->r2_file_path || !Storage::disk('r2')->exists($product->r2_file_path)) {
            return response()->json([
                'status' => 'error',
                'message' => 'The digital asset file is missing from the cloud drive.'
            ], 404);
        }

        // Generate a cryptographically signed URL that expires in exactly 15 minutes
        $secureUrl = Storage::disk('r2')->temporaryUrl(
            $product->r2_file_path,
            now()->addMinutes(15)
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Secure download link generated.',
            'download_url' => $secureUrl,
            'expires_in' => '15 minutes'
        ]);
    }
    
    // NEW: Handles secure digital assets (PDFs, ZIPs, MP4s)
    public function uploadProductAsset(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:512000', // Massive 500MB limit for video courses
        ]);

        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();
        $filename = 'asset_' . Str::uuid() . '.' . $extension;

        // We DO NOT set this to public. It stays private to prevent theft.
        $path = $file->storeAs('products/assets', $filename, 'r2');

        // Returns just the path so the frontend can save it to PostgreSQL
        return response()->json([
            'status' => 'success',
            'url' => $path, 
        ]);
    }

    public function uploadArticleImage(Request $request)
    {
        $request->validate([
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:10240',
            'file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:10240',
        ]);

        $file = $request->file('image') ?? $request->file('file');
        if (!$file) {
            return response()->json(['error' => 'No image file uploaded.'], 422);
        }
        $extension = $file->getClientOriginalExtension();
        // Generate a clean, collision-free filename
        $filename = 'media_' . Str::uuid() . '.' . $extension;

        // Store the file in an 'articles' folder on Cloudflare R2
        $path = $file->storeAs('articles', $filename, 'r2');
        Storage::disk('r2')->setVisibility($path, 'public');

        // Fetch the public Cloudflare domain from your .env
        $baseUrl = rtrim(env('CLOUDFLARE_R2_URL'), '/');
        
        // Ensure we actually have a URL to return
        if (empty($baseUrl)) {
            return response()->json(['error' => 'CLOUDFLARE_R2_URL is not configured in your .env file.'], 500);
        }

        $publicUrl = $baseUrl . '/' . $path;

        return response()->json([
            'status' => 'success',
            'url' => $publicUrl,
        ]);
    }
}