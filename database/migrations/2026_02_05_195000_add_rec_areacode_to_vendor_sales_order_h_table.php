<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Menambahkan field rec_areacode dan rec_comcode untuk mapping ke ms_cabang
     * Seperti yang ada di so_heads untuk keperluan generate invoice staging
     */
    public function up(): void
    {
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            // Area code yang dipilih saat import (cab_code dari ms_cabang)
            $table->string('rec_areacode', 20)->nullable()->after('vendor_last_updated_at')
                  ->comment('cab_code dari ms_cabang, dipilih saat import');
            
            // Company code / description dari cabang
            $table->string('rec_comcode', 100)->nullable()->after('rec_areacode')
                  ->comment('cab_desc dari ms_cabang');
            
            // Index untuk filtering
            $table->index('rec_areacode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            $table->dropIndex(['rec_areacode']);
            $table->dropColumn(['rec_areacode', 'rec_comcode']);
        });
    }
};
