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
        Schema::create('sku_replacements', function (Blueprint $table) {
            $table->id();
            $table->string('old_sku', 50)->index()->comment('SKU lama yang tidak aktif');
            $table->string('old_sku_description')->nullable()->comment('Nama produk SKU lama');
            $table->string('new_sku', 50)->nullable()->index()->comment('SKU pengganti (baru)');
            $table->string('new_sku_description')->nullable()->comment('Nama produk SKU baru');
            $table->string('business', 50)->nullable()->comment('Unit bisnis: Heinz, Gain Yum, dll');
            $table->string('reason')->nullable()->comment('Alasan penggantian');
            $table->enum('status', ['inactive', 'replaced', 'discontinued'])->default('inactive')->comment('Status SKU lama');
            $table->boolean('is_active')->default(true)->comment('Apakah rule ini masih aktif');
            $table->text('notes')->nullable()->comment('Catatan tambahan');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            
            // Unique constraint: satu old_sku per business
            $table->unique(['old_sku', 'business'], 'unique_old_sku_business');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sku_replacements');
    }
};
