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
        Schema::create('sales_dashboard_cache', function (Blueprint $table) {
            $table->id();
            
            // Cache Key
            $table->string('cache_key', 255)->unique();
            
            // Cache Data
            $table->json('cache_data');
            
            // Metadata
            $table->enum('period_type', ['hourly', 'daily', 'monthly', 'yearly']);
            $table->string('filter_hash', 32)->nullable(); // MD5 of filter params
            
            // Expiration
            $table->timestamp('cached_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
            
            // Analytics
            $table->integer('hit_count')->default(0);
            
            // Indexes
            $table->index('cache_key');
            $table->index('expires_at');
            $table->index('period_type');
            $table->index(['period_type', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_dashboard_cache');
    }
};
