<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rename documentation tables from doc_dome_* to dome_doc_*
 * 
 * Rationale:
 * - App-first namespace (dome_*) groups all DOME tables together
 * - Future scalability: dome_doc_*, dome_log_*, dome_sys_*, dome_cache_*
 * - Alphabetical discovery in database explorer
 * - Industry best practice for single-application database
 * 
 * Naming Convention:
 *   dome_{category}_{name}
 *   
 *   Categories:
 *   - dome_doc_*    : Documentation & metadata
 *   - dome_log_*    : Logging (future)
 *   - dome_sys_*    : System tables (future)
 *   - dome_cache_*  : Cache tables (future)
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Rename documentation tables to use dome_doc_* convention
        Schema::rename('doc_dome_tables', 'dome_doc_tables');
        Schema::rename('doc_dome_erds', 'dome_doc_erds');
        Schema::rename('doc_dome_workflows', 'dome_doc_workflows');
        Schema::rename('doc_dome_forms', 'dome_doc_forms');
        Schema::rename('doc_dome_concepts', 'dome_doc_concepts');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rollback to original names
        Schema::rename('dome_doc_tables', 'doc_dome_tables');
        Schema::rename('dome_doc_erds', 'doc_dome_erds');
        Schema::rename('dome_doc_workflows', 'doc_dome_workflows');
        Schema::rename('dome_doc_forms', 'doc_dome_forms');
        Schema::rename('dome_doc_concepts', 'doc_dome_concepts');
    }
};
