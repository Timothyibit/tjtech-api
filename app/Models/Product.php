<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'type',
        'price',
        'currency',
        'image_path',
        'r2_file_path',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'decimal:2'
    ];
    
    // Automatically attach these calculated fields to all API responses
    protected $appends = ['average_rating', 'reviews_count'];

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order', 'asc');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Connects the reviews table
    public function reviews()
    {
        return $this->hasMany(Review::class)->latest();
    }

    // Calculates the average rating (e.g., 4.5) dynamically
    public function getAverageRatingAttribute()
    {
        return round($this->reviews()->avg('rating') ?: 0, 1);
    }

    // Counts total reviews dynamically
    public function getReviewsCountAttribute()
    {
        return $this->reviews()->count();
    }
}