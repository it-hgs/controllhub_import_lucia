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
        Schema::create('sales_targets', function (Blueprint $table) {
            $table->id();
            
            // Target Period & Type
            $table->string('target_period', 7); // YYYY-MM format
            $table->enum('target_type', ['company', 'branch', 'salesperson', 'product']);
            $table->unsignedBigInteger('target_entity_id')->nullable(); // NULL for company-wide
            $table->string('entity_name', 255)->nullable(); // Denormalized for performance
            
            // Target & Achievement
            $table->decimal('target_amount', 18, 2);
            $table->decimal('achieved_amount', 18, 2)->default(0);
            $table->decimal('achievement_percentage', 5, 2)->default(0);
            
            // Notes
            $table->text('notes')->nullable();
            
            // Audit
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->cascadeOnDelete();
            
            $table->timestamps();
            
            // Unique constraint: one target per period/type/entity
            $table->unique(['target_period', 'target_type', 'target_entity_id'], 'unique_target');
            
            // Indexes
            $table->index('target_period');
            $table->index('target_type');
            $table->index(['target_period', 'target_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_targets');
    }
};
