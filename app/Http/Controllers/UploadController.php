<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    /**
     * Translated from api/upload/[chatId].put.ts
     */
    public function store(Request $request, $chatId)
    {
        $request->validate([
            'files' => 'required|file|max:10240', // 10MB limit
        ]);

        $userId = Auth::id() ?? session()->getId();
        $user = Auth::user();
        $username = $user ? $user->username : 'anonymous';

        $chat = Chat::where('id', $chatId)->first();

        if ($chat && $chat->user_id != $userId) {
            return response()->json(['message' => 'You do not have permission.'], 403);
        }

        $file = $request->file('files');
        $extension = $file->getClientOriginalExtension();
        $randomName = Str::random(20) . '.' . $extension;
        
        // Save to storage (Defaults to local storage, can easily be swapped to S3)
        $path = $file->storeAs("{$username}/{$chatId}", $randomName, 'public');

        return response()->json([
            'url' => url('/storage/' . $path),
            'pathname' => $path,
            'size' => $file->getSize(),
            'type' => $file->getMimeType(),
        ]);
    }

    /**
     * Translated from api/upload/[...pathname].delete.ts
     */
    public function destroy(Request $request)
    {
        $pathname = $request->query('pathname');
        
        if (!$pathname) {
            return response()->json(['message' => 'Pathname required'], 400);
        }

        $user = Auth::user();
        $username = $user ? $user->username : 'anonymous';

        // Security check: Only allow deleting files inside their own directory
        if (!Str::startsWith($pathname, "{$username}/")) {
            return response()->json(['message' => 'You do not have permission.'], 403);
        }

        Storage::disk('public')->delete($pathname);

        return response()->json([], 204);
    }
}