<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'status')) {
                    $table->string('status')->default('active');
                }
                if (!Schema::hasColumn('users', 'location')) {
                    $table->string('location')->nullable();
                }
                if (!Schema::hasColumn('users', 'phone')) {
                    $table->string('phone')->nullable();
                }
                if (!Schema::hasColumn('users', 'bio')) {
                    $table->text('bio')->nullable();
                }
            });
        }

        if (DB::getDriverName() !== 'pgsql') {
            if (Schema::hasTable('articles') && !Schema::hasColumn('articles', 'embedding')) {
                Schema::table('articles', function (Blueprint $table) {
                    $table->longText('embedding')->nullable();
                });
            }

            if (Schema::hasTable('faqs') && !Schema::hasColumn('faqs', 'embedding')) {
                Schema::table('faqs', function (Blueprint $table) {
                    $table->longText('embedding')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        // Non-destructive down
    }
};
