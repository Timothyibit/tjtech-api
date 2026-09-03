<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            // Links the review to the customer who wrote it
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Links the review to the specific product
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // Stores a 1 to 5 star rating
            $table->tinyInteger('rating')->unsigned();
            // The actual written review
            $table->text('comment')->nullable();
            
            // Ensures a user can only review a specific product once
            $table->unique(['user_id', 'product_id']);
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};