<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * DOME Documentation System
     * 
     * Naming Convention: doc_dome_*
     * Purpose: Store context, analysis, and documentation for AI & developers
     * 
     * Tables:
     * - doc_dome_tables     : Database table documentation & relations
     * - doc_dome_workflows  : Business process & system workflows
     * - doc_dome_forms      : Form/UI component documentation
     * - doc_dome_concepts   : Architecture, patterns, design decisions
     */
    public function up(): void
    {
        // =====================================================
        // doc_dome_tables - Database Table Documentation
        // =====================================================
        Schema::create('doc_dome_tables', function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 100)->unique();
            $table->string('display_name', 255);
            $table->string('connection', 50)->default('mysql'); // mysql, sqlsrv_tgu, mysql_hr
            $table->text('purpose')->nullable(); // Why this table exists
            $table->json('fields')->nullable(); // Added from add_fields_column - Structured field docs
            $table->longText('columns_doc')->nullable(); // Markdown: column explanations
            $table->longText('relations_doc')->nullable(); // Markdown: relationships
            $table->longText('indexes_doc')->nullable(); // Markdown: indexes & performance
            $table->longText('notes')->nullable(); // Additional notes, gotchas
            $table->json('metadata')->nullable(); // Extra structured data
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // =====================================================
        // doc_dome_workflows - Workflow & Process Documentation
        // =====================================================
        Schema::create('doc_dome_workflows', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 255);
            $table->text('summary')->nullable(); // Brief description
            $table->longText('trigger')->nullable(); // What triggers this workflow
            $table->longText('steps')->nullable(); // Step-by-step process (Markdown)
            $table->longText('validations')->nullable(); // Validation rules applied
            $table->longText('error_handling')->nullable(); // How errors are handled
            $table->longText('related_code')->nullable(); // File paths, classes involved
            $table->longText('notes')->nullable(); // Edge cases, gotchas
            $table->json('metadata')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // =====================================================
        // doc_dome_forms - Form & UI Documentation
        // =====================================================
        Schema::create('doc_dome_forms', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 255);
            $table->string('resource_class', 255)->nullable(); // Filament Resource class
            $table->text('purpose')->nullable(); // What this form does
            $table->longText('fields_doc')->nullable(); // Field explanations (Markdown)
            $table->longText('validations')->nullable(); // Validation rules
            $table->longText('actions_doc')->nullable(); // Available actions
            $table->longText('dependencies')->nullable(); // Related models, services
            $table->longText('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // =====================================================
        // doc_dome_concepts - Architecture & Design Concepts
        // =====================================================
        Schema::create('doc_dome_concepts', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 255);
            $table->string('category', 50)->nullable(); // architecture, pattern, decision, analysis
            $table->text('summary')->nullable();
            $table->longText('context')->nullable(); // Background/problem statement
            $table->longText('solution')->nullable(); // How it's solved
            $table->longText('implementation')->nullable(); // Code/config details
            $table->longText('tradeoffs')->nullable(); // Pros/cons, alternatives considered
            $table->longText('references')->nullable(); // Related docs, external links
            $table->longText('notes')->nullable();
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
        Schema::dropIfExists('doc_dome_concepts');
        Schema::dropIfExists('doc_dome_forms');
        Schema::dropIfExists('doc_dome_workflows');
        Schema::dropIfExists('doc_dome_tables');
    }
};
