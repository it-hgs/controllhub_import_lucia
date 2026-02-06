<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk menyimpan ringkasan item asli (SKU list) sebelum sync
 * Untuk memudahkan analisa tanpa harus query detail
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_staging_h', function (Blueprint $table) {
            // JSON field to store original items summary
            // Format: [{"sku": "SKU001", "qty": 10, "net": 100000}, ...]
            $table->json('original_items_summary')->nullable()->after('original_item_count');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_staging_h', function (Blueprint $table) {
            $table->dropColumn('original_items_summary');
        });
    }
};
