<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Unit bisnis yang aktif digunakan untuk stock tracking.
     * Daftar dari RCM: Heinz, Heinz Project, Multi, Trading, DAI, Japfa, 
     * Unilever, Gain Yum, BukaMart, Mitra Bukalapak
     */
    
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('so_heads', function (Blueprint $table) {
            // Hapus kolom lama
            if (Schema::hasColumn('so_heads', 'stock_heinz')) {
                $table->dropColumn('stock_heinz');
            }
            if (Schema::hasColumn('so_heads', 'stock_heinz_project')) {
                $table->dropColumn('stock_heinz_project');
            }
        });

        Schema::table('so_heads', function (Blueprint $table) {
            // Tambah kolom stock per unit bisnis (yang aktif/relevant)
            $table->integer('stock_heinz')->nullable()->after('available_stock');
            $table->integer('stock_heinz_project')->nullable()->after('stock_heinz');
            $table->integer('stock_multi')->nullable()->after('stock_heinz_project');
            $table->integer('stock_trading')->nullable()->after('stock_multi');
            $table->integer('stock_dai')->nullable()->after('stock_trading');
            $table->integer('stock_japfa')->nullable()->after('stock_dai');
            $table->integer('stock_unilever')->nullable()->after('stock_japfa');
            $table->integer('stock_gain_yum')->nullable()->after('stock_unilever');
            $table->integer('stock_bukamart')->nullable()->after('stock_gain_yum');
            $table->integer('stock_mitra_bukalapak')->nullable()->after('stock_bukamart');
            
            // JSON column untuk menyimpan semua stock per unit bisnis (flexible)
            $table->json('stock_by_unit_bisnis')->nullable()->after('stock_mitra_bukalapak');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('so_heads', function (Blueprint $table) {
            $table->dropColumn([
                'stock_multi',
                'stock_trading',
                'stock_dai',
                'stock_japfa',
                'stock_unilever',
                'stock_gain_yum',
                'stock_bukamart',
                'stock_mitra_bukalapak',
                'stock_by_unit_bisnis',
            ]);
        });
    }
};
