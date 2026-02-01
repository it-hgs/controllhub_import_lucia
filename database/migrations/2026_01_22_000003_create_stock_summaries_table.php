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
        Schema::create('stock_summaries', function (Blueprint $table) {
            $table->id();
            
            // References
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            
            // Denormalized for quick access (avoid JOINs)
            $table->string('product_code', 50);
            $table->string('warehouse_code', 50);
            
            // Stock values
            $table->decimal('current_stock', 15, 2)->default(0)->comment('Dari RCM: SUM(Qty_in - Qty_out)');
            $table->decimal('reserved_stock', 15, 2)->default(0)->comment('Pending SO yang belum approved');
            // available_stock akan dihitung via accessor di Model
            
            // Alerts
            $table->decimal('min_stock_level', 15, 2)->default(0);
            
            // Expiry tracking
            $table->decimal('qty_expired', 15, 2)->default(0);
            $table->decimal('qty_expiring_soon', 15, 2)->default(0)->comment('Expiring in 3 months');
            
            // Sync info
            $table->timestamp('last_sync_at')->nullable();
            $table->string('sync_source', 50)->default('rcm');
            
            // Timestamps
            $table->timestamps();
            
            // Unique constraint
            $table->unique(['product_id', 'warehouse_id'], 'uk_product_warehouse');
            
            // Indexes for common queries
            $table->index('product_code');
            $table->index('warehouse_code');
            $table->index('current_stock');
            $table->index('last_sync_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_summaries');
    }
};
