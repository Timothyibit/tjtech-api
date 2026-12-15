<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admin_broadcasts')) {
            Schema::create('admin_broadcasts', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title', 200);
                $table->text('message');
                $table->string('level', 32)->default('info');
                $table->string('audience', 32)->default('all');
                $table->json('recipient_ids')->nullable();
                $table->string('action_label', 80)->nullable();
                $table->string('action_url', 255)->nullable();
                $table->unsignedInteger('sent_count')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('broadcast_id')->nullable()->constrained('admin_broadcasts')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('sender_name', 120)->default('T-J Tech Admin');
                $table->string('title', 200);
                $table->text('body');
                $table->string('level', 32)->default('info');
                $table->string('action_label', 80)->nullable();
                $table->string('action_url', 255)->nullable();
                $table->timestamp('read_at')->nullable()->index();
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('admin_broadcasts');
    }
};
