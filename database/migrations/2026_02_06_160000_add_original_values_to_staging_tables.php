<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration untuk menyimpan nilai asli staging sebelum sync dengan compare
 * Ini penting untuk analisa history - kenapa toko selalu mendapat pengurangan SKU, dll
 */
return new class extends Migration
{
    public function up(): void
    {
        // Add original values to staging header (some columns already exist, only add missing ones)
        Schema::table('invoice_staging_h', function (Blueprint $table) {
            // Original header values (before sync) - only add missing
            $table->decimal('original_ppn_value', 18, 2)->nullable()->after('ppn_value');
            $table->decimal('original_gross_value', 18, 2)->nullable()->after('gross_value');
            $table->integer('original_item_count')->nullable()->after('line_count');
            
            // Sync diff summary - JSON log of all changes
            $table->json('sync_changes_log')->nullable()->after('synced_at');
        });

        // Add original values to staging detail
        Schema::table('invoice_staging_d', function (Blueprint $table) {
            // Original detail values (before sync)
            $table->integer('original_unit_quantity')->nullable()->after('unit_quantity');
            $table->decimal('original_net_value', 18, 2)->nullable()->after('net_value');
            $table->decimal('original_gross_value', 18, 2)->nullable()->after('gross_value');
            
            // Track status: 'original', 'modified', 'added', 'cancelled'
            $table->string('sync_status', 20)->default('original')->after('original_gross_value');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_staging_h', function (Blueprint $table) {
            $table->dropColumn([
                'original_ppn_value',
                'original_gross_value',
                'original_item_count',
                'sync_changes_log',
            ]);
        });

        Schema::table('invoice_staging_d', function (Blueprint $table) {
            $table->dropColumn([
                'original_unit_quantity',
                'original_net_value',
                'original_gross_value',
                'sync_status',
            ]);
        });
    }
};
