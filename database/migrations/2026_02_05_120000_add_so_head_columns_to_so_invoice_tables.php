<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom tambahan untuk menyimpan data SO Head lengkap
     * sehingga saat export, data bisa PERSIS sama dengan import.
     */
    public function up(): void
    {
        // Tambah kolom ke so_invoice_h
        Schema::table('so_invoice_h', function (Blueprint $table) {
            $table->string('route', 100)->nullable()->after('sr_name');
            $table->string('name', 255)->nullable()->after('route');
            $table->string('category', 50)->nullable()->after('grand_total');
            $table->string('so_status', 50)->nullable()->after('category');
        });

        // Tambah kolom ke so_invoice_d untuk menyimpan semua quantity dari SO Head
        Schema::table('so_invoice_d', function (Blueprint $table) {
            $table->integer('order_quantity')->nullable()->after('description');
            $table->decimal('order_amt', 18, 3)->nullable()->after('order_quantity');
            $table->integer('confirmed_quantity')->nullable()->after('order_amt');
            $table->decimal('confirmed_amt', 18, 3)->nullable()->after('confirmed_quantity');
            $table->integer('picked_quantity')->nullable()->after('confirmed_amt');
            $table->decimal('picked_amt', 18, 3)->nullable()->after('picked_quantity');
            $table->integer('packed_quantity')->nullable()->after('picked_amt');
            $table->decimal('packed_amt', 18, 3)->nullable()->after('packed_quantity');
            $table->integer('delivered_quantity')->nullable()->after('packed_amt');
            $table->decimal('invoice_amt', 18, 3)->nullable()->after('delivered_quantity');
            $table->decimal('sales_before_tax_amt', 18, 3)->nullable()->after('invoice_amt');
            $table->decimal('tax_amt', 18, 3)->nullable()->after('sales_before_tax_amt');
            $table->decimal('invoice_discount', 18, 3)->nullable()->after('tax_amt');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('so_invoice_h', function (Blueprint $table) {
            $table->dropColumn(['route', 'name', 'category', 'so_status']);
        });

        Schema::table('so_invoice_d', function (Blueprint $table) {
            $table->dropColumn([
                'order_quantity',
                'order_amt',
                'confirmed_quantity',
                'confirmed_amt',
                'picked_quantity',
                'picked_amt',
                'packed_quantity',
                'packed_amt',
                'delivered_quantity',
                'invoice_amt',
                'sales_before_tax_amt',
                'tax_amt',
                'invoice_discount',
            ]);
        });
    }
};
