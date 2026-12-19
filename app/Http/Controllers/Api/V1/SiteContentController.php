<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\SiteDefaults;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SiteContentController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json($this->buildMergedPayload());
    }

    public function adminIndex(): JsonResponse
    {
        $customized = [];
        $updatedAt = null;

        try {
            if (Schema::hasTable('site_settings')) {
                $rows = SiteSetting::all(['key', 'updated_at']);
                $customized = $rows->pluck('key')->values()->all();
                $updatedAt = $rows->max('updated_at');
            }
        } catch (\Throwable) {
            // Table may not be migrated yet; fall back cleanly to defaults.
        }

        return response()->json([
            'sections' => $this->buildMergedPayload(),
            'customized_sections' => $customized,
            'allowed_sections' => SiteDefaults::allowedKeys(),
            'updated_at' => $updatedAt,
        ]);
    }

    public function updateAll(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sections' => 'required|array',
        ]);

        if (!Schema::hasTable('site_settings')) {
            return response()->json([
                'message' => 'The site_settings table has not been migrated yet.',
            ], 503);
        }

        $allowed = SiteDefaults::allowedKeys();
        $userId = $request->user()?->id;

        DB::transaction(function () use ($validated, $allowed, $userId) {
            foreach ($validated['sections'] as $key => $payload) {
                if (!in_array($key, $allowed, true) || !is_array($payload)) {
                    continue;
                }
                SiteSetting::setKey($key, $payload, $userId);
            }
        });

        return response()->json([
            'message' => 'Site content updated successfully.',
            'sections' => $this->buildMergedPayload(),
        ]);
    }

    public function updateSection(Request $request, string $key): JsonResponse
    {
        if (!in_array($key, SiteDefaults::allowedKeys(), true)) {
            return response()->json([
                'message' => "Unknown site content section: {$key}",
            ], 422);
        }

        if (!Schema::hasTable('site_settings')) {
            return response()->json([
                'message' => 'The site_settings table has not been migrated yet.',
            ], 503);
        }

        $validated = $request->validate([
            'payload' => 'required|array',
        ]);

        $record = SiteSetting::setKey($key, $validated['payload'], $request->user()?->id);

        return response()->json([
            'message' => 'Section saved successfully.',
            'section' => $key,
            'payload' => $record->payload,
            'updated_at' => $record->updated_at,
        ]);
    }

    public function resetSection(string $key): JsonResponse
    {
        if (!in_array($key, SiteDefaults::allowedKeys(), true)) {
            return response()->json([
                'message' => "Unknown site content section: {$key}",
            ], 422);
        }

        if (Schema::hasTable('site_settings')) {
            SiteSetting::where('key', $key)->delete();
        }

        $defaults = SiteDefaults::all();

        return response()->json([
            'message' => 'Section reset to default content.',
            'section' => $key,
            'payload' => $defaults[$key] ?? [],
        ]);
    }

    private function buildMergedPayload(): array
    {
        $defaults = SiteDefaults::all();

        try {
            if (!Schema::hasTable('site_settings')) {
                return $defaults;
            }

            $rows = SiteSetting::all(['key', 'payload']);
            foreach ($rows as $row) {
                if (array_key_exists($row->key, $defaults) && is_array($row->payload)) {
                    $defaults[$row->key] = $row->payload;
                }
            }
        } catch (\Throwable) {
            return $defaults;
        }

        return $defaults;
    }
}
