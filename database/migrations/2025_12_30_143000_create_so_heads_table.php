<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('so_heads', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('import_batch', 50)->nullable()->index();

            // Core fields
            $table->date('so_date')->nullable()->index();
            $table->string('so_number', 100)->index();

            // Retailer info
            $table->string('retailer_code', 100)->nullable()->index();
            $table->string('business_name', 255)->nullable();

            // Categories
            $table->string('cat1', 20)->nullable();
            $table->string('cat2', 20)->nullable();
            $table->string('route', 100)->nullable();
            $table->string('name', 255)->nullable();

            // Sales Rep
            $table->string('sr_code', 100)->nullable()->index();
            $table->string('sr_name', 255)->nullable();

            // Product info
            $table->string('product_business_group', 100)->nullable();
            $table->string('principal_stock_keeping_unit', 100)->nullable()->index();
            $table->text('description')->nullable();

            // Quantities & Amounts
            $table->integer('order_quantity')->default(0);
            $table->decimal('order_amt', 18, 3)->default(0);
            $table->integer('confirmed_quantity')->nullable();
            $table->decimal('confirmed_amt', 18, 3)->nullable();
            $table->integer('picked_quantity')->nullable();
            $table->decimal('picked_amt', 18, 3)->nullable();
            $table->integer('packed_quantity')->nullable();
            $table->decimal('packed_amt', 18, 3)->nullable();
            $table->integer('delivered_quantity')->nullable();
            $table->decimal('invoice_amt', 18, 3)->nullable();
            $table->decimal('sales_before_tax_amt', 18, 3)->nullable();
            $table->decimal('tax_amt', 18, 3)->nullable();

            // Category & Status
            $table->string('category', 50)->nullable();
            $table->decimal('invoice_discount', 18, 3)->default(0);
            $table->string('so_status', 50)->nullable();

            // Upload tracking (for future SQL Server sync)
            $table->string('upload_status', 20)->default('pending')->index();
            $table->timestamp('uploaded_at')->nullable();
            $table->text('upload_message')->nullable();

            // Validation flags (for future SQL Server validation)
            $table->boolean('is_retailer_valid')->nullable();
            $table->boolean('is_sku_valid')->nullable();

            // Unique constraint: so_number + user_id + SKU (karena 1 SO bisa punya banyak product)
            $table->unique(['so_number', 'user_id', 'principal_stock_keeping_unit'], 'so_heads_unique');

            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('so_heads');
    }
};
