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
        Schema::create('sales_follow_up_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('customer_id', 50);
            $table->string('customer_name');
            
            // Task Details
            $table->enum('task_type', ['call', 'visit', 'email', 'cross_sell', 'quote_followup']);
            $table->enum('priority', ['urgent', 'high', 'medium', 'low'])->default('medium');
            $table->enum('reason', ['dormant', 'declining', 'overdue', 'cross_sell_opportunity', 'quote_pending']);
            $table->text('description')->nullable();
            $table->decimal('potential_revenue', 15, 2)->default(0);
            
            // Assignment
            $table->foreignId('assigned_to')->nullable()->constrained('users')->onDelete('set null');
            $table->date('due_date');
            
            // Status Tracking
            $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled'])->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_notes')->nullable();
            
            // Metadata
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            
            // Indexes
            $table->index('customer_id');
            $table->index('assigned_to');
            $table->index('status');
            $table->index('priority');
            $table->index('due_date');
            $table->index('task_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_follow_up_tasks');
    }
};
