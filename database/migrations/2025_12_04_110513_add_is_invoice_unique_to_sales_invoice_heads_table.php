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
        Schema::table('sales_invoice_heads', function (Blueprint $table) {
            $table->boolean('is_invoice_unique')->nullable()->after('is_terms_valid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_invoice_heads', function (Blueprint $table) {
            $table->dropColumn('is_invoice_unique');
        });
    }
};
