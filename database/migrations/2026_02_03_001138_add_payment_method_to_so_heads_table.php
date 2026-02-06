<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Menambah kolom payment_method untuk cache data dari master toko (tgu_ms_retailer.sales_attribute)
     * Nilai: 'Cash' atau 'Credit' berdasarkan sales_attribute retailer
     * Digunakan untuk mengisi order_payment_method saat sync ke RCM
     */
    public function up(): void
    {
        Schema::table('so_heads', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable()->after('preferred_unit_bisnis')
                ->comment('Payment method dari master toko: Cash atau Credit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('so_heads', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });
    }
};
