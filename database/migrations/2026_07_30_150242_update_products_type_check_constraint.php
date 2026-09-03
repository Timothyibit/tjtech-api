<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE products DROP CONSTRAINT products_type_check');
        
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_type_check CHECK (type::text IN ('digital', 'contract', 'hr_training', 'hardware'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE products DROP CONSTRAINT products_type_check');
        
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_type_check CHECK (type::text IN ('digital', 'hr_training', 'hardware'))");
    }
};