<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('so_heads', function (Blueprint $table) {
            $table->string('rec_areacode', 50)->nullable()->after('available_stock')->index();
            $table->string('rec_comcode', 50)->nullable()->after('rec_areacode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('so_heads', function (Blueprint $table) {
            $table->dropColumn(['rec_areacode', 'rec_comcode']);
        });
    }
};
