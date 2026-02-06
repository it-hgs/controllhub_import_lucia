<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tambah field dari Vendor SO untuk export CSV
     */
    public function up(): void
    {
        Schema::table('invoice_staging_h', function (Blueprint $table) {
            // Field untuk export CSV (dari Vendor SO)
            $table->string('type')->nullable()->after('sales_order_number');
            $table->string('auxiliary_number')->nullable()->after('type');
            $table->string('company_code')->nullable()->after('auxiliary_number');
            $table->string('customer_purchase_order_number')->nullable()->after('company_code');
            $table->string('van_eod_number')->nullable()->after('customer_purchase_order_number');
            $table->string('cashbill_number')->nullable()->after('van_eod_number');
            $table->string('sales_representative_code')->nullable()->after('retailer_code');
            $table->integer('terms')->nullable()->after('header_request_delivery_date');
            $table->text('remarks')->nullable()->after('terms');
            $table->string('billing_retailer_code')->nullable()->after('remarks');
            $table->decimal('invoice_discount', 15, 2)->default(0)->after('billing_retailer_code');
            $table->string('vendor_status')->nullable()->after('status');
            $table->datetime('vendor_last_updated_at')->nullable()->after('vendor_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_staging_h', function (Blueprint $table) {
            $table->dropColumn([
                'type',
                'auxiliary_number',
                'company_code',
                'customer_purchase_order_number',
                'van_eod_number',
                'cashbill_number',
                'sales_representative_code',
                'terms',
                'remarks',
                'billing_retailer_code',
                'invoice_discount',
                'vendor_status',
                'vendor_last_updated_at',
            ]);
        });
    }
};
