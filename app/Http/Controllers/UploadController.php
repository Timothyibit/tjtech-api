<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\SupportConversation;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    public function store(Request $request, ?string $chatId = null)
    {
        $request->validate([
            'files' => 'required|file|max:10240',
        ]);

        $userId = Auth::guard('sanctum')->id() ?? Auth::id();
        $user = Auth::guard('sanctum')->user() ?? Auth::user();
        $username = $user?->username ?: ($user ? 'user_' . $user->id : 'visitor');
        $folderChat = $chatId ?: 'general';

        if ($chatId) {
            $supportConv = SupportConversation::find($chatId);
            if ($supportConv && $supportConv->user_id && $userId && (string) $supportConv->user_id !== (string) $userId) {
                return response()->json(['message' => 'You do not have permission.'], 403);
            }
            $chat = Chat::find($chatId);
            if ($chat && $userId && (string) $chat->user_id !== (string) $userId) {
                return response()->json(['message' => 'You do not have permission.'], 403);
            }
        }

        $file = $request->file('files');
        $extension = $file->getClientOriginalExtension() ?: 'bin';
        $randomName = Str::random(20) . '.' . $extension;

        $disk = MediaUrl::publicDisk();
        $path = $file->storeAs("support/{$username}/{$folderChat}", $randomName, $disk);
        if ($disk === 'r2') {
            try {
                Storage::disk('r2')->setVisibility($path, 'public');
            } catch (\Throwable) {
            }
        }

        return response()->json([
            'url' => MediaUrl::urlFor($path, $disk),
            'pathname' => $path,
            'size' => $file->getSize(),
            'type' => $file->getMimeType(),
        ]);
    }

    public function destroy(Request $request)
    {
        $pathname = (string) $request->query('pathname', '');
        if ($pathname === '') {
            return response()->json(['message' => 'Pathname required'], 400);
        }

        $user = Auth::guard('sanctum')->user() ?? Auth::user();
        $username = $user?->username ?: ($user ? 'user_' . $user->id : 'visitor');

        if (!Str::startsWith($pathname, ["{$username}/", "support/{$username}/"])) {
            return response()->json(['message' => 'You do not have permission.'], 403);
        }

        $disk = MediaUrl::publicDisk();
        Storage::disk($disk)->delete($pathname);

        return response()->json([], 204);
    }
}
