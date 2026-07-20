<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    public function generateSecureLink(Request $request)
    {
        $request->validate([
            'file_path' => 'required|string',
        ]);

        $path = $request->input('file_path');

        if (!Storage::disk('r2')->exists($path)) {
            return response()->json(['error' => 'File not found in the cloud drive.'], 404);
        }

        // Generate a cryptographically signed URL that expires in exactly 15 minutes
        $secureUrl = Storage::disk('r2')->temporaryUrl(
            $path,
            now()->addMinutes(15)
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Secure download link generated.',
            'download_url' => $secureUrl,
            'expires_in' => '15 minutes'
        ]);
    }
    public function uploadArticleImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:10240', // 10MB limit
        ]);

        $file = $request->file('image');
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