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
        Schema::create('invoice_staging_h', function (Blueprint $table) {
            $table->id();
            
            // Source Reference - Link ke Vendor Sales Order
            $table->string('vendor_so_code', 50)->unique()->comment('FK ke vendor_sales_order_h.code');
            $table->string('vendor_so_number', 100)->nullable()->comment('Nomor SO Vendor dari CSV');
            
            // Invoice Information - Yang akan di-generate
            $table->string('invimp_code', 50)->nullable()->comment('Code untuk tgu_tr_invoice_h_import');
            $table->string('invoice_number', 200)->nullable()->comment('Generated invoice number');
            $table->string('sales_order_number', 200)->nullable()->comment('SO number reference');
            
            // Retailer Information - Dari Vendor SO
            $table->string('retailer_code', 200)->nullable()->comment('Kode toko');
            $table->string('business_name', 200)->nullable()->comment('Nama toko');
            
            // Dates
            $table->datetime('header_order_date')->nullable()->comment('Tanggal order');
            $table->datetime('header_request_delivery_date')->nullable()->comment('Request delivery date');
            $table->datetime('invoice_date')->nullable()->comment('Tanggal invoice');
            $table->datetime('delivered_date')->nullable()->comment('Tanggal delivered');
            
            // Financial Summary
            $table->decimal('gross_value', 18, 3)->default(0)->comment('Total gross value');
            $table->decimal('discount_value', 18, 3)->default(0)->comment('Total discount');
            $table->decimal('ppn_value', 18, 3)->default(0)->comment('Total PPN 11%');
            $table->decimal('net_value', 18, 3)->default(0)->comment('Total net value');
            $table->integer('line_count')->default(0)->comment('Jumlah line items');
            
            // RCM Metadata - Akan diisi saat generate
            $table->string('rec_comcode', 50)->nullable()->comment('Company/Branch code');
            $table->string('rec_areacode', 50)->nullable()->comment('Area code');
            $table->string('site_code', 50)->nullable()->comment('Site/City code');
            
            // Payment Information - Dari Vendor SO
            $table->char('payment_method', 1)->nullable()->comment('0=Cash, 1=Credit');
            $table->string('order_type', 50)->nullable()->comment('Type of order');
            
            // Status Tracking
            $table->enum('status', ['draft', 'ready', 'sent', 'error'])->default('draft')
                ->comment('draft=baru dibuat, ready=siap kirim, sent=sudah terkirim, error=gagal kirim');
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
            $table->index('invoice_number');
            $table->index('retailer_code');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_staging_h');
    }
};
