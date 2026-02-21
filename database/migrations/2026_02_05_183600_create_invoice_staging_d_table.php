<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CONSOLIDATED MIGRATION: invoice_staging_d table
 * 
 * Merged from:
 * - 2026_02_05_183600_create_invoice_staging_d_table.php (base)
 * - 2026_02_06_160000_add_original_values_to_staging_tables.php (detail part)
 * - 2026_02_06_181310_change_discount_percentage_to_string.php
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_staging_d', function (Blueprint $table) {
            $table->id();
            
            // Foreign Key ke Header
            $table->foreignId('invoice_staging_h_id')
                ->constrained('invoice_staging_h')
                ->cascadeOnDelete()
                ->comment('FK ke invoice_staging_h');
            
            // Source Reference
            $table->string('vendor_so_code', 50)->index()->comment('FK ke vendor_sales_order_h.code');
            $table->foreignId('vendor_so_detail_id')->nullable()
                ->comment('FK ke vendor_sales_order_d.id');
            
            // Line Information
            $table->integer('invimp_no')->comment('Line number sequence untuk RCM');
            $table->integer('line_number')->nullable()->comment('Line number dari CSV');
            
            // Product Information
            $table->string('distributor_stock_keeping_unit', 50)->nullable()->index()->comment('SKU/DSKU');
            $table->string('principal_stock_keeping_unit', 50)->nullable()->comment('PSKU');
            $table->string('product_name', 200)->nullable()->comment('Nama produk');
            $table->string('unit', 50)->nullable()->comment('Unit type (CTN, PCS)');
            
            // Quantity
            $table->integer('unit_quantity')->default(0)->comment('Quantity in units');
            $table->integer('original_unit_quantity')->nullable(); // from add_original_values
            $table->string('eaches_quantity', 200)->nullable()->comment('Quantity in eaches');
            
            // Pricing
            $table->decimal('unit_price', 18, 3)->default(0)->comment('Price per unit');
            $table->decimal('gross_value', 18, 3)->default(0)->comment('Gross value (before discount)');
            $table->decimal('original_gross_value', 18, 2)->nullable(); // from add_original_values
            $table->string('discount_percentage', 50)->nullable()->comment('Discount percentage (string for format like 0+23.68+0.75)'); // Changed to string
            $table->decimal('discount_value', 18, 3)->default(0)->comment('Discount value');
            $table->decimal('ppn_value', 18, 3)->default(0)->comment('PPN 11%');
            $table->decimal('subtotal_after_discount', 18, 3)->default(0)->comment('Subtotal after discount');
            $table->decimal('net_value', 18, 3)->default(0)->comment('Net value (with PPN)');
            $table->decimal('original_net_value', 18, 2)->nullable(); // from add_original_values
            
            // Sync status (from add_original_values)
            $table->string('sync_status', 20)->default('original')->comment('original, modified, added, cancelled');
            
            // COGS Information
            $table->decimal('harga_beli', 18, 3)->nullable()->comment('Purchase price');
            $table->decimal('cogs', 18, 3)->nullable()->comment('Cost of Goods Sold');
            $table->decimal('margin', 18, 3)->nullable()->comment('Margin');
            
            // RCM Metadata
            $table->string('rec_comcode', 50)->nullable()->comment('Company code');
            $table->string('rec_areacode', 50)->nullable()->comment('Area code');
            
            // Audit
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('invoice_staging_h_id');
            $table->index('vendor_so_detail_id');
            $table->index('invimp_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_staging_d');
    }
};
