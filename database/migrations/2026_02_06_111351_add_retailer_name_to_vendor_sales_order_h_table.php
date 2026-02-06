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
            $table->string('retailer_name')->nullable()->after('retailer_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            $table->dropColumn('retailer_name');
        });
    }
};
