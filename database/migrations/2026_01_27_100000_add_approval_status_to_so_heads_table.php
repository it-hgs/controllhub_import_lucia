<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Menambahkan kolom approval_status ke so_heads untuk tracking status approval
     * setelah data di-sync ke RCM (BACKUP)
     */
    public function up(): void
    {
        Schema::table('so_heads', function (Blueprint $table) {
            // Status approval setelah sync ke RCM
            // - pending: belum diproses
            // - sent: sudah dikirim ke RCM (backup)
            // - pending_approval: membutuhkan approval (over credit)
            // - approved: sudah diapprove
            // - rejected: ditolak
            $table->string('approval_status', 30)->default('pending')->after('upload_status');
            
            // User yang approve/reject
            $table->unsignedBigInteger('approved_by')->nullable()->after('approval_status');
            
            // Timestamp approve/reject
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            
            // Alasan reject jika ada
            $table->text('rejection_reason')->nullable()->after('approved_at');
            
            // Index untuk query
            $table->index('approval_status');
                
            // Foreign key
            $table->foreign('approved_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('so_heads', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropIndex(['approval_status']);
            $table->dropColumn([
                'approval_status',
                'approved_by',
                'approved_at',
                'rejection_reason',
            ]);
        });
    }
};
