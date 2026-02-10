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
        // Add columns to vendor_sales_order_h (header)
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            $table->boolean('has_deprecated_sku')->default(false)->after('duplicate_sku_count');
            $table->integer('deprecated_sku_count')->default(0)->after('has_deprecated_sku');
            $table->json('deprecated_sku_details')->nullable()->after('deprecated_sku_count');
        });

        // Add columns to vendor_sales_order_d (detail)
        Schema::table('vendor_sales_order_d', function (Blueprint $table) {
            $table->boolean('is_deprecated_sku')->default(false)->after('suggested_correct_sku');
            $table->string('replacement_sku', 50)->nullable()->after('is_deprecated_sku');
            $table->text('deprecated_sku_message')->nullable()->after('replacement_sku');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            $table->dropColumn(['has_deprecated_sku', 'deprecated_sku_count', 'deprecated_sku_details']);
        });

        Schema::table('vendor_sales_order_d', function (Blueprint $table) {
            $table->dropColumn(['is_deprecated_sku', 'replacement_sku', 'deprecated_sku_message']);
        });
    }
};
