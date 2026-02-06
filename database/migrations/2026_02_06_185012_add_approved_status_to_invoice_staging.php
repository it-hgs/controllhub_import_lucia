<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add 'approved' to the status enum
        DB::statement("ALTER TABLE invoice_staging_h MODIFY COLUMN status ENUM('draft', 'ready', 'approved', 'sent', 'error') NOT NULL DEFAULT 'draft'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original enum (careful: will fail if any row has 'approved')
        DB::statement("ALTER TABLE invoice_staging_h MODIFY COLUMN status ENUM('draft', 'ready', 'sent', 'error') NOT NULL DEFAULT 'draft'");
    }
};
