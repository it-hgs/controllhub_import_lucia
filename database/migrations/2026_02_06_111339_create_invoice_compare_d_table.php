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
        Schema::create('invoice_compare_d', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->index();
            $table->integer('line_number');
            $table->string('distributor_stock_keeping_unit')->nullable();
            $table->string('product_description')->nullable();
            $table->integer('quantity')->default(0);
            $table->string('unit_of_measure')->nullable();
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('net_value', 15, 2)->default(0);
            $table->string('discount_percentage')->nullable()->comment('Format: 0+2+0');
            
            // Matching and reconciliation fields
            $table->boolean('is_matched')->default(false);
            $table->boolean('has_discrepancy')->default(false);
            $table->unsignedBigInteger('matched_staging_detail_id')->nullable();
            $table->text('discrepancy_notes')->nullable();
            
            $table->timestamps();
            
            $table->foreign('invoice_number')
                  ->references('invoice_number')
                  ->on('invoice_compare_h')
                  ->onDelete('cascade');
                  
            $table->foreign('matched_staging_detail_id')
                  ->references('id')
                  ->on('invoice_staging_d')
                  ->onDelete('set null');
                  
            $table->unique(['invoice_number', 'line_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_compare_d');
    }
};
