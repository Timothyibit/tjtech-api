<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReviewVote extends Model
{
    use HasFactory;

    protected $fillable = [
        'review_id',
        'user_id',
        'visitor_key',
        'vote',
    ];

    public function review()
    {
        return $this->belongsTo(Review::class);
    }
}
