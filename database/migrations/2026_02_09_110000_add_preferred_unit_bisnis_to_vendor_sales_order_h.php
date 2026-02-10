<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom preferred_unit_bisnis untuk filter SKU dan stock
 * berdasarkan unit bisnis di tabel tgu_ms_product_Business
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            $table->string('preferred_unit_bisnis', 50)
                ->nullable()
                ->default('Heinz')
                ->after('rec_comcode')
                ->comment('Unit bisnis: Heinz, Kraft, etc - untuk filter SKU dan stock');
        });
    }

    public function down(): void
    {
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            $table->dropColumn('preferred_unit_bisnis');
        });
    }
};
