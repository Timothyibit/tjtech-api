<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class PortfolioSetting extends Model
{
    protected $table = 'portfolio_settings';

    protected $fillable = [
        'section',
        'payload',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getSection(string $section, array $default = []): array
    {
        try {
            if (!Schema::hasTable('portfolio_settings')) {
                return $default;
            }
            $row = static::where('section', $section)->first();
            if (!$row || !is_array($row->payload)) {
                return $default;
            }
            return $row->payload;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function putSection(string $section, array $payload, ?int $userId = null): self
    {
        return static::updateOrCreate(
            ['section' => $section],
            [
                'payload' => $payload,
                'updated_by' => $userId,
            ]
        );
    }
}
