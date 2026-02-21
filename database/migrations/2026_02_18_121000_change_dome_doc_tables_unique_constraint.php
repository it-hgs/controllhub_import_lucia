<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Change unique constraint from table_name only to table_name + connection combination.
     * This allows same table name from different connections (e.g., ms_bank from mysql_hr and sqlsrv_tgu)
     */
    public function up(): void
    {
        // Drop old unique index if exists (try both possible names)
        try {
            DB::statement('ALTER TABLE dome_doc_tables DROP INDEX doc_dome_tables_table_name_unique');
        } catch (\Exception $e) {
            // Index might not exist with this name
        }
        
        try {
            DB::statement('ALTER TABLE dome_doc_tables DROP INDEX dome_doc_tables_table_name_unique');
        } catch (\Exception $e) {
            // Index might not exist with this name
        }
        
        // Add composite unique index
        DB::statement('ALTER TABLE dome_doc_tables ADD UNIQUE INDEX dome_doc_tables_table_connection_unique (table_name, connection)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE dome_doc_tables DROP INDEX dome_doc_tables_table_connection_unique');
        DB::statement('ALTER TABLE dome_doc_tables ADD UNIQUE INDEX doc_dome_tables_table_name_unique (table_name)');
    }
};
