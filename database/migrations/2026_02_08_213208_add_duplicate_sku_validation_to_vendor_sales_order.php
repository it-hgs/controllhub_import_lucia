<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deteksi SKU Duplicate by Product Name
 * 
 * Kasus: Vendor pakai SKU lama (100234), tapi di master ProductBusiness
 * produk yang sama sudah pakai SKU baru (100999).
 * 
 * Contoh:
 * - SKU 100234 → Produk "INDOMIE GORENG"
 * - SKU 100999 → Produk "INDOMIE GORENG" (SKU baru, yang benar)
 * 
 * Sistem akan deteksi dan alert user bahwa ada potential duplicate SKU
 * dengan nama produk yang sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            // Flag: apakah SO ini punya duplicate SKU (beda SKU, sama product name)
            $table->boolean('has_duplicate_sku_by_name')->default(false)->after('is_stock_sufficient');
            
            // Jumlah item yang terdeteksi duplicate
            $table->integer('duplicate_sku_count')->default(0)->after('has_duplicate_sku_by_name');
            
            // Detail duplicate: JSON array dengan info SKU mana yang duplicate
            // Format: [{"sku": "100234", "product_name": "INDOMIE GORENG", "possible_correct_sku": "100999", "qty": 10}]
            $table->json('duplicate_sku_details')->nullable()->after('duplicate_sku_count');
        });
        
        Schema::table('vendor_sales_order_d', function (Blueprint $table) {
            // Flag per line: apakah line ini duplicate SKU
            $table->boolean('is_duplicate_sku_by_name')->default(false)->after('is_stock_available');
            
            // SKU yang benar (jika ada)
            $table->string('suggested_correct_sku', 50)->nullable()->after('is_duplicate_sku_by_name');
            
            // Product name dari master (untuk comparison)
            $table->string('product_name_from_master', 255)->nullable()->after('suggested_correct_sku');
        });
    }

    public function down(): void
    {
        Schema::table('vendor_sales_order_h', function (Blueprint $table) {
            $table->dropColumn(['has_duplicate_sku_by_name', 'duplicate_sku_count', 'duplicate_sku_details']);
        });
        
        Schema::table('vendor_sales_order_d', function (Blueprint $table) {
            $table->dropColumn(['is_duplicate_sku_by_name', 'suggested_correct_sku', 'product_name_from_master']);
        });
    }
};
