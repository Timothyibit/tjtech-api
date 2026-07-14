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
}