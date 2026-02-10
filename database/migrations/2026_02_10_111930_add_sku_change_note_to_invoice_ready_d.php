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
        Schema::table('invoice_ready_d', function (Blueprint $table) {
            $table->string('original_sku', 50)->nullable()->after('principal_stock_keeping_unit');
            $table->text('sku_change_note')->nullable()->after('original_sku');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_ready_d', function (Blueprint $table) {
            $table->dropColumn(['original_sku', 'sku_change_note']);
        });
    }
};
