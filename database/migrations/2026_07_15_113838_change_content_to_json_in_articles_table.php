<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Packages existing plain text into our new JSON block array structure
        DB::statement("ALTER TABLE articles ALTER COLUMN content TYPE json USING json_build_array(json_build_object('id', 'legacy-data', 'type', 'rich-text', 'content', content))");
    }

    public function down(): void
    {
        // Reverts the JSON array back to a raw text string if you rollback
        DB::statement("ALTER TABLE articles ALTER COLUMN content TYPE text USING content::text");
    }
};