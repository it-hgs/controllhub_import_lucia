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
        Schema::create('invoice_compare_h', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique()->index();
            $table->string('sales_order_number')->index();
            $table->string('retailer_code')->nullable();
            $table->string('retailer_name')->nullable();
            $table->string('distributor_code')->nullable();
            $table->string('bill_to')->nullable();
            $table->string('payer')->nullable();
            $table->string('ship_to')->nullable();
            $table->date('invoice_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('sold_to')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('net_value', 15, 2)->default(0);
            $table->string('discount_format')->nullable()->comment('Format: 0+2+0');
            
            // Matching and reconciliation fields
            $table->boolean('is_matched')->default(false);
            $table->boolean('has_discrepancy')->default(false);
            $table->unsignedBigInteger('matched_staging_id')->nullable();
            $table->text('discrepancy_notes')->nullable();
            $table->timestamp('imported_at')->nullable();
            
            $table->timestamps();
            
            $table->foreign('matched_staging_id')
                  ->references('id')
                  ->on('invoice_staging_h')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_compare_h');
    }
};
