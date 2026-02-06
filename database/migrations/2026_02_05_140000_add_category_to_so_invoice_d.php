<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom category ke so_invoice_d
 * Karena category bisa berbeda per SKU (B10, B50, D10, dll)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('so_invoice_d', function (Blueprint $table) {
            if (!Schema::hasColumn('so_invoice_d', 'category')) {
                $table->string('category', 50)->nullable()->after('tax_amt')
                    ->comment('Category per SKU dari CSV (B10, B50, D10, etc)');
            }
        });
    }

    public function down(): void
    {
        Schema::table('so_invoice_d', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
