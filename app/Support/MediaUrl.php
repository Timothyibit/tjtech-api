<?php

namespace App\Support;

use Illuminate\Support\Str;

class MediaUrl
{
    public static function hasR2(): bool
    {
        return trim((string) env('CLOUDFLARE_R2_URL', '')) !== ''
            && trim((string) config('filesystems.disks.r2.bucket', '')) !== '';
    }

    public static function publicDisk(): string
    {
        return self::hasR2() ? 'r2' : 'public';
    }

    public static function urlFor(string $path, ?string $disk = null): string
    {
        $clean = ltrim($path, '/');
        if ($clean === '') {
            return '';
        }

        $targetDisk = $disk ?: self::publicDisk();
        if ($targetDisk === 'r2' && trim((string) env('CLOUDFLARE_R2_URL', '')) !== '') {
            return rtrim((string) env('CLOUDFLARE_R2_URL'), '/') . '/' . $clean;
        }

        return url('/api/v1/media/' . $clean);
    }

    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        // Normalize legacy local /storage/... or /api/v1/media/... URLs onto current host or R2
        if (preg_match('#^https?://[^/]+/(?:storage|api/v1/media)/(.+)$#i', $trimmed, $m)) {
            $rel = ltrim(strtok($m[1], '?'), '/');
            return self::urlFor($rel);
        }

        if (Str::startsWith($trimmed, ['http://', 'https://', 'data:', '/assets/'])) {
            return $trimmed;
        }

        if (Str::startsWith($trimmed, ['/storage/', 'storage/'])) {
            $rel = preg_replace('#^/?storage/#', '', $trimmed);
            return self::urlFor((string) $rel);
        }

        return self::urlFor($trimmed);
    }
}
