<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CONSOLIDATED MIGRATION: invoice_staging_h table
 * 
 * Merged from:
 * - 2026_02_05_183511_create_invoice_staging_h_table.php (base)
 * - 2026_02_05_190543_add_vendor_so_id_to_invoice_staging_h_table.php
 * - 2026_02_06_141251_add_approval_fields_to_invoice_staging_h_table.php
 * - 2026_02_06_160000_add_original_values_to_staging_tables.php
 * - 2026_02_06_165000_add_original_items_summary_to_staging.php
 * - 2026_02_06_180108_add_missing_original_columns_to_staging.php
 * - 2026_02_06_185012_add_approved_status_to_invoice_staging.php
 * - 2026_02_07_005110_add_vendor_fields_to_invoice_staging_h.php
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_staging_h', function (Blueprint $table) {
            $table->id();
            
            // Vendor SO Reference (from add_vendor_so_id)
            $table->unsignedBigInteger('vendor_so_id')->nullable()->index()->comment('FK to vendor_sales_order_h.id');
            
            // Source Reference
            $table->string('vendor_so_code', 50)->unique()->comment('FK ke vendor_sales_order_h.code');
            $table->string('vendor_so_number', 100)->nullable()->comment('Nomor SO Vendor dari CSV');
            
            // Invoice Information
            $table->string('invimp_code', 50)->nullable()->comment('Code untuk tgu_tr_invoice_h_import');
            $table->string('invoice_number', 200)->nullable()->index()->comment('Generated invoice number');
            $table->string('sales_order_number', 200)->nullable()->comment('SO number reference');
            
            // Vendor fields for CSV export (from add_vendor_fields)
            $table->string('type')->nullable();
            $table->string('auxiliary_number')->nullable();
            $table->string('company_code')->nullable();
            $table->string('customer_purchase_order_number')->nullable();
            $table->string('van_eod_number')->nullable();
            $table->string('cashbill_number')->nullable();
            
            // Retailer Information
            $table->string('retailer_code', 200)->nullable()->index()->comment('Kode toko');
            $table->string('original_retailer_code', 50)->nullable(); // Added from add_missing_original_columns
            $table->string('sales_representative_code')->nullable(); // from add_vendor_fields
            $table->string('business_name', 200)->nullable()->comment('Nama toko');
            
            // Dates
            $table->datetime('header_order_date')->nullable()->comment('Tanggal order');
            $table->datetime('header_request_delivery_date')->nullable()->comment('Request delivery date');
            $table->integer('terms')->nullable(); // from add_vendor_fields
            $table->text('remarks')->nullable(); // from add_vendor_fields
            $table->string('billing_retailer_code')->nullable(); // from add_vendor_fields
            $table->decimal('invoice_discount', 15, 2)->default(0); // from add_vendor_fields
            $table->datetime('invoice_date')->nullable()->comment('Tanggal invoice');
            $table->datetime('delivered_date')->nullable()->comment('Tanggal delivered');
            
            // Financial Summary
            $table->decimal('gross_value', 18, 3)->default(0)->comment('Total gross value');
            $table->decimal('original_gross_value', 18, 2)->nullable(); // Added from add_original_values
            $table->decimal('discount_value', 18, 3)->default(0)->comment('Total discount');
            $table->decimal('ppn_value', 18, 3)->default(0)->comment('Total PPN 11%');
            $table->decimal('original_ppn_value', 18, 2)->nullable(); // Added from add_original_values
            $table->decimal('net_value', 18, 3)->default(0)->comment('Total net value');
            $table->decimal('original_net_value', 18, 2)->nullable(); // Added from add_missing_original_columns
            $table->integer('line_count')->default(0)->comment('Jumlah line items');
            $table->integer('original_item_count')->nullable(); // Added from add_original_values
            $table->json('original_items_summary')->nullable(); // Added from add_original_items_summary
            
            // RCM Metadata
            $table->string('rec_comcode', 50)->nullable()->comment('Company/Branch code');
            $table->string('rec_areacode', 50)->nullable()->comment('Area code');
            $table->string('site_code', 50)->nullable()->comment('Site/City code');
            
            // Payment Information
            $table->char('payment_method', 1)->nullable()->comment('0=Cash, 1=Credit');
            $table->string('order_type', 50)->nullable()->comment('Type of order');
            
            // Status Tracking - with 'approved' status (from add_approved_status)
            $table->enum('status', ['draft', 'ready', 'approved', 'sent', 'error'])->default('draft')
                ->comment('draft=baru, ready=siap, approved=approved, sent=terkirim, error=gagal');
            $table->string('vendor_status')->nullable(); // from add_vendor_fields
            $table->datetime('vendor_last_updated_at')->nullable(); // from add_vendor_fields
            
            // Sync tracking (from add_approval_fields)
            $table->boolean('synced_with_compare')->default(false);
            $table->timestamp('synced_at')->nullable();
            $table->json('sync_changes_log')->nullable(); // from add_original_values
            
            // Approval tracking (from add_approval_fields)
            $table->boolean('approved_for_sending')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->string('approved_by')->nullable();
            
            $table->text('error_message')->nullable()->comment('Error message jika status=error');
            $table->datetime('sent_at')->nullable()->comment('Waktu terkirim ke RCM');
            
            // Audit
            $table->string('created_by', 50)->nullable();
            $table->string('updated_by', 50)->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('vendor_so_code');
            $table->index('invimp_code');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_staging_h');
    }
};
