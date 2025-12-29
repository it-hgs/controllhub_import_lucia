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
        Schema::create('sales_invoice_heads', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('site_code', 50)->index();
            $table->string('invoice_number', 100);
            $table->unique(['invoice_number', 'user_id']); // Composite unique constraint
            $table->string('import_batch', 50)->nullable()->index();
            $table->string('sales_order_number', 100)->nullable()->index();
            $table->string('type', 50)->nullable();
            $table->string('van_eod_number', 100)->nullable();
            $table->string('cashbill_number', 100)->nullable();

            $table->string('retailer_code', 100)->nullable()->index();
            $table->string('retailer_name', 255)->nullable();
            $table->string('sales_representative_code', 100)->nullable()->index();

            $table->date('invoice_date')->nullable()->index();
            $table->date('sales_order_date')->nullable();
            $table->date('delivered_date')->nullable();
            $table->date('proof_of_delivery_date')->nullable();

            $table->string('terms', 100)->nullable();
            $table->text('remarks')->nullable();

            $table->string('billing_retailer_code', 100)->nullable();
            $table->string('billing_retailer_name', 255)->nullable();

            // nilai uang / diskon
            $table->decimal('invoice_discount', 18, 2)->default(0);
            $table->decimal('invoice_discrepancy', 18, 2)->default(0);
            $table->decimal('promotional_discount', 18, 2)->default(0);

            $table->integer('line_count')->default(0);
            $table->decimal('net_value', 18, 2)->default(0);

            $table->text('remarks2')->nullable();

            $table->string('customer_purchase_order_number', 100)->nullable();

            // jika dari source sudah ada last_updated_at sendiri
            $table->timestampTz('last_updated_at')->nullable()->index();

            $table->string('upload_status', 20)
                ->default('pending')
                ->index();

            // Kapan terakhir berhasil di-upload
            $table->timestamp('uploaded_at')
                ->nullable();

            // Pesan error / keterangan terakhir upload
            $table->text('upload_message')
                ->nullable();
            // timestamps Laravel biasa, kalau nggak perlu boleh dihapus
            $table->boolean('is_retailer_valid')->nullable();
            $table->boolean('is_terms_valid')->nullable();
            $table->boolean('is_invoice_unique')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_invoice_heads');
    }
};
