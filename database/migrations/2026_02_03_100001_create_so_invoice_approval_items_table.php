<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CONSOLIDATED MIGRATION: so_invoice_d table (Detail)
 * 
 * Merged from:
 * - 2026_02_03_100001_create_so_invoice_approval_items_table.php (base)
 * - 2026_02_05_120000_add_so_head_columns_to_so_invoice_tables.php (detail part)
 * - 2026_02_05_130000_add_principal_sku_to_so_invoice_d.php
 * - 2026_02_05_140000_add_category_to_so_invoice_d.php
 * 
 * Pattern h/d seperti RCM:
 * - 1 record per SKU per SO
 * - Relasi ke so_invoice_h (header)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('so_invoice_d', function (Blueprint $table) {
            $table->bigIncrements('id');
            
            // Reference ke Header
            $table->unsignedBigInteger('so_invoice_h_id')->index();
            $table->foreign('so_invoice_h_id', 'fk_so_invoice_d_h')
                ->references('id')
                ->on('so_invoice_h')
                ->onDelete('cascade');
            
            $table->string('so_number', 100)->index();
            
            // Order Code
            $table->string('order_code_h', 100)->index()->comment('Reference to header order code');
            $table->string('order_code_d', 100)->index()->comment('Detail line code (order_code_h-LINE)');
            $table->integer('line_number')->default(1)->comment('Urutan line item');
            
            // Product Info
            $table->string('sku', 100)->index()->comment('SKU code');
            $table->string('principal_stock_keeping_unit', 100)->nullable()->comment('SKU code original dari CSV'); // Added from add_principal_sku
            $table->string('product_business_group', 100)->nullable()->comment('Product group dari CSV');
            $table->text('description')->nullable();
            
            // Quantities from SO Head (from add_so_head_columns)
            $table->integer('order_quantity')->nullable();
            $table->decimal('order_amt', 18, 3)->nullable();
            $table->integer('confirmed_quantity')->nullable();
            $table->decimal('confirmed_amt', 18, 3)->nullable();
            $table->integer('picked_quantity')->nullable();
            $table->decimal('picked_amt', 18, 3)->nullable();
            $table->integer('packed_quantity')->nullable();
            $table->decimal('packed_amt', 18, 3)->nullable();
            $table->integer('delivered_quantity')->nullable();
            $table->decimal('invoice_amt', 18, 3)->nullable();
            $table->decimal('sales_before_tax_amt', 18, 3)->nullable();
            $table->decimal('tax_amt', 18, 3)->nullable();
            $table->decimal('invoice_discount', 18, 3)->nullable();
            
            // Category per SKU (from add_category)
            $table->string('category', 50)->nullable()->comment('Category per SKU dari CSV (B10, B50, D10, etc)');
            
            // Quantity & Pricing (original columns)
            $table->integer('quantity')->default(0);
            $table->decimal('unit_price', 18, 3)->default(0);
            $table->decimal('line_subtotal', 18, 3)->default(0)->comment('qty × price');
            $table->decimal('discount', 18, 3)->default(0);
            $table->decimal('line_total', 18, 3)->default(0)->comment('subtotal - discount');
            
            // Unit Bisnis & Stock
            $table->string('unit_bisnis', 50)->nullable()->comment('Heinz, Multi, Trading');
            $table->integer('available_stock')->nullable();
            
            $table->timestamps();
            
            // Unique: 1 SKU per SO
            $table->unique(['so_invoice_h_id', 'sku'], 'unique_sku_per_so');
            $table->index(['sku', 'unit_bisnis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('so_invoice_d');
    }
};
