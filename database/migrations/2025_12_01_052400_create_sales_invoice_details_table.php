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
        Schema::create('sales_invoice_details', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('import_batch', 50)->nullable()->index();
            // Relasi ke HEAD (Composite FK)
            $table->string('invoice_number', 100);
            $table->foreign(['invoice_number', 'user_id'])
                ->references(['invoice_number', 'user_id'])
                ->on('sales_invoice_heads')
                ->onDelete('cascade');

            $table->string('site_code', 50)->index();
            $table->string('type', 50)->nullable();

            $table->integer('line_number')->default(1);

            $table->string('distributor_stock_keeping_unit', 100)->nullable();

            $table->decimal('unit_quantity', 18, 2)->default(0);
            $table->string('unit', 50)->nullable();

            $table->decimal('eaches_quantity', 18, 2)->default(0);

            $table->decimal('unit_price', 18, 2)->default(0);
            $table->decimal('gross_value', 18, 2)->default(0);
            $table->string('discount_percentage', 50)->nullable();
            $table->decimal('net_value', 18, 2)->default(0);

            $table->timestampTz('last_updated_at')->nullable()->index();
            $table->boolean('is_sku_valid')->nullable();
            $table->boolean('is_unique')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_invoice_details');
    }
};
