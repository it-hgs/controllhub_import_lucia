<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Table untuk audit trail setiap action approval
     */
    public function up(): void
    {
        Schema::create('so_approval_histories', function (Blueprint $table) {
            $table->id();
            
            // Link to approval header
            $table->foreignId('so_approval_id')->constrained('so_approvals')->cascadeOnDelete();
            
            // Action type: CREATED, SUBMITTED, APPROVED, REJECTED, ESCALATED, CANCELLED, RESUBMITTED
            $table->string('action_type', 30);
            
            // Level (for approval/rejection actions)
            $table->tinyInteger('approval_level')->nullable();
            
            // User who performed the action
            $table->foreignId('action_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action_by_name', 100)->nullable(); // Store name for audit
            $table->string('action_by_role', 50)->nullable();
            
            // Status change
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            
            // Notes/comments
            $table->text('note')->nullable();
            
            // Additional data (JSON for flexible storage)
            $table->json('metadata')->nullable();
            
            // IP and user agent for security audit
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            
            $table->timestamp('created_at')->useCurrent();
            
            // Indexes
            $table->index('action_type');
            $table->index('action_by');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('so_approval_histories');
    }
};
