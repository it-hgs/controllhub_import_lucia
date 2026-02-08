<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_ready_h', function (Blueprint $table) {
            $table->id();

            // Source Reference - Link ke Vendor Sales Order
            $table->unsignedBigInteger('vendor_so_id')->nullable()->index();
            $table->string('vendor_so_code', 50)->unique()->comment('FK ke vendor_sales_order_h.code');
            $table->string('vendor_so_number', 100)->nullable()->comment('Nomor SO Vendor dari CSV');

            // Invoice Information
            $table->string('invimp_code', 50)->nullable()->comment('Code untuk tgu_tr_invoice_h_import');
            $table->string('invoice_number', 200)->nullable()->comment('Generated invoice number');
            $table->string('sales_order_number', 200)->nullable()->comment('SO number reference');

            // Vendor fields untuk export CSV
            $table->string('type')->nullable();
            $table->string('auxiliary_number')->nullable();
            $table->string('company_code')->nullable();
            $table->string('customer_purchase_order_number')->nullable();
            $table->string('van_eod_number')->nullable();
            $table->string('cashbill_number')->nullable();

            // Retailer Information
            $table->string('retailer_code', 200)->nullable()->comment('Kode toko');
            $table->string('original_retailer_code', 200)->nullable();
            $table->string('sales_representative_code', 50)->nullable();
            $table->string('business_name', 200)->nullable()->comment('Nama toko');

            // Dates
            $table->datetime('header_order_date')->nullable()->comment('Tanggal order');
            $table->datetime('header_request_delivery_date')->nullable()->comment('Request delivery date');
            $table->integer('terms')->nullable();
            $table->text('remarks')->nullable();
            $table->string('billing_retailer_code', 50)->nullable();
            $table->decimal('invoice_discount', 15, 2)->default(0);
            $table->datetime('invoice_date')->nullable()->comment('Tanggal invoice');
            $table->datetime('delivered_date')->nullable()->comment('Tanggal delivered');

            // Financial Summary
            $table->decimal('gross_value', 18, 3)->default(0);
            $table->decimal('original_gross_value', 18, 2)->nullable();
            $table->decimal('discount_value', 18, 3)->default(0);
            $table->decimal('ppn_value', 18, 3)->default(0);
            $table->decimal('original_ppn_value', 18, 2)->nullable();
            $table->decimal('net_value', 18, 3)->default(0);
            $table->decimal('original_net_value', 18, 2)->nullable();
            $table->integer('line_count')->default(0);
            $table->integer('original_item_count')->nullable();
            $table->json('original_items_summary')->nullable();

            // RCM Metadata
            $table->string('rec_comcode', 50)->nullable();
            $table->string('rec_areacode', 50)->nullable();
            $table->string('site_code', 50)->nullable();

            // Payment & Order type
            $table->char('payment_method', 1)->nullable()->comment('0=Cash, 1=Credit');
            $table->string('order_type', 50)->nullable();

            // Status Tracking
            $table->enum('status', ['draft', 'ready', 'sent', 'error'])->default('draft');
            $table->string('vendor_status')->nullable();
            $table->datetime('vendor_last_updated_at')->nullable();
            $table->text('error_message')->nullable();
            $table->datetime('sent_at')->nullable();

            // Sync & approval
            $table->boolean('synced_with_compare')->default(false);
            $table->timestamp('synced_at')->nullable();
            $table->json('sync_changes_log')->nullable();
            $table->boolean('approved_for_sending')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->string('approved_by')->nullable();

            // Audit
            $table->string('created_by', 50)->nullable();
            $table->string('updated_by', 50)->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('vendor_so_code');
            $table->index('invimp_code');
            $table->index('invoice_number');
            $table->index('retailer_code');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_ready_h');
    }
};
