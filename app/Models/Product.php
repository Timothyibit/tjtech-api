<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    // These are the ONLY fields Laravel is allowed to save to the database
    protected $fillable = [
        'name',
        'slug',
        'description',
        'type',
        'price',
        'currency',
        'image_path',    // <--- Whitelisted Cover Image
        'r2_file_path',  // <--- Whitelisted Digital Asset Path
        'is_active',
    ];

    // Forces PostgreSQL to return these specific formats to Vue
    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'decimal:2'
    ];
    
    // Optional: If you plan to relate products to order items later
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}