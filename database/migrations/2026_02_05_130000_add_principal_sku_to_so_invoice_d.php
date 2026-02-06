<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Menambahkan kolom yang diperlukan agar so_invoice dapat menyimpan
 * SEMUA data dari CSV import tanpa perubahan.
 * 
 * Tujuan: Export harus IDENTIK dengan Import
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tambah principal_stock_keeping_unit ke so_invoice_d
        // (saat ini hanya ada 'sku', tapi CSV pakai 'principal_stock_keeping_unit')
        Schema::table('so_invoice_d', function (Blueprint $table) {
            if (!Schema::hasColumn('so_invoice_d', 'principal_stock_keeping_unit')) {
                $table->string('principal_stock_keeping_unit', 100)->nullable()->after('sku')
                    ->comment('SKU code original dari CSV');
            }
        });

        // Copy existing sku data ke principal_stock_keeping_unit
        DB::statement('UPDATE so_invoice_d SET principal_stock_keeping_unit = sku WHERE principal_stock_keeping_unit IS NULL');
    }

    public function down(): void
    {
        Schema::table('so_invoice_d', function (Blueprint $table) {
            $table->dropColumn('principal_stock_keeping_unit');
        });
    }
};
