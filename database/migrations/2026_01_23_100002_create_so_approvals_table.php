<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Table untuk menyimpan header request approval SO
     */
    public function up(): void
    {
        Schema::create('so_approvals', function (Blueprint $table) {
            $table->id();
            
            // Approval code (unique identifier)
            $table->string('approval_code', 50)->unique();
            
            // Link to SO from RCM
            $table->string('so_code', 50)->nullable();
            $table->string('so_import_code', 50)->nullable();
            $table->string('order_code', 50)->nullable(); // For ordertake
            
            // Source system: SO_IMPORT, ORDERTAKE, LUCIA
            $table->string('source_system', 30)->default('SO_IMPORT');
            
            // Customer/Retailer info
            $table->string('retailer_code', 50);
            $table->string('retailer_name', 200)->nullable();
            $table->string('area_code', 20)->nullable();
            $table->string('branch_code', 20)->nullable();
            
            // SO Details
            $table->date('so_date');
            $table->decimal('so_value', 18, 2);
            $table->integer('so_items_count')->default(0);
            
            // Credit Limit Check
            $table->decimal('credit_limit', 18, 2)->default(0);
            $table->decimal('current_ar', 18, 2)->default(0);
            $table->decimal('available_limit', 18, 2)->default(0);
            $table->decimal('over_limit_amount', 18, 2)->default(0);
            $table->decimal('over_limit_percent', 8, 2)->default(0);
            
            // Approval Status
            // PENDING, LEVEL1_PENDING, LEVEL1_APPROVED, LEVEL2_PENDING, LEVEL2_APPROVED, 
            // LEVEL3_PENDING, LEVEL3_APPROVED, LEVEL4_PENDING, APPROVED, REJECTED, CANCELLED
            $table->string('status', 30)->default('PENDING');
            $table->string('rejection_reason', 500)->nullable();
            
            // Approval Level Required & Current
            $table->tinyInteger('level_required')->default(1);
            $table->tinyInteger('current_level')->default(0);
            
            // Config that triggered this approval
            $table->foreignId('config_id')->nullable()->constrained('so_approval_configs')->nullOnDelete();
            
            // Requestor
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('requested_at')->nullable();
            $table->string('request_note', 500)->nullable();
            
            // Urgency
            $table->boolean('is_urgent')->default(false);
            $table->string('urgent_reason', 200)->nullable();
            
            // Level 1 Approval (Supervisor)
            $table->foreignId('level1_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('level1_approved_at')->nullable();
            $table->string('level1_status', 20)->nullable(); // APPROVED, REJECTED, SKIPPED
            $table->string('level1_note', 500)->nullable();
            
            // Level 2 Approval (Area Manager)
            $table->foreignId('level2_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('level2_approved_at')->nullable();
            $table->string('level2_status', 20)->nullable();
            $table->string('level2_note', 500)->nullable();
            
            // Level 3 Approval (Finance)
            $table->foreignId('level3_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('level3_approved_at')->nullable();
            $table->string('level3_status', 20)->nullable();
            $table->string('level3_note', 500)->nullable();
            
            // Level 4 Approval (Director)
            $table->foreignId('level4_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('level4_approved_at')->nullable();
            $table->string('level4_status', 20)->nullable();
            $table->string('level4_note', 500)->nullable();
            
            // Final approval info
            $table->foreignId('final_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('final_approved_at')->nullable();
            
            // Sync status to RCM
            $table->boolean('synced_to_rcm')->default(false);
            $table->timestamp('synced_at')->nullable();
            $table->string('sync_error', 500)->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('status');
            $table->index('retailer_code');
            $table->index('so_date');
            $table->index(['status', 'current_level']);
            $table->index('requested_by');
            $table->index('is_urgent');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('so_approvals');
    }
};
