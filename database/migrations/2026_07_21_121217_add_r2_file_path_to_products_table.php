<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            // Adds the column right after the price (or wherever you prefer)
            // It must be nullable because Hardware products won't have digital assets
            $table->string('r2_file_path')->nullable()->after('price'); 
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('r2_file_path');
        });
    }
};