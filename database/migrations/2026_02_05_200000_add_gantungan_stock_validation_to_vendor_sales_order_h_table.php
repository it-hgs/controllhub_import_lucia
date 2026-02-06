<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Menambahkan field untuk validasi gantungan dan stock
     * Seperti yang ada di so_heads table
     */
    public function up(): void
    {
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            // Gantungan (AR) validation
            $table->boolean('has_gantungan')->nullable()->after('is_stock_valid')
                  ->comment('True jika retailer punya gantungan/AR');
            $table->decimal('gantungan_amount', 18, 2)->nullable()->after('has_gantungan')
                  ->comment('Total nilai gantungan retailer');
            
            // Stock validation per detail
            $table->integer('available_stock')->nullable()->after('gantungan_amount')
                  ->comment('Stock tersedia untuk SKU utama');
            $table->integer('total_qty_ordered')->nullable()->after('available_stock')
                  ->comment('Total qty yang diorder');
            $table->boolean('is_stock_sufficient')->nullable()->after('total_qty_ordered')
                  ->comment('True jika stock >= qty ordered');
            
            // Business name validation
            $table->boolean('is_business_name_valid')->nullable()->after('is_stock_sufficient')
                  ->comment('True jika business name match dengan RCM');
            $table->string('rcm_business_name', 255)->nullable()->after('is_business_name_valid')
                  ->comment('Business name dari RCM untuk perbandingan');
            
            // SKU validation count
            $table->integer('valid_sku_count')->nullable()->after('rcm_business_name')
                  ->comment('Jumlah SKU yang valid');
            $table->integer('invalid_sku_count')->nullable()->after('valid_sku_count')
                  ->comment('Jumlah SKU yang tidak valid');
            
            // Index
            $table->index('has_gantungan');
            $table->index('is_stock_sufficient');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            $table->dropIndex(['has_gantungan']);
            $table->dropIndex(['is_stock_sufficient']);
            $table->dropColumn([
                'has_gantungan',
                'gantungan_amount',
                'available_stock',
                'total_qty_ordered',
                'is_stock_sufficient',
                'is_business_name_valid',
                'rcm_business_name',
                'valid_sku_count',
                'invalid_sku_count',
            ]);
        });
    }
};
