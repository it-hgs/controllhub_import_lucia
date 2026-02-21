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
        Schema::create('sales_dashboard_views', function (Blueprint $table) {
            $table->id();
            
            // User who viewed
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            
            // Dashboard type
            $table->string('dashboard_type', 50); // main, branch, personal, export
            
            // Filters applied
            $table->json('filters_applied')->nullable();
            
            // Export info (if dashboard_type = export)
            $table->string('export_format', 20)->nullable(); // excel, pdf, csv
            $table->unsignedBigInteger('file_size')->nullable(); // bytes
            
            // Timestamp
            $table->timestamp('viewed_at');
            
            // Indexes
            $table->index('user_id');
            $table->index('viewed_at');
            $table->index(['user_id', 'dashboard_type']);
            $table->index('dashboard_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_dashboard_views');
    }
};
