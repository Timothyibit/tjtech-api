<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chats', function (Blueprint $table) {
            $table->string('id')->primary(); // FIXED: Changed from uuid() to string()
            $table->string('title')->nullable();
            
            $table->string('user_id')->index();
            
            $table->enum('visibility', ['public', 'private'])->default('private');
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->string('id')->primary(); // FIXED: Changed from uuid() to string()
            
            // Rebuilding the foreign key connection for string types
            $table->string('chat_id');
            $table->foreign('chat_id')->references('id')->on('chats')->cascadeOnDelete();
            
            $table->enum('role', ['user', 'assistant', 'system']);
            $table->json('parts')->nullable();
            $table->timestamps();

            $table->index('chat_id');
        });

        Schema::create('votes', function (Blueprint $table) {
            // Rebuilding the foreign key connection for string types
            $table->string('chat_id');
            $table->foreign('chat_id')->references('id')->on('chats')->cascadeOnDelete();
            
            $table->string('message_id');
            $table->foreign('message_id')->references('id')->on('messages')->cascadeOnDelete();
            
            $table->boolean('is_upvoted');
            
            $table->primary(['chat_id', 'message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votes');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('chats');
    }
};