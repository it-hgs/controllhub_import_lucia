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
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            
            // Identifiers
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            
            // Mapping ke RCM (bisa multiple rec_comcode per warehouse)
            $table->json('rcm_codes')->nullable()->comment('Array of rec_comcode values from RCM');
            
            // Details
            $table->enum('type', ['main', 'transit', 'return'])->default('main');
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            
            // Status
            $table->boolean('is_active')->default(true);
            
            // Timestamps
            $table->timestamps();
            
            // Indexes
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warehouses');
    }
};
