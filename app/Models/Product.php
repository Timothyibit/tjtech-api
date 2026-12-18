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
        'allow_quantity',
        'stock_quantity',
        'sku',
        'highlights',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'allow_quantity' => 'boolean',
        'stock_quantity' => 'integer',
        'price' => 'decimal:2',
        'highlights' => 'array',
    ];

    // Automatically attach these calculated fields to all API responses
    protected $appends = ['average_rating', 'reviews_count', 'effective_allow_quantity'];

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order', 'asc');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function getAverageRatingAttribute()
    {
        return round($this->reviews()->avg('rating') ?: 0, 1);
    }

    public function getReviewsCountAttribute()
    {
        return $this->reviews()->count();
    }

    public function getEffectiveAllowQuantityAttribute(): bool
    {
        if (!is_null($this->allow_quantity)) {
            return (bool) $this->allow_quantity;
        }

        return $this->type === 'hardware';
    }
}
