<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PortfolioSetting;
use App\Support\MediaUrl;
use App\Support\PortfolioDefaults;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PortfolioController extends Controller
{
    private const ALLOWED_UPLOAD_FOLDERS = [
        'portraits',
        'projects',
        'marquee',
        'testimonials',
        'about',
        'general',
    ];

    public function index(): JsonResponse
    {
        return response()->json($this->buildMergedPayload());
    }

    public function adminIndex(): JsonResponse
    {
        $customized = [];
        $updatedAt = null;

        try {
            if (Schema::hasTable('portfolio_settings')) {
                $rows = PortfolioSetting::all(['section', 'updated_at']);
                $customized = $rows->pluck('section')->values()->all();
                $updatedAt = $rows->max('updated_at');
            }
        } catch (\Throwable) {
            // Table may not be migrated yet; fall back cleanly to defaults.
        }

        return response()->json([
            'sections' => $this->buildMergedPayload(),
            'customized_sections' => $customized,
            'allowed_sections' => PortfolioDefaults::allowedSections(),
            'updated_at' => $updatedAt,
        ]);
    }

    public function updateAll(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sections' => 'required|array',
        ]);

        $allowed = PortfolioDefaults::allowedSections();
        $userId = $request->user()?->id;
        $saved = [];

        DB::transaction(function () use ($validated, $allowed, $userId, &$saved) {
            foreach ($validated['sections'] as $section => $payload) {
                if (!in_array($section, $allowed, true) || !is_array($payload)) {
                    continue;
                }
                PortfolioSetting::putSection($section, $payload, $userId);
                $saved[] = $section;
            }
        });

        return response()->json([
            'status' => 'success',
            'saved_sections' => $saved,
            'sections' => $this->buildMergedPayload(),
        ]);
    }

    public function updateSection(Request $request, string $section): JsonResponse
    {
        if (!in_array($section, PortfolioDefaults::allowedSections(), true)) {
            return response()->json([
                'message' => 'Invalid portfolio section.',
            ], 422);
        }

        $validated = $request->validate([
            'payload' => 'required|array',
        ]);

        PortfolioSetting::putSection($section, $validated['payload'], $request->user()?->id);

        return response()->json([
            'status' => 'success',
            'section' => $section,
            'payload' => $this->normalizeSectionMedia($section, $validated['payload']),
        ]);
    }

    public function resetSection(string $section): JsonResponse
    {
        if (!in_array($section, PortfolioDefaults::allowedSections(), true)) {
            return response()->json([
                'message' => 'Invalid portfolio section.',
            ], 422);
        }

        try {
            if (Schema::hasTable('portfolio_settings')) {
                PortfolioSetting::where('section', $section)->delete();
            }
        } catch (\Throwable) {
            // No-op if table doesn't exist yet.
        }

        return response()->json([
            'status' => 'success',
            'section' => $section,
            'payload' => PortfolioDefaults::get($section),
        ]);
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif,avif|max:10240',
            'file' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif,avif|max:10240',
            'folder' => 'nullable|string|max:32',
        ]);

        $file = $request->file('image') ?? $request->file('file');
        if (!$file) {
            return response()->json([
                'message' => 'Please choose an image file to upload.',
            ], 422);
        }

        $requestedFolder = strtolower(trim((string) $request->input('folder', 'general')));
        $folder = in_array($requestedFolder, self::ALLOWED_UPLOAD_FOLDERS, true)
            ? $requestedFolder
            : 'general';

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png');
        if (!in_array($extension, ['jpeg', 'jpg', 'png', 'webp', 'gif', 'avif'], true)) {
            $extension = 'png';
        }

        $filename = 'pf_' . Str::uuid()->toString() . '.' . $extension;
        $disk = MediaUrl::publicDisk();
        $path = $file->storeAs("portfolio/{$folder}", $filename, $disk);

        if (!$path) {
            return response()->json([
                'message' => 'Unable to store the uploaded image right now.',
            ], 500);
        }

        if ($disk === 'r2') {
            try {
                Storage::disk('r2')->setVisibility($path, 'public');
            } catch (\Throwable) {
                // Public bucket policies may ignore per-object ACLs.
            }
        }

        return response()->json([
            'status' => 'success',
            'url' => MediaUrl::urlFor($path, $disk),
            'path' => $path,
        ]);
    }

    private function buildMergedPayload(): array
    {
        $defaults = PortfolioDefaults::all();
        $stored = [];

        try {
            if (Schema::hasTable('portfolio_settings')) {
                $rows = PortfolioSetting::all(['section', 'payload']);
                foreach ($rows as $row) {
                    if (is_array($row->payload)) {
                        $stored[$row->section] = $row->payload;
                    }
                }
            }
        } catch (\Throwable) {
            // Fall back safely to defaults if DB table isn't migrated yet.
        }

        $merged = [];
        foreach (PortfolioDefaults::allowedSections() as $section) {
            $value = array_key_exists($section, $stored) ? $stored[$section] : ($defaults[$section] ?? []);
            $merged[$section] = $this->normalizeSectionMedia($section, $value);
        }

        return $merged;
    }

    private function normalizeSectionMedia(string $section, array $payload): array
    {
        $normalize = static function (?string $url): string {
            if (!$url) {
                return '';
            }
            $trimmed = trim($url);
            if ($trimmed === '' || Str::startsWith($trimmed, ['/assets/', 'http://', 'https://', 'data:'])) {
                return $trimmed;
            }
            return MediaUrl::normalize($trimmed) ?? $trimmed;
        };

        if ($section === 'profile') {
            foreach (['portraitLight', 'portraitDark'] as $key) {
                if (isset($payload[$key])) {
                    $payload[$key] = $normalize((string) $payload[$key]);
                }
            }
        } elseif ($section === 'hero' && isset($payload['images']) && is_array($payload['images'])) {
            foreach ($payload['images'] as $idx => $img) {
                if (is_array($img) && isset($img['src'])) {
                    $payload['images'][$idx]['src'] = $normalize((string) $img['src']);
                }
            }
        } elseif ($section === 'projects') {
            foreach ($payload as $idx => $project) {
                if (!is_array($project)) {
                    continue;
                }
                if (isset($project['image'])) {
                    $payload[$idx]['image'] = $normalize((string) $project['image']);
                }
                if (isset($project['screenshots']) && is_array($project['screenshots'])) {
                    $payload[$idx]['screenshots'] = array_values(array_map(
                        static fn ($s) => $normalize((string) $s),
                        array_filter($project['screenshots'], static fn ($s) => is_string($s) && trim($s) !== '')
                    ));
                }
            }
        } elseif ($section === 'testimonials') {
            foreach ($payload as $idx => $item) {
                if (is_array($item) && isset($item['author']['avatar']['src'])) {
                    $payload[$idx]['author']['avatar']['src'] = $normalize((string) $item['author']['avatar']['src']);
                }
            }
        } elseif ($section === 'aboutPage') {
            if (isset($payload['portrait'])) {
                $payload['portrait'] = $normalize((string) $payload['portrait']);
            }
            if (isset($payload['images']) && is_array($payload['images'])) {
                foreach ($payload['images'] as $idx => $img) {
                    if (is_array($img) && isset($img['src'])) {
                        $payload['images'][$idx]['src'] = $normalize((string) $img['src']);
                    }
                }
            }
        }

        return $payload;
    }
}
