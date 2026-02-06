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
            // Sync tracking
            $table->boolean('synced_with_compare')->default(false)->after('status');
            $table->timestamp('synced_at')->nullable()->after('synced_with_compare');
            
            // Approval tracking
            $table->boolean('approved_for_sending')->default(false)->after('synced_at');
            $table->timestamp('approved_at')->nullable()->after('approved_for_sending');
            $table->string('approved_by')->nullable()->after('approved_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoice_staging_h', function (Blueprint $table) {
            $table->dropColumn([
                'synced_with_compare',
                'synced_at',
                'approved_for_sending',
                'approved_at',
                'approved_by',
            ]);
        });
    }
};
