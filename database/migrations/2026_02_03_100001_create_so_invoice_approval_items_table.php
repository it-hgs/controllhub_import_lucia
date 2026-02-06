<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk tabel so_invoice_d (Detail)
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
            
            // Order Code (seperti order_code_h + line)
            $table->string('order_code_h', 100)->index()->comment('Reference to header order code');
            $table->string('order_code_d', 100)->index()->comment('Detail line code (order_code_h-LINE)');
            $table->integer('line_number')->default(1)->comment('Urutan line item');
            
            // Product Info
            $table->string('sku', 100)->index()->comment('SKU code');
            $table->string('product_business_group', 100)->nullable()->comment('Product group dari CSV');
            $table->text('description')->nullable();
            
            // Quantity & Pricing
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
