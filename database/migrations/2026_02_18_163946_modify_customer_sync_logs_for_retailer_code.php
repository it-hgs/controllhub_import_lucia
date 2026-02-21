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
        Schema::table('customer_sync_logs', function (Blueprint $table) {
            // Drop foreign key constraint first
            $table->dropForeign(['customer_id']);
            
            // Make customer_id nullable
            $table->unsignedBigInteger('customer_id')->nullable()->change();
            
            // Add retailer_code column for SQL Server reference
            $table->string('retailer_code', 50)->nullable()->after('customer_id')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_sync_logs', function (Blueprint $table) {
            $table->dropColumn('retailer_code');
            
            // Restore foreign key
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
        });
    }
};
