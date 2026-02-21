<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CONSOLIDATED MIGRATION: so_heads table
 * 
 * Merged from:
 * - 2025_12_30_143000_create_so_heads_table.php (base)
 * - 2025_12_30_145300_make_invoice_discount_nullable_in_so_heads.php
 * - 2025_12_30_154500_add_is_business_name_valid_to_so_heads.php
 * - 2025_12_31_111900_add_available_stock_to_so_heads.php
 * - 2025_12_31_150600_add_area_columns_to_so_heads.php
 * - 2026_01_06_104200_add_dual_stock_columns_to_so_heads.php
 * - 2026_01_06_143900_add_preferred_unit_bisnis_to_so_heads.php
 * - 2026_01_21_173000_add_is_special_retailer_to_so_heads.php
 * - 2026_01_23_160848_add_unit_bisnis_stock_columns_to_so_heads_table.php
 * - 2026_01_27_100000_add_approval_status_to_so_heads_table.php
 * - 2026_02_03_001138_add_payment_method_to_so_heads_table.php
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('so_heads', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('import_batch', 50)->nullable()->index();

            // Core fields
            $table->date('so_date')->nullable()->index();
            $table->string('so_number', 100)->index();

            // Retailer info
            $table->string('retailer_code', 100)->nullable()->index();
            $table->string('business_name', 255)->nullable();

            // Categories
            $table->string('cat1', 20)->nullable();
            $table->string('cat2', 20)->nullable();
            $table->string('route', 100)->nullable();
            $table->string('name', 255)->nullable();

            // Sales Rep
            $table->string('sr_code', 100)->nullable()->index();
            $table->string('sr_name', 255)->nullable();

            // Product info
            $table->string('product_business_group', 100)->nullable();
            $table->string('principal_stock_keeping_unit', 100)->nullable()->index();
            $table->text('description')->nullable();

            // Quantities & Amounts
            $table->integer('order_quantity')->default(0);
            $table->decimal('order_amt', 18, 3)->default(0);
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

            // Category & Status
            $table->string('category', 50)->nullable();
            $table->decimal('invoice_discount', 18, 3)->nullable()->default(0); // Made nullable
            $table->string('so_status', 50)->nullable();

            // Upload tracking
            $table->string('upload_status', 20)->default('pending')->index();
            
            // Approval tracking (from add_approval_status)
            $table->string('approval_status', 30)->default('pending')->index();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            
            $table->timestamp('uploaded_at')->nullable();
            $table->text('upload_message')->nullable();

            // Validation flags
            $table->boolean('is_retailer_valid')->nullable();
            $table->boolean('is_business_name_valid')->nullable(); // Added
            $table->boolean('is_sku_valid')->nullable();
            $table->boolean('is_special_retailer')->nullable()->comment('Cached from tgu_ms_retailer.is_special_retailer');
            
            // Stock fields
            $table->integer('available_stock')->nullable();
            
            // Stock per unit bisnis (from add_unit_bisnis_stock_columns)
            $table->integer('stock_heinz')->nullable();
            $table->integer('stock_heinz_project')->nullable();
            $table->integer('stock_multi')->nullable();
            $table->integer('stock_trading')->nullable();
            $table->integer('stock_dai')->nullable();
            $table->integer('stock_japfa')->nullable();
            $table->integer('stock_unilever')->nullable();
            $table->integer('stock_gain_yum')->nullable();
            $table->integer('stock_bukamart')->nullable();
            $table->integer('stock_mitra_bukalapak')->nullable();
            $table->json('stock_by_unit_bisnis')->nullable();
            
            // Preferred unit bisnis (from add_preferred_unit_bisnis)
            $table->string('preferred_unit_bisnis', 50)->nullable();
            
            // Payment method (from add_payment_method)
            $table->string('payment_method', 20)->nullable()->comment('Cash atau Credit');
            
            // Area columns (from add_area_columns)
            $table->string('rec_areacode', 50)->nullable()->index();
            $table->string('rec_comcode', 50)->nullable();

            // Unique constraint
            $table->unique(['so_number', 'user_id', 'principal_stock_keeping_unit'], 'so_heads_unique');
            
            // Foreign key for approved_by
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();

            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('so_heads');
    }
};
