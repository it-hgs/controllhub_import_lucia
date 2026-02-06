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
        Schema::table('invoice_compare_h', function (Blueprint $table) {
            $table->string('terms')->nullable()->after('sold_to');
            $table->string('sales_representative_code')->nullable()->after('retailer_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_compare_h', function (Blueprint $table) {
            $table->dropColumn(['terms', 'sales_representative_code']);
        });
    }
};
