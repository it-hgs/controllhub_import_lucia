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
        Schema::table('customers', function (Blueprint $table) {
            // Source tracking
            $table->string('source', 50)->default('internal')->after('email')
                ->comment('Data source: internal, lucia, manual, api');
            
            // Sync tracking
            $table->timestamp('synced_at')->nullable()->after('source')
                ->comment('Last sync timestamp from external source');
            
            $table->enum('sync_status', ['active', 'pending_update', 'archived'])
                ->default('active')->after('synced_at')
                ->comment('Sync status');
            
            // Verification tracking
            $table->timestamp('last_verified_at')->nullable()->after('sync_status')
                ->comment('Last time data was manually verified as correct');
            
            $table->foreignId('verified_by')->nullable()->after('last_verified_at')
                ->constrained('users')->nullOnDelete()
                ->comment('User who verified the data');
            
            // Index for filtering
            $table->index('source');
            $table->index('sync_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropIndex(['source']);
            $table->dropIndex(['sync_status']);
            $table->dropColumn([
                'source',
                'synced_at',
                'sync_status',
                'last_verified_at',
                'verified_by',
            ]);
        });
    }
};
