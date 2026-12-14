<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportVote extends Model
{
    public $incrementing = false;

    protected $fillable = [
        'conversation_id',
        'message_id',
        'is_upvoted',
    ];

    protected function casts(): array
    {
        return [
            'is_upvoted' => 'boolean',
        ];
    }
}
