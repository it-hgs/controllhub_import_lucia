<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * CONSOLIDATED MIGRATION: activity_log table
 * 
 * Merged from:
 * - 2025_12_13_103303_create_activity_log_table.php (base)
 * - 2025_12_13_103304_add_event_column_to_activity_log_table.php
 * - 2025_12_13_103305_add_batch_uuid_column_to_activity_log_table.php
 */
class CreateActivityLogTable extends Migration
{
    public function up()
    {
        Schema::connection(config('activitylog.database_connection'))->create(config('activitylog.table_name'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->nullableMorphs('subject', 'subject');
            $table->string('event')->nullable(); // Added from add_event_column
            $table->nullableMorphs('causer', 'causer');
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable(); // Added from add_batch_uuid_column
            $table->timestamps();
            $table->index('log_name');
        });
    }

    public function down()
    {
        Schema::connection(config('activitylog.database_connection'))->dropIfExists(config('activitylog.table_name'));
    }
}
