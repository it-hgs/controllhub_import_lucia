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
        Schema::table('invoice_staging_d', function (Blueprint $table) {
            // Change discount_percentage to string to support format like "0+23.68+0.75"
            $table->string('discount_percentage', 50)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_staging_d', function (Blueprint $table) {
            $table->decimal('discount_percentage', 10, 2)->nullable()->change();
        });
    }
};
