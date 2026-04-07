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
        if (!Schema::hasColumn('customer_imports', 'original_values')) {
            Schema::table('customer_imports', function (Blueprint $table) {
                $table->json('original_values')->nullable()->after('changes_detected')
                    ->comment('Original values from SQL Server for comparison');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customer_imports', function (Blueprint $table) {
            $table->dropColumn('original_values');
        });
    }
};
