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
        Schema::table('so_heads', function (Blueprint $table) {
            $table->boolean('is_special_retailer')->nullable()->after('is_sku_valid')
                ->comment('Cached from tgu_ms_retailer.is_special_retailer: 1=special (record only, skip validation), 0=regular');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('so_heads', function (Blueprint $table) {
            $table->dropColumn('is_special_retailer');
        });
    }
};
