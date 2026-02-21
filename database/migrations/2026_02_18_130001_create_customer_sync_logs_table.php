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
        Schema::create('customer_sync_logs', function (Blueprint $table) {
            $table->id();
            
            // References
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('import_id')->nullable()->constrained('customer_imports')->nullOnDelete();
            
            // Action Info
            $table->enum('action', ['created', 'updated', 'verified', 'archived'])->index();
            $table->string('source', 50); // lucia, manual, internal, api
            
            // Change Details (NULL for create action)
            $table->string('field_name', 100)->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            
            // Audit Info
            $table->foreignId('changed_by')->constrained('users')->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('notes')->nullable();
            
            $table->timestamp('created_at')->useCurrent(); // Immutable - no updated_at
            
            // Indexes for common queries
            $table->index('customer_id');
            $table->index('changed_by');
            $table->index('created_at');
            $table->index(['customer_id', 'action']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_sync_logs');
    }
};
