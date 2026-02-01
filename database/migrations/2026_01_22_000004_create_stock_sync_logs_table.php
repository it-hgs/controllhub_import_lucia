<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_sync_logs', function (Blueprint $table) {
            $table->id();
            
            // Sync details
            $table->enum('sync_type', ['full', 'incremental', 'manual'])->default('full');
            $table->enum('status', ['started', 'running', 'completed', 'failed'])->default('started');
            
            // Stats
            $table->integer('records_fetched')->default(0);
            $table->integer('records_updated')->default(0);
            $table->integer('records_created')->default(0);
            $table->integer('records_skipped')->default(0);
            
            // Timing
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->integer('duration_seconds')->nullable();
            
            // Error tracking
            $table->text('error_message')->nullable();
            $table->json('error_details')->nullable();
            
            // Who triggered
            $table->string('triggered_by', 100)->nullable()->comment('scheduler, manual, user_id');
            
            // Additional metadata
            $table->json('metadata')->nullable()->comment('Additional sync information');
            
            // Timestamps
            $table->timestamps();
            
            // Indexes
            $table->index('status');
            $table->index('started_at');
            $table->index('sync_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_sync_logs');
    }
};
