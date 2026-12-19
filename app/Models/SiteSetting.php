<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'payload',
        'updated_by',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getKey(string $key, array $default = []): array
    {
        $row = static::where('key', $key)->first();
        return is_array($row?->payload) ? $row->payload : $default;
    }

    public static function setKey(string $key, array $payload, ?int $userId = null): self
    {
        return static::updateOrCreate(
            ['key' => $key],
            [
                'payload' => $payload,
                'updated_by' => $userId,
            ]
        );
    }
}
