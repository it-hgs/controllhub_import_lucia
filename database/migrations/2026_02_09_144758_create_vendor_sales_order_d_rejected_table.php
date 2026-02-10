<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel untuk menyimpan SKU yang ditolak/bermasalah dari vendor_sales_order_d
 * Tujuan: Evaluasi SKU bermasalah dan tracking toko yang sering order SKU invalid
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_sales_order_d_rejected', function (Blueprint $table) {
            $table->id();
            
            // Relasi ke SO Header (optional - bisa null jika SO sudah dihapus)
            $table->unsignedBigInteger('vendor_sales_order_h_id')->nullable();
            
            // Data SO Original
            $table->string('site_code', 50)->nullable();
            $table->string('sales_order_number', 100);
            $table->string('type', 50)->nullable();
            $table->integer('line_number')->nullable();
            
            // Data SKU
            $table->string('stock_keeping_unit', 50);
            $table->decimal('unit_quantity', 15, 3)->default(0);
            $table->string('unit', 20)->nullable();
            $table->decimal('eaches_quantity', 15, 3)->nullable();
            $table->decimal('unit_price', 15, 3)->default(0);
            $table->decimal('gross_value', 15, 3)->default(0);
            $table->decimal('discount_percentage', 5, 2)->default(0);
            $table->decimal('line_net_value', 15, 3)->default(0);
            $table->dateTime('vendor_last_updated_at')->nullable();
            
            // Data Produk dari Master
            $table->string('product_name_from_master')->nullable();
            
            // Data Stock Validation
            $table->boolean('is_sku_valid')->nullable();
            $table->boolean('is_stock_available')->nullable();
            $table->decimal('available_stock', 15, 3)->nullable();
            $table->text('validation_message')->nullable();
            
            // Data Duplicate SKU
            $table->boolean('is_duplicate_sku_by_name')->default(false);
            $table->string('suggested_correct_sku', 50)->nullable();
            
            // Rejection Info - Data kenapa SKU ditolak
            $table->enum('rejection_type', [
                'invalid_sku',      // SKU tidak ada di master
                'stock_empty',      // Stock kosong
                'duplicate_sku',    // SKU duplicate (produk sama beda kode)
                'user_manual'       // Manual rejection oleh user
            ]);
            $table->text('rejection_reason')->nullable()->comment('Alasan detail kenapa ditolak');
            $table->unsignedBigInteger('rejected_by')->nullable()->comment('User ID yang reject');
            $table->timestamp('rejected_at');
            
            // Data Retailer untuk Evaluasi
            $table->string('retailer_code', 50)->nullable();
            $table->string('retailer_name')->nullable();
            $table->string('area_code', 50)->nullable();
            $table->string('unit_bisnis', 50)->nullable()->comment('Heinz, Kraft, etc');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes untuk performa query evaluasi
            $table->index('stock_keeping_unit');
            $table->index('rejection_type');
            $table->index('retailer_code');
            $table->index('rejected_at');
            $table->index('sales_order_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_sales_order_d_rejected');
    }
};
