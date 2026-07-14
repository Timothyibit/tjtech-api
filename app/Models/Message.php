<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;

    protected $guarded = [];

    // CRITICAL: Tell Laravel the ID is a string, not a number or strict UUID
    public $incrementing = false;
    protected $keyType = 'string';

    // Cast the 'parts' JSON column back to a PHP array automatically
    protected $casts = [
        'parts' => 'array',
    ];

    public function chat()
    {
        return $this->belongsTo(Chat::class);
    }
}