<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CONSOLIDATED MIGRATION: so_invoice_h table (Header)
 * 
 * Merged from:
 * - 2026_02_03_100000_create_so_invoice_approvals_table.php (base)
 * - 2026_02_05_120000_add_so_head_columns_to_so_invoice_tables.php (header part)
 * - 2026_02_05_150000_add_sync_validation_columns.php (so_invoice_h part)
 * 
 * Pattern h/d seperti RCM:
 * - so_invoice_h: Header (1 per SO)
 * - so_invoice_d: Detail (many per SO, per SKU)
 * 
 * Flow: so_heads → so_invoice_h → approval → invoice → sync to SQL Server
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('so_invoice_h', function (Blueprint $table) {
            $table->bigIncrements('id');
            
            // Order Code
            $table->string('order_code_h', 100)->unique()->index()->comment('Generated order header code');
            
            // Reference
            $table->string('so_number', 100)->index()->comment('SO number dari CSV');
            $table->string('retailer_code', 100)->index();
            $table->string('business_name', 255)->nullable()->comment('Nama toko');
            $table->date('so_date')->nullable();
            
            // Sales Rep & Area
            $table->string('sr_code', 100)->nullable()->index()->comment('Sales rep code');
            $table->string('sr_name', 255)->nullable()->comment('Sales rep name');
            $table->string('route', 100)->nullable(); // Added from add_so_head_columns
            $table->string('name', 255)->nullable(); // Added from add_so_head_columns
            $table->string('rec_areacode', 50)->nullable()->index()->comment('Area code');
            $table->string('branch', 100)->nullable()->comment('Branch');
            
            // Categories
            $table->string('cat1', 20)->nullable()->comment('Category 1: RT/MT');
            $table->string('cat2', 20)->nullable()->comment('Category 2');
            
            // Payment & Unit Bisnis
            $table->string('payment_method', 20)->nullable()->comment('0=Cash, 1=Credit');
            $table->string('preferred_unit_bisnis', 50)->nullable()->default('Heinz')->comment('Unit bisnis');
            
            // Summary
            $table->integer('total_items')->default(0)->comment('Jumlah SKU');
            $table->integer('total_quantity')->default(0)->comment('Total qty semua SKU');
            $table->decimal('total_amount', 18, 3)->default(0)->comment('Total nilai sebelum tax');
            $table->decimal('tax_amount', 18, 3)->default(0)->comment('PPN 11%');
            $table->decimal('grand_total', 18, 3)->default(0)->comment('Total + tax');
            
            // Category & Status from add_so_head_columns
            $table->string('category', 50)->nullable();
            $table->string('so_status', 50)->nullable();
            
            // Approval Workflow
            $table->string('approval_status', 30)->default('PENDING')->index()
                ->comment('PENDING, APPROVED, REJECTED');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            
            // Invoice Generation
            $table->string('invoice_status', 30)->default('NOT_GENERATED')->index()
                ->comment('NOT_GENERATED, GENERATED, SENT, FAILED');
            $table->string('invoice_number', 100)->nullable()->unique();
            $table->date('invoice_date')->nullable();
            $table->timestamp('invoice_generated_at')->nullable();
            
            // Sync to External SQL Server
            $table->string('sync_status', 30)->default('NOT_SYNCED')->index()
                ->comment('NOT_SYNCED, SYNCED, FAILED');
            
            // Sync validation (from add_sync_validation_columns)
            $table->unsignedBigInteger('sales_invoice_head_id')->nullable()->comment('Link ke sales_invoice_heads');
            $table->string('vendor_invoice_number', 100)->nullable()->comment('Invoice number dari vendor');
            
            $table->string('external_reference', 100)->nullable()->comment('Reference ID dari external system');
            $table->timestamp('synced_at')->nullable();
            $table->text('sync_message')->nullable();
            $table->integer('sync_attempts')->default(0);
            
            // Timestamps
            $table->softDeletes();
            $table->timestamps();
            
            // Foreign Keys
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            
            // Indexes
            $table->index(['approval_status', 'invoice_status']);
            $table->index(['retailer_code', 'so_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('so_invoice_h');
    }
};
