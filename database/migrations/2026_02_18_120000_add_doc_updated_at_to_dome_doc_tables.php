<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add doc_updated_at column to track when documentation content was last reviewed/updated.
     * This is separate from updated_at which auto-updates on any save.
     */
    public function up(): void
    {
        // Add to dome_doc_tables
        Schema::table('dome_doc_tables', function (Blueprint $table) {
            $table->timestamp('doc_updated_at')->nullable()->after('updated_by')
                ->comment('When documentation content was last reviewed/updated');
        });

        // Add to dome_doc_erds
        Schema::table('dome_doc_erds', function (Blueprint $table) {
            $table->timestamp('doc_updated_at')->nullable()->after('updated_by')
                ->comment('When documentation content was last reviewed/updated');
        });

        // Add to dome_doc_workflows
        Schema::table('dome_doc_workflows', function (Blueprint $table) {
            $table->timestamp('doc_updated_at')->nullable()->after('updated_by')
                ->comment('When documentation content was last reviewed/updated');
        });

        // Add to dome_doc_forms
        Schema::table('dome_doc_forms', function (Blueprint $table) {
            $table->timestamp('doc_updated_at')->nullable()->after('updated_by')
                ->comment('When documentation content was last reviewed/updated');
        });

        // Add to dome_doc_concepts
        Schema::table('dome_doc_concepts', function (Blueprint $table) {
            $table->timestamp('doc_updated_at')->nullable()->after('updated_by')
                ->comment('When documentation content was last reviewed/updated');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dome_doc_tables', function (Blueprint $table) {
            $table->dropColumn('doc_updated_at');
        });

        Schema::table('dome_doc_erds', function (Blueprint $table) {
            $table->dropColumn('doc_updated_at');
        });

        Schema::table('dome_doc_workflows', function (Blueprint $table) {
            $table->dropColumn('doc_updated_at');
        });

        Schema::table('dome_doc_forms', function (Blueprint $table) {
            $table->dropColumn('doc_updated_at');
        });

        Schema::table('dome_doc_concepts', function (Blueprint $table) {
            $table->dropColumn('doc_updated_at');
        });
    }
};
