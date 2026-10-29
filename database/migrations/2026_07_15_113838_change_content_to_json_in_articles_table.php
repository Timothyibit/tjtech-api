<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE articles ALTER COLUMN content TYPE json USING json_build_array(json_build_object('id', 'legacy-data', 'type', 'rich-text', 'content', content))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE articles ALTER COLUMN content TYPE text USING content::text");
        }
    }
};
