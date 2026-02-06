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
        Schema::table('invoice_staging_h', function (Blueprint $table) {
            // Add missing original value columns for sync history
            if (!Schema::hasColumn('invoice_staging_h', 'original_retailer_code')) {
                $table->string('original_retailer_code', 50)->nullable()->after('retailer_code');
            }
            if (!Schema::hasColumn('invoice_staging_h', 'original_net_value')) {
                $table->decimal('original_net_value', 18, 2)->nullable()->after('net_value');
            }
            if (!Schema::hasColumn('invoice_staging_h', 'original_gross_value')) {
                $table->decimal('original_gross_value', 18, 2)->nullable()->after('gross_value');
            }
            if (!Schema::hasColumn('invoice_staging_h', 'original_ppn_value')) {
                $table->decimal('original_ppn_value', 18, 2)->nullable()->after('ppn_value');
            }
            if (!Schema::hasColumn('invoice_staging_h', 'original_item_count')) {
                $table->integer('original_item_count')->nullable()->after('original_ppn_value');
            }
            if (!Schema::hasColumn('invoice_staging_h', 'original_items_summary')) {
                $table->json('original_items_summary')->nullable()->after('original_item_count');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_staging_h', function (Blueprint $table) {
            $table->dropColumn([
                'original_retailer_code',
                'original_net_value', 
                'original_gross_value',
                'original_ppn_value',
                'original_item_count',
                'original_items_summary',
            ]);
        });
    }
};
