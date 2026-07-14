<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            // Adding JSON columns to hold Nuxt UI Pro nested object structures
            $table->json('image')->nullable()->after('content');
            $table->json('authors')->nullable()->after('image');
            $table->json('badge')->nullable()->after('authors');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['image', 'authors', 'badge']);
        });
    }
};