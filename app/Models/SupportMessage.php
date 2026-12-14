<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportMessage extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'conversation_id',
        'sender_type',
        'sender_name',
        'sender_email',
        'role',
        'content',
        'parts',
        'is_internal_note',
    ];

    protected function casts(): array
    {
        return [
            'parts' => 'array',
            'is_internal_note' => 'boolean',
        ];
    }

    public function conversation()
    {
        return $this->belongsTo(SupportConversation::class, 'conversation_id');
    }
}
