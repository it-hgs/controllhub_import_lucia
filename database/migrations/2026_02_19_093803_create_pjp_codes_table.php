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
        Schema::create('pjp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique(); // B11, B12, W1, W2, etc
            
            // Code Properties
            $table->enum('frequency_type', ['biweekly', 'weekly']); // B=biweekly, W=weekly
            $table->enum('week_type', ['odd', 'even', 'all']); // odd=minggu 1,3, even=2,4, all=semua
            $table->tinyInteger('day_of_week'); // 1=Senin, 2=Selasa, ..., 6=Sabtu
            
            // Display
            $table->string('description')->nullable(); // "Minggu Ganjil - Senin"
            $table->string('day_name', 20)->nullable(); // "Senin", "Selasa", etc
            
            // Status
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pjp_codes');
    }
};
