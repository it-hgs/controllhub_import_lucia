<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add structured fields documentation column.
     * 
     * Structure:
     * [
     *   {
     *     "name": "invoice_number",
     *     "type": "string(100)",
     *     "nullable": false,
     *     "default": null,
     *     "description": "Primary invoice identifier",
     *     "purpose": "Unique key for invoice, used in sync",
     *     "relation": {
     *       "type": "foreign_key",
     *       "table": "sales_invoice_details",
     *       "column": "invoice_number",
     *       "description": "Links to invoice details"
     *     },
     *     "validation": "required|unique:sales_invoice_heads",
     *     "notes": "Combined with user_id for composite unique"
     *   }
     * ]
     */
    public function up(): void
    {
        Schema::table('doc_dome_tables', function (Blueprint $table) {
            $table->json('fields')->nullable()->after('purpose');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('doc_dome_tables', function (Blueprint $table) {
            $table->dropColumn('fields');
        });
    }
};
