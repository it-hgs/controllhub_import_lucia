<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Drop old so_approval tables that have been replaced by so_invoice_h/d system.
     */
    public function up(): void
    {
        // Drop in reverse order due to foreign key constraints
        Schema::dropIfExists('so_approval_histories');
        Schema::dropIfExists('so_approval_items');
        Schema::dropIfExists('so_approvals');
        Schema::dropIfExists('so_approval_configs');
    }

    /**
     * Reverse the migrations.
     * 
     * Note: This will recreate empty tables, not restore data.
     */
    public function down(): void
    {
        // Recreate tables if rollback is needed (empty structure only)
        
        Schema::create('so_approval_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Config name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('so_approvals', function (Blueprint $table) {
            $table->id();
            $table->string('so_code')->unique();
            $table->string('status')->default('PENDING');
            $table->timestamps();
        });

        Schema::create('so_approval_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('so_approval_id')->constrained('so_approvals')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('so_approval_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('so_approval_id')->constrained('so_approvals')->cascadeOnDelete();
            $table->timestamps();
        });
    }
};
