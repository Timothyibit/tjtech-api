<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportConversation extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'user_id',
        'visitor_id',
        'customer_name',
        'customer_email',
        'title',
        'category',
        'channel',
        'status',
        'visibility',
        'unread_by_admin',
        'ai_requested_count',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'unread_by_admin' => 'boolean',
            'ai_requested_count' => 'integer',
            'last_message_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function messages()
    {
        return $this->hasMany(SupportMessage::class, 'conversation_id')->orderBy('created_at', 'asc');
    }

    public function votes()
    {
        return $this->hasMany(SupportVote::class, 'conversation_id');
    }

    public function events()
    {
        return $this->hasMany(SupportEvent::class, 'conversation_id')->orderBy('id', 'desc');
    }
}
