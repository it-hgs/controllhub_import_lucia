<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom untuk sinkronisasi antara:
 * - so_invoice_h (yang dikirim ke vendor)
 * - sales_invoice_heads (yang diterima dari vendor)
 * 
 * Link via: sales_order_number di sales_invoice_heads = so_number di so_invoice_h
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tambah kolom sync status di sales_invoice_heads
        Schema::table('sales_invoice_heads', function (Blueprint $table) {
            // Link ke so_invoice_h
            if (!Schema::hasColumn('sales_invoice_heads', 'so_invoice_h_id')) {
                $table->unsignedBigInteger('so_invoice_h_id')->nullable()->after('id')
                    ->comment('Link ke so_invoice_h yang dikirim');
            }
            
            // Status sinkronisasi
            if (!Schema::hasColumn('sales_invoice_heads', 'sync_validation_status')) {
                $table->string('sync_validation_status', 30)->nullable()->after('upload_status')
                    ->comment('NOT_VALIDATED, MATCHED, MISMATCH');
            }
            
            if (!Schema::hasColumn('sales_invoice_heads', 'sync_validation_message')) {
                $table->text('sync_validation_message')->nullable()->after('sync_validation_status')
                    ->comment('Detail hasil validasi');
            }
            
            if (!Schema::hasColumn('sales_invoice_heads', 'validated_at')) {
                $table->timestamp('validated_at')->nullable()->after('sync_validation_message');
            }
        });
        
        // Tambah kolom sync status di so_invoice_h
        Schema::table('so_invoice_h', function (Blueprint $table) {
            // Link balik ke sales_invoice_heads
            if (!Schema::hasColumn('so_invoice_h', 'sales_invoice_head_id')) {
                $table->unsignedBigInteger('sales_invoice_head_id')->nullable()->after('sync_status')
                    ->comment('Link ke sales_invoice_heads yang diterima dari vendor');
            }
            
            if (!Schema::hasColumn('so_invoice_h', 'vendor_invoice_number')) {
                $table->string('vendor_invoice_number', 100)->nullable()->after('sales_invoice_head_id')
                    ->comment('Invoice number dari vendor');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales_invoice_heads', function (Blueprint $table) {
            $table->dropColumn(['so_invoice_h_id', 'sync_validation_status', 'sync_validation_message', 'validated_at']);
        });
        
        Schema::table('so_invoice_h', function (Blueprint $table) {
            $table->dropColumn(['sales_invoice_head_id', 'vendor_invoice_number']);
        });
    }
};
