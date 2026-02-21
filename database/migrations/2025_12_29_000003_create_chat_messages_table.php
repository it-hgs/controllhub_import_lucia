<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CONSOLIDATED MIGRATION: chat_messages table
 * 
 * Merged from:
 * - 2025_12_29_000003_create_chat_messages_table.php (base)
 * - 2025_12_30_000001_add_is_forwarded_to_chat_messages_table.php
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_group_id')->constrained('chat_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reply_to_id')->nullable()->constrained('chat_messages')->nullOnDelete();
            $table->text('message')->nullable();
            $table->enum('type', ['text', 'image', 'pdf'])->default('text');
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->boolean('is_forwarded')->default(false); // Added from add_is_forwarded
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index(['chat_group_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
