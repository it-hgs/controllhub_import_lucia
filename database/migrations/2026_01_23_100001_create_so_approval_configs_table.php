<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Table untuk konfigurasi threshold dan level approval
     */
    public function up(): void
    {
        Schema::create('so_approval_configs', function (Blueprint $table) {
            $table->id();
            
            // Config identification
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            
            // Threshold type: CREDIT_PERCENT, FIXED_AMOUNT, CUSTOMER_STATUS
            $table->string('threshold_type', 30);
            
            // For CREDIT_PERCENT: percentage over credit limit (e.g., 25 means 25% over)
            $table->decimal('min_percent', 8, 2)->nullable();
            $table->decimal('max_percent', 8, 2)->nullable();
            
            // For FIXED_AMOUNT: minimum SO value that needs approval
            $table->decimal('min_amount', 18, 2)->nullable();
            $table->decimal('max_amount', 18, 2)->nullable();
            
            // Approval level required (1-4)
            $table->tinyInteger('approval_level')->default(1);
            
            // Approver role/group (nullable - can be set per level)
            $table->string('approver_role', 50)->nullable();
            
            // Priority for rule matching (lower = higher priority)
            $table->integer('priority')->default(100);
            
            // Active status
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index(['threshold_type', 'is_active']);
            $table->index('priority');
        });

        // Insert default configurations
        DB::table('so_approval_configs')->insert([
            [
                'code' => 'CREDIT_L1',
                'name' => 'Over Credit 1-25%',
                'description' => 'SO yang melebihi credit limit 1-25% memerlukan approval Supervisor',
                'threshold_type' => 'CREDIT_PERCENT',
                'min_percent' => 1,
                'max_percent' => 25,
                'min_amount' => null,
                'max_amount' => null,
                'approval_level' => 1,
                'approver_role' => 'supervisor',
                'priority' => 10,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'CREDIT_L2',
                'name' => 'Over Credit 26-50%',
                'description' => 'SO yang melebihi credit limit 26-50% memerlukan approval Area Manager',
                'threshold_type' => 'CREDIT_PERCENT',
                'min_percent' => 26,
                'max_percent' => 50,
                'min_amount' => null,
                'max_amount' => null,
                'approval_level' => 2,
                'approver_role' => 'area_manager',
                'priority' => 20,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'CREDIT_L3',
                'name' => 'Over Credit 51-100%',
                'description' => 'SO yang melebihi credit limit 51-100% memerlukan approval Finance',
                'threshold_type' => 'CREDIT_PERCENT',
                'min_percent' => 51,
                'max_percent' => 100,
                'min_amount' => null,
                'max_amount' => null,
                'approval_level' => 3,
                'approver_role' => 'finance',
                'priority' => 30,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'CREDIT_L4',
                'name' => 'Over Credit >100%',
                'description' => 'SO yang melebihi credit limit >100% memerlukan approval Director',
                'threshold_type' => 'CREDIT_PERCENT',
                'min_percent' => 101,
                'max_percent' => 9999,
                'min_amount' => null,
                'max_amount' => null,
                'approval_level' => 4,
                'approver_role' => 'director',
                'priority' => 40,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'AMOUNT_HIGH',
                'name' => 'SO Value > 100 Juta',
                'description' => 'SO dengan nilai > 100 juta memerlukan approval Director',
                'threshold_type' => 'FIXED_AMOUNT',
                'min_percent' => null,
                'max_percent' => null,
                'min_amount' => 100000000,
                'max_amount' => null,
                'approval_level' => 4,
                'approver_role' => 'director',
                'priority' => 5,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('so_approval_configs');
    }
};
