<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CONSOLIDATED MIGRATION: vendor_sales_order_h & vendor_sales_order_d tables
 * 
 * Merged from:
 * - 2026_02_05_160000_create_vendor_sales_orders_tables.php (base)
 * - 2026_02_05_172049_add_payment_method_to_vendor_sales_order_h_table.php
 * - 2026_02_05_195000_add_rec_areacode_to_vendor_sales_order_h_table.php
 * - 2026_02_05_200000_add_gantungan_stock_validation_to_vendor_sales_order_h_table.php
 * - 2026_02_06_111351_add_retailer_name_to_vendor_sales_order_h_table.php
 * - 2026_02_08_213208_add_duplicate_sku_validation_to_vendor_sales_order.php
 * - 2026_02_09_110000_add_preferred_unit_bisnis_to_vendor_sales_order_h.php
 * - 2026_02_10_111237_add_sku_change_note_to_vendor_sales_order_d.php
 * - 2026_02_10_120000_add_deprecated_sku_columns_to_vendor_sales_orders.php
 * - 2026_02_13_091221_add_import_filename_to_vendor_sales_order_h_table.php
 * - 2026_02_13_094923_add_import_filename_to_vendor_sales_order_d_table.php
 * 
 * Flow:
 * 1. Import CSV dari vendor (Header + Detail)
 * 2. Validasi: cek toko, stock, SKU, dll
 * 3. Generate Invoice (jika validasi OK)
 * 4. Approval process
 * 5. Sync ke SQL Server
 */
return new class extends Migration
{
    public function up(): void
    {
        // =====================================================
        // HEADER TABLE - dari CSV dome477_salesorders_*_h.csv
        // =====================================================
        Schema::create('vendor_sales_order_h', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            // Data dari CSV Header
            $table->string('site_code', 50);
            $table->string('sales_order_number', 100)->index();
            $table->string('type', 10)->nullable();
            $table->string('auxiliary_number', 100)->nullable();
            $table->string('company_code', 50)->nullable();
            $table->string('customer_purchase_order_number', 100)->nullable();
            $table->string('van_eod_number', 50)->nullable();
            $table->string('cashbill_number', 50)->nullable();
            $table->string('retailer_code', 50)->index();
            $table->string('retailer_name')->nullable(); // Added from add_retailer_name
            $table->string('sales_representative_code', 50)->nullable();
            $table->date('order_date')->nullable();
            $table->integer('terms')->default(0);
            $table->string('payment_method', 1)->nullable()->comment('0=Cash, 1=Credit'); // Added from add_payment_method
            $table->text('remarks')->nullable();
            $table->string('billing_retailer_code', 50)->nullable();
            $table->decimal('invoice_discount', 15, 2)->default(0);
            $table->integer('line_count')->default(0);
            $table->decimal('net_value', 18, 2)->default(0);
            $table->string('vendor_status', 50)->nullable();
            $table->timestamp('vendor_last_updated_at')->nullable();
            
            // Area code (from add_rec_areacode)
            $table->string('rec_areacode', 20)->nullable()->index()->comment('cab_code dari ms_cabang');
            $table->string('rec_comcode', 100)->nullable()->comment('cab_desc dari ms_cabang');
            
            // Preferred unit bisnis (from add_preferred_unit_bisnis)
            $table->string('preferred_unit_bisnis', 50)->nullable()->default('Heinz')->comment('Unit bisnis filter');
            
            // Validation Status
            $table->boolean('is_retailer_valid')->nullable();
            $table->boolean('is_terms_valid')->nullable();
            $table->boolean('is_sku_valid')->nullable();
            $table->boolean('is_stock_valid')->nullable();
            $table->boolean('is_duplicate')->default(false);
            
            // Gantungan and stock validation (from add_gantungan_stock_validation)
            $table->boolean('has_gantungan')->nullable()->comment('True jika punya gantungan/AR');
            $table->decimal('gantungan_amount', 18, 2)->nullable()->comment('Total nilai gantungan');
            $table->integer('available_stock')->nullable()->comment('Stock tersedia SKU utama');
            $table->integer('total_qty_ordered')->nullable()->comment('Total qty ordered');
            $table->boolean('is_stock_sufficient')->nullable()->index()->comment('Stock >= qty ordered');
            
            // Duplicate SKU validation (from add_duplicate_sku_validation)
            $table->boolean('has_duplicate_sku_by_name')->default(false);
            $table->integer('duplicate_sku_count')->default(0);
            $table->json('duplicate_sku_details')->nullable();
            
            // Deprecated SKU tracking (from add_deprecated_sku_columns)
            $table->boolean('has_deprecated_sku')->default(false);
            $table->integer('deprecated_sku_count')->default(0);
            $table->json('deprecated_sku_details')->nullable();
            
            // Business name validation (from add_gantungan_stock_validation)
            $table->boolean('is_business_name_valid')->nullable()->comment('Business name match RCM');
            $table->string('rcm_business_name', 255)->nullable()->comment('Business name dari RCM');
            
            // SKU validation count (from add_gantungan_stock_validation)
            $table->integer('valid_sku_count')->nullable();
            $table->integer('invalid_sku_count')->nullable();
            
            $table->text('validation_message')->nullable();
            $table->timestamp('validated_at')->nullable();
            
            // Invoice Generation
            $table->enum('invoice_status', ['PENDING', 'GENERATED', 'FAILED'])->default('PENDING');
            $table->string('invoice_number', 100)->nullable()->index();
            $table->date('invoice_date')->nullable();
            $table->timestamp('invoice_generated_at')->nullable();
            
            // Approval Process
            $table->enum('approval_status', ['PENDING', 'APPROVED', 'REJECTED'])->default('PENDING');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            
            // Sync to SQL Server
            $table->enum('sync_status', ['PENDING', 'SYNCED', 'FAILED'])->default('PENDING');
            $table->timestamp('synced_at')->nullable();
            $table->text('sync_message')->nullable();
            $table->integer('sync_attempts')->default(0);
            
            // Upload batch tracking
            $table->string('upload_batch', 50)->nullable()->index();
            $table->string('import_filename', 255)->nullable()->index(); // Added from add_import_filename
            $table->timestamp('uploaded_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Unique constraint
            $table->unique(['user_id', 'sales_order_number'], 'vendor_so_h_user_so_unique');
        });

        // =====================================================
        // DETAIL TABLE - dari CSV dome477_salesorder_items_*_d.csv
        // =====================================================
        Schema::create('vendor_sales_order_d', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_sales_order_h_id')
                  ->constrained('vendor_sales_order_h')
                  ->onDelete('cascade');
            
            // Data dari CSV Detail
            $table->string('site_code', 50);
            $table->string('sales_order_number', 100)->index();
            $table->string('type', 10)->nullable();
            $table->integer('line_number')->default(0);
            $table->string('stock_keeping_unit', 50)->index();
            
            // SKU change tracking (from add_sku_change_note)
            $table->string('original_sku', 50)->nullable();
            $table->text('sku_change_note')->nullable();
            $table->timestamp('sku_changed_at')->nullable();
            $table->unsignedBigInteger('sku_changed_by')->nullable();
            
            $table->decimal('unit_quantity', 15, 3)->default(0);
            $table->string('unit', 20)->nullable();
            $table->decimal('eaches_quantity', 15, 3)->default(0);
            $table->decimal('unit_price', 18, 3)->default(0);
            $table->decimal('gross_value', 18, 3)->default(0);
            $table->decimal('discount_percentage', 8, 2)->default(0);
            $table->decimal('line_net_value', 18, 3)->default(0);
            $table->timestamp('vendor_last_updated_at')->nullable();
            
            // Import filename (from add_import_filename_to_vendor_sales_order_d)
            $table->string('import_filename', 255)->nullable()->index();
            
            // Validation per line
            $table->boolean('is_sku_valid')->nullable();
            $table->boolean('is_stock_available')->nullable();
            
            // Duplicate SKU validation (from add_duplicate_sku_validation)
            $table->boolean('is_duplicate_sku_by_name')->default(false);
            $table->string('suggested_correct_sku', 50)->nullable();
            
            // Deprecated SKU (from add_deprecated_sku_columns)
            $table->boolean('is_deprecated_sku')->default(false);
            $table->string('replacement_sku', 50)->nullable();
            $table->text('deprecated_sku_message')->nullable();
            
            $table->string('product_name_from_master', 255)->nullable();
            $table->decimal('available_stock', 15, 3)->nullable();
            $table->text('validation_message')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Index
            $table->index(['vendor_sales_order_h_id', 'line_number'], 'vendor_so_d_header_line');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_sales_order_d');
        Schema::dropIfExists('vendor_sales_order_h');
    }
};
