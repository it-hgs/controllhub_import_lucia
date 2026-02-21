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
        Schema::create('customer_health_scores', function (Blueprint $table) {
            $table->id();
            $table->string('customer_id', 50)->unique()->comment('retailer_code from RCM');
            $table->string('customer_name');
            
            // RFM Scores (1-10 scale)
            $table->decimal('rfm_score', 3, 1)->default(0)->comment('Average of R+F+M');
            $table->integer('recency_score')->default(0)->comment('1-10');
            $table->integer('frequency_score')->default(0)->comment('1-10');
            $table->integer('monetary_score')->default(0)->comment('1-10');
            
            // Health Status
            $table->enum('health_status', ['healthy', 'at_risk', 'critical'])->default('healthy');
            $table->string('segment', 50)->nullable()->comment('champion, loyal, potential, need_attention, hibernating');
            
            // Order Pattern Analysis
            $table->date('last_order_date')->nullable();
            $table->date('expected_next_order_date')->nullable();
            $table->integer('days_overdue')->default(0);
            $table->integer('avg_order_cycle_days')->nullable();
            
            // Financial Metrics (6 months)
            $table->decimal('total_value_6mo', 15, 2)->default(0);
            $table->decimal('avg_order_value', 15, 2)->default(0);
            $table->integer('order_count_6mo')->default(0);
            $table->decimal('potential_lost_revenue', 15, 2)->default(0);
            
            // Metadata
            $table->timestamp('last_calculated_at')->nullable();
            $table->timestamps();
            
            // Indexes
            $table->index('health_status');
            $table->index('segment');
            $table->index('days_overdue');
            $table->index('last_order_date');
            $table->index('rfm_score');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_health_scores');
    }
};
