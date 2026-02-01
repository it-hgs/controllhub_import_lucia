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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            
            // Identifiers (from RCM)
            $table->string('sku_code', 50)->unique();
            $table->string('sku_description', 255)->nullable();
            
            // Pricing
            $table->decimal('price_pcs', 15, 2)->default(0);
            $table->decimal('price_ctn', 15, 2)->default(0);
            
            // Unit Info
            $table->integer('pcs_per_ctn')->default(1);
            
            // Category/Brand (optional, for filtering)
            $table->string('brand', 100)->nullable();
            $table->string('category', 100)->nullable();
            
            // Status
            $table->boolean('is_active')->default(true);
            
            // Sync tracking
            $table->timestamp('last_sync_at')->nullable();
            $table->string('rcm_rec_status', 10)->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Indexes
            $table->index('is_active');
            $table->index('last_sync_at');
            $table->index('brand');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
