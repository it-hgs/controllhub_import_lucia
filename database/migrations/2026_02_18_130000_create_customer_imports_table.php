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
        Schema::create('customer_imports', function (Blueprint $table) {
            $table->id();
            
            // Batch & Source Info
            $table->string('import_batch_id', 100)->index()->comment('Batch identifier for grouped imports');
            $table->string('source', 50)->default('manual')->comment('Source: lucia, manual, csv, api');
            
            // === RETAILER CODE (Primary Matching Key) ===
            $table->string('retailer_code', 100)->comment('Retailer code from external system (tgu_ms_retailer.code)');
            
            // === BASIC INFO (Match tgu_ms_retailer structure) ===
            $table->string('business_name', 255)->nullable()->comment('tgu_ms_retailer.business_name');
            $table->string('sales_attribute', 100)->nullable()->comment('Cash/Credit - tgu_ms_retailer.sales_attribute');
            $table->decimal('latitude', 10, 8)->nullable()->comment('GPS latitude');
            $table->decimal('longitude', 11, 8)->nullable()->comment('GPS longitude');
            $table->decimal('credit_limit', 18, 2)->nullable()->comment('Credit limit amount');
            $table->string('telephone', 50)->nullable();
            $table->string('mobile', 50)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('fax', 50)->nullable();
            $table->string('contact_person', 255)->nullable();
            
            // === PRIMARY ADDRESS (Match tgu_ms_retailer) ===
            $table->string('address_line1', 255)->nullable();
            $table->string('address_line2', 255)->nullable();
            $table->string('address_line3', 255)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postcode', 20)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('sub_district', 100)->nullable();
            $table->string('village', 100)->nullable();
            $table->string('country', 100)->nullable()->default('Indonesia');
            
            // === ALTERNATIVE ADDRESS 2 (Match tgu_ms_retailer) ===
            $table->string('retailer_address_address_line1_2', 255)->nullable();
            $table->string('retailer_address_address_line2_2', 255)->nullable();
            $table->string('retailer_address_address_line3_2', 255)->nullable();
            $table->string('retailer_address_district_2', 100)->nullable();
            $table->string('retailer_address_sub_district_2', 100)->nullable();
            $table->string('retailer_address_village_2', 100)->nullable();
            $table->string('retailer_address_city_2', 100)->nullable();
            $table->string('retailer_address_postcode_2', 20)->nullable();
            $table->string('retailer_address_state_2', 100)->nullable();
            $table->string('retailer_address_contact_person_2', 255)->nullable();
            
            // === TAX INFORMATION (Match tgu_ms_retailer) ===
            $table->string('company_tax_identifier', 100)->nullable()->comment('NPWP Perusahaan');
            $table->string('retailer_tax_identifier', 100)->nullable()->comment('NPWP Toko');
            $table->date('tax_registration_date')->nullable();
            $table->string('tax_name', 255)->nullable();
            $table->string('customer_tax_name', 255)->nullable();
            $table->string('customer_tax_address_line1', 255)->nullable();
            $table->string('customer_tax_address_line2', 255)->nullable();
            $table->string('customer_tax_address_line3', 255)->nullable();
            $table->string('customer_tax_district', 100)->nullable();
            $table->string('customer_tax_sub_district', 100)->nullable();
            $table->string('customer_tax_postcode', 20)->nullable();
            $table->string('customer_tax_city', 100)->nullable();
            $table->string('customer_tax_state', 100)->nullable();
            $table->string('customer_tax_country', 100)->nullable();
            $table->string('customer_tax_area', 100)->nullable();
            $table->string('customer_tax_contact_person', 255)->nullable();
            
            // === ADDITIONAL INFO ===
            $table->string('Branch', 100)->nullable()->comment('Branch code');
            $table->boolean('special_retail')->default(false);
            $table->string('status', 50)->nullable()->comment('Retailer status in source system');
            
            // === MATCHING & COMPARISON ===
            $table->boolean('retailer_exists')->default(false)->comment('Whether retailer_code found in tgu_ms_retailer');
            $table->json('changes_detected')->nullable()->comment('Array of field names that changed');
            $table->json('original_values')->nullable()->comment('Original values from SQL Server for comparison');
            $table->integer('changes_count')->default(0)->comment('Number of fields changed');
            
            // === STATUS & APPROVAL WORKFLOW ===
            $table->enum('import_status', ['pending', 'validated', 'approved', 'rejected', 'synced'])->default('pending')->index();
            $table->json('validation_errors')->nullable()->comment('Validation errors before approval');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('synced_at')->nullable()->comment('When data was synced to SQL Server');
            $table->foreignId('synced_by')->nullable()->constrained('users')->nullOnDelete();
            
            $table->timestamps();
            
            // === INDEXES ===
            $table->index(['import_batch_id', 'import_status'], 'idx_batch_status');
            $table->index('retailer_code', 'idx_retailer_code');
            $table->index('retailer_exists', 'idx_exists');
            $table->index('changes_count', 'idx_changes');
            $table->index('created_at', 'idx_created');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_imports');
    }
};
