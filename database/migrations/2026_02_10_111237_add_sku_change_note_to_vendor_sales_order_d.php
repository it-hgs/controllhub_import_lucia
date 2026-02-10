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
        Schema::table('vendor_sales_order_d', function (Blueprint $table) {
            $table->string('original_sku', 50)->nullable()->after('stock_keeping_unit');
            $table->text('sku_change_note')->nullable()->after('original_sku');
            $table->timestamp('sku_changed_at')->nullable()->after('sku_change_note');
            $table->unsignedBigInteger('sku_changed_by')->nullable()->after('sku_changed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_sales_order_d', function (Blueprint $table) {
            $table->dropColumn(['original_sku', 'sku_change_note', 'sku_changed_at', 'sku_changed_by']);
        });
    }
};
