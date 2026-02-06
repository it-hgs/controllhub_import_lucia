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
        Schema::table('invoice_staging_h', function (Blueprint $table) {
            // Add vendor_so_id column after id
            $table->unsignedBigInteger('vendor_so_id')->nullable()->after('id')->comment('FK to vendor_sales_order_h.id');
            $table->index('vendor_so_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_staging_h', function (Blueprint $table) {
            $table->dropIndex(['vendor_so_id']);
            $table->dropColumn('vendor_so_id');
        });
    }
};
