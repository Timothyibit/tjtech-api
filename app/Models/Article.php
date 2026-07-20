<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    // Cast the new JSON columns to arrays
    protected $casts = [
        'published_at' => 'datetime',
        'embedding' => 'array',
        'image' => 'array',
        'authors' => 'array',
        'badge' => 'array',
        'content' => 'array', // Added to handle the modular JSON blocks
    ];

    /**
     * Get the author of the article.
     */
    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}