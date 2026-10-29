<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Only run pgvector if using Postgres
        if (DB::getDriverName() === 'pgsql') {
            Schema::ensureVectorExtensionExists();

            Schema::table('articles', function (Blueprint $table) {
                $table->vector('embedding', dimensions: 768)->nullable()->index();
            });

            Schema::table('faqs', function (Blueprint $table) {
                $table->vector('embedding', dimensions: 768)->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('faqs', function (Blueprint $table) {
                $table->dropColumn('embedding');
            });
            
            Schema::table('articles', function (Blueprint $table) {
                $table->dropColumn('embedding');
            });
        }
    }
};