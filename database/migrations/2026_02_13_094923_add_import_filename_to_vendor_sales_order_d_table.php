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
            $table->string('import_filename', 255)->nullable()->after('vendor_last_updated_at')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_sales_order_d', function (Blueprint $table) {
            $table->dropColumn('import_filename');
        });
    }
};
