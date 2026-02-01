<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Table untuk menyimpan detail items SO yang perlu approval
     */
    public function up(): void
    {
        Schema::create('so_approval_items', function (Blueprint $table) {
            $table->id();
            
            // Link to approval header
            $table->foreignId('so_approval_id')->constrained('so_approvals')->cascadeOnDelete();
            
            // Product info
            $table->string('sku_code', 50);
            $table->string('sku_name', 200)->nullable();
            $table->string('principal_code', 20)->nullable();
            $table->string('principal_name', 100)->nullable();
            
            // Quantity
            $table->integer('qty_pcs')->default(0);
            $table->integer('qty_carton')->default(0);
            $table->string('uom', 20)->nullable();
            
            // Pricing
            $table->decimal('unit_price', 18, 2)->default(0);
            $table->decimal('discount_percent', 8, 2)->default(0);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('line_value', 18, 2)->default(0);
            
            // Additional info
            $table->string('promo_code', 50)->nullable();
            $table->text('note')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index('sku_code');
            $table->index('principal_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('so_approval_items');
    }
};
