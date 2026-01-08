<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('so_heads', function (Blueprint $table) {
            $table->integer('stock_heinz')->nullable()->after('available_stock');
            $table->integer('stock_heinz_project')->nullable()->after('stock_heinz');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('so_heads', function (Blueprint $table) {
            $table->dropColumn(['stock_heinz', 'stock_heinz_project']);
        });
    }
};
