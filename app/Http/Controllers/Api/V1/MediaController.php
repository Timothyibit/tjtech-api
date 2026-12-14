<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    public function show(string $path): Response
    {
        $clean = ltrim(str_replace('\\', '/', $path), '/');
        if ($clean === '' || str_contains($clean, '..') || str_contains($clean, "\0")) {
            return response()->json(['message' => 'Invalid media path.'], 400);
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($clean)) {
            return response()->json(['message' => 'Media file not found.'], 404);
        }

        return response()->file($disk->path($clean), [
            'Cache-Control' => 'public, max-age=604800',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }
}
