<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vote extends Model
{
    // Your original setup
    protected $guarded = [];
    public $incrementing = false;
   
    
    protected $casts = [
        'is_upvoted' => 'boolean',
    ];

    // THE FIX: Stop Laravel from looking for updated_at / created_at
    public $timestamps = false;
}