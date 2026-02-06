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
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            // Kolom payment_method: 0 = Cash, 1 = Credit (sama seperti SoHead)
            $table->string('payment_method', 1)->nullable()->after('terms')->comment('0=Cash, 1=Credit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });
    }
};
