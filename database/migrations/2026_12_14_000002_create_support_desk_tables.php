<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('support_conversations')) {
            Schema::create('support_conversations', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('visitor_id')->nullable()->index();
                $table->string('customer_name')->default('Website Visitor');
                $table->string('customer_email')->nullable()->index();
                $table->string('title')->nullable();
                $table->string('category')->default('general');
                $table->string('channel')->default('ai_support');
                $table->string('status')->default('open')->index();
                $table->string('visibility')->default('private');
                $table->boolean('unread_by_admin')->default(true)->index();
                $table->unsignedInteger('ai_requested_count')->default(0);
                $table->timestamp('last_message_at')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_messages')) {
            Schema::create('support_messages', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->string('conversation_id')->index();
                $table->foreign('conversation_id')->references('id')->on('support_conversations')->cascadeOnDelete();
                $table->string('sender_type')->default('customer');
                $table->string('sender_name')->default('Customer');
                $table->string('sender_email')->nullable();
                $table->string('role')->default('user');
                $table->longText('content');
                $table->json('parts')->nullable();
                $table->boolean('is_internal_note')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('support_votes')) {
            Schema::create('support_votes', function (Blueprint $table) {
                $table->string('conversation_id');
                $table->foreign('conversation_id')->references('id')->on('support_conversations')->cascadeOnDelete();
                $table->string('message_id');
                $table->foreign('message_id')->references('id')->on('support_messages')->cascadeOnDelete();
                $table->boolean('is_upvoted');
                $table->timestamps();

                $table->primary(['conversation_id', 'message_id']);
            });
        }

        if (!Schema::hasTable('support_events')) {
            Schema::create('support_events', function (Blueprint $table) {
                $table->id();
                $table->string('conversation_id')->nullable()->index();
                $table->string('event_type')->index();
                $table->string('actor')->default('system');
                $table->unsignedInteger('latency_ms')->nullable();
                $table->text('detail')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('support_events');
        Schema::dropIfExists('support_votes');
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_conversations');
    }
};
