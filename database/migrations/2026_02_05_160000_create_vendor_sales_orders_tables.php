<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel untuk jalur baru: Import CSV Vendor → Validasi → Invoice → Approval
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
            $table->string('type', 10)->nullable(); // 1, SD, etc
            $table->string('auxiliary_number', 100)->nullable(); // 477CRC-03ORD-17144
            $table->string('company_code', 50)->nullable(); // TGU-CRC
            $table->string('customer_purchase_order_number', 100)->nullable();
            $table->string('van_eod_number', 50)->nullable();
            $table->string('cashbill_number', 50)->nullable();
            $table->string('retailer_code', 50)->index();
            $table->string('sales_representative_code', 50)->nullable();
            $table->date('order_date')->nullable();
            $table->integer('terms')->default(0);
            $table->text('remarks')->nullable();
            $table->string('billing_retailer_code', 50)->nullable();
            $table->decimal('invoice_discount', 15, 2)->default(0);
            $table->integer('line_count')->default(0);
            $table->decimal('net_value', 18, 2)->default(0);
            $table->string('vendor_status', 50)->nullable(); // Draft, Credit checked, etc
            $table->timestamp('vendor_last_updated_at')->nullable();
            
            // Validation Status (seperti SoHeadTable)
            $table->boolean('is_retailer_valid')->nullable();
            $table->boolean('is_terms_valid')->nullable();
            $table->boolean('is_sku_valid')->nullable();
            $table->boolean('is_stock_valid')->nullable();
            $table->boolean('is_duplicate')->default(false);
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
            $table->timestamp('uploaded_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Unique constraint: user + sales_order_number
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
            $table->string('type', 10)->nullable(); // SD
            $table->integer('line_number')->default(0);
            $table->string('stock_keeping_unit', 50)->index(); // SKU
            $table->decimal('unit_quantity', 15, 3)->default(0);
            $table->string('unit', 20)->nullable(); // PC, CTN
            $table->decimal('eaches_quantity', 15, 3)->default(0);
            $table->decimal('unit_price', 18, 3)->default(0);
            $table->decimal('gross_value', 18, 3)->default(0);
            $table->decimal('discount_percentage', 8, 2)->default(0);
            $table->decimal('line_net_value', 18, 3)->default(0);
            $table->timestamp('vendor_last_updated_at')->nullable();
            
            // Validation per line
            $table->boolean('is_sku_valid')->nullable();
            $table->boolean('is_stock_available')->nullable();
            $table->decimal('available_stock', 15, 3)->nullable();
            $table->text('validation_message')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Index for lookup
            $table->index(['vendor_sales_order_h_id', 'line_number'], 'vendor_so_d_header_line');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_sales_order_d');
        Schema::dropIfExists('vendor_sales_order_h');
    }
};
