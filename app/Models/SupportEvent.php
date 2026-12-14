<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'conversation_id',
        'event_type',
        'actor',
        'latency_ms',
        'detail',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'latency_ms' => 'integer',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public static function record(
        string $eventType,
        string $actor,
        ?string $conversationId = null,
        ?int $latencyMs = null,
        ?string $detail = null,
        array $metadata = []
    ): void {
        try {
            static::create([
                'conversation_id' => $conversationId,
                'event_type' => $eventType,
                'actor' => $actor,
                'latency_ms' => $latencyMs,
                'detail' => $detail,
                'metadata' => empty($metadata) ? null : $metadata,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Do not fail primary request if event telemetry insert fails
        }
    }
}
