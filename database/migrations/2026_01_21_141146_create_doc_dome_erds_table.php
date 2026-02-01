<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ERD Documentation Table
     * 
     * Stores Entity Relationship Diagrams and relationship documentation.
     * Can store:
     * - Full ERD diagrams (Mermaid/PlantUML/DBML syntax)
     * - Subset diagrams for specific modules
     * - Relationship descriptions
     */
    public function up(): void
    {
        Schema::create('doc_dome_erds', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 255);
            $table->string('scope', 50)->default('full'); // full, module, subset
            $table->text('description')->nullable(); // What this ERD covers
            
            // Diagram content (supports multiple formats)
            $table->longText('mermaid')->nullable(); // Mermaid ERD syntax
            $table->longText('dbml')->nullable(); // DBML syntax
            $table->longText('plantuml')->nullable(); // PlantUML syntax
            
            // Structured relationship data
            $table->json('entities')->nullable(); // List of tables/entities involved
            $table->json('relationships')->nullable(); // Structured relationship data
            
            // Documentation
            $table->longText('notes')->nullable(); // Additional notes
            $table->json('metadata')->nullable();
            
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('doc_dome_erds');
    }
};
