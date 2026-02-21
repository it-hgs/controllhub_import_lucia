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
        Schema::create('pjp_assignments', function (Blueprint $table) {
            $table->id();
            
            // Retailer Info (from CSV)
            $table->string('retailer_code', 50); // 2MPUT, 2PUT - matches code in tgu_ms_retailer
            $table->string('retailer_name')->nullable(); // 2MPUT-WR 2M PUTRI
            
            // Salesperson Info (from CSV)
            $table->string('sr_code', 100)->nullable(); // STR-10-TUBAGUS SANDI (STR-10)
            $table->string('sr_name')->nullable(); // Extracted name
            
            // PJP Code (from CSV)
            $table->string('pjp_code', 10); // W1, B11, B13, etc
            $table->foreignId('pjp_code_id')->nullable()->constrained('pjp_codes')->nullOnDelete();
            
            // Original Value from SQL Server (for comparison)
            $table->string('original_alternate_route', 50)->nullable(); // Value from tgu_ms_retailer.alternate_route
            $table->boolean('has_change')->default(false); // true if pjp_code != original_alternate_route
            
            // Sync Status
            $table->boolean('is_synced')->default(false);
            $table->timestamp('synced_at')->nullable();
            $table->foreignId('synced_by')->nullable()->constrained('users')->nullOnDelete();
            
            // Import Batch
            $table->string('import_batch_id', 50)->nullable();
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            
            $table->timestamps();
            
            // Indexes
            $table->unique('retailer_code'); // One assignment per retailer
            $table->index('pjp_code');
            $table->index('sr_code');
            $table->index('is_synced');
            $table->index('import_batch_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pjp_assignments');
    }
};
