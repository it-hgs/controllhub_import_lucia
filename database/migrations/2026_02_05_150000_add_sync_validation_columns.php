<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MODIFIED: Only adds columns to sales_invoice_heads
 * (so_invoice_h columns moved to base migration 2026_02_03_100000)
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
    }

    public function down(): void
    {
        Schema::table('sales_invoice_heads', function (Blueprint $table) {
            $table->dropColumn(['so_invoice_h_id', 'sync_validation_status', 'sync_validation_message', 'validated_at']);
        });
    }
};
