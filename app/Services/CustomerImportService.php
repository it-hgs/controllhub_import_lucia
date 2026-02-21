<?php

namespace App\Services;

use App\Models\CustomerImport;
use App\Models\CustomerSyncLog;
use App\Models\SqlServer\Retailer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CustomerImportService
{
    /**
     * Fields to compare for changes detection
     * (Match tgu_ms_retailer structure)
     */
    protected array $comparableFields = [
        // Basic Info
        'business_name',
        'sales_attribute',
        'latitude',
        'longitude',
        'credit_limit',
        'telephone',
        'mobile',
        'email',
        'fax',
        'contact_person',
        
        // Primary Address
        'address_line1',
        'address_line2',
        'address_line3',
        'city',
        'postcode',
        'state',
        'district',
        'sub_district',
        'village',
        'country',
        
        // Alternative Address 2
        'retailer_address_address_line1_2',
        'retailer_address_address_line2_2',
        'retailer_address_address_line3_2',
        'retailer_address_district_2',
        'retailer_address_sub_district_2',
        'retailer_address_village_2',
        'retailer_address_city_2',
        'retailer_address_postcode_2',
        'retailer_address_state_2',
        'retailer_address_contact_person_2',
        
        // Tax Information
        'company_tax_identifier',
        'retailer_tax_identifier',
        'tax_registration_date',
        'tax_name',
        'customer_tax_name',
        'customer_tax_address_line1',
        'customer_tax_address_line2',
        'customer_tax_address_line3',
        'customer_tax_district',
        'customer_tax_sub_district',
        'customer_tax_postcode',
        'customer_tax_city',
        'customer_tax_state',
        'customer_tax_country',
        'customer_tax_area',
        'customer_tax_contact_person',
        
        // Additional
        'Branch',
        'special_retail',
        'status',
    ];

    /**
     * Parse CSV and create import records
     * 
     * @param string $filePath Path to CSV file
     * @param string $source Source identifier (lucia, manual, etc)
     * @param int $userId User who initiated import
     * @return array ['batch_id' => string, 'total' => int, 'new' => int, 'updates' => int]
     */
    public function parseAndStage(string $filePath, string $source, int $userId): array
    {
        $batchId = $this->generateBatchId($source);
        $rows = $this->parseCsv($filePath);
        
        $total = 0;
        $newCount = 0;
        $updateCount = 0;

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                // Match with SQL Server retailer
                $existingRetailer = $this->findRetailer($row['retailer_code']);
                
                // Detect changes
                $changes = $existingRetailer 
                    ? $this->detectChanges($existingRetailer, $row) 
                    : [];
                
                // Create import record
                CustomerImport::create([
                    'import_batch_id' => $batchId,
                    'source' => $source,
                    'retailer_code' => $row['retailer_code'],
                    
                    // All fields from CSV
                    ...$row,
                    
                    // Matching results
                    'retailer_exists' => $existingRetailer !== null,
                    'changes_detected' => $changes,
                    'changes_count' => count($changes),
                    
                    // Initial status
                    'import_status' => 'pending',
                ]);

                $total++;
                if ($existingRetailer) {
                    $updateCount++;
                } else {
                    $newCount++;
                }
            }

            DB::commit();

            Log::info("Customer import staged", [
                'batch_id' => $batchId,
                'total' => $total,
                'new' => $newCount,
                'updates' => $updateCount,
                'user_id' => $userId,
            ]);

            return [
                'batch_id' => $batchId,
                'total' => $total,
                'new' => $newCount,
                'updates' => $updateCount,
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Customer import failed", [
                'batch_id' => $batchId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Validate import batch before approval
     * 
     * @param string $batchId
     * @return array ['valid' => int, 'invalid' => int, 'errors' => array]
     */
    public function validateBatch(string $batchId): array
    {
        $imports = CustomerImport::byBatch($batchId)->get();
        
        $validCount = 0;
        $invalidCount = 0;
        $errors = [];

        foreach ($imports as $import) {
            $validationErrors = $this->validateImport($import);
            
            if (empty($validationErrors)) {
                $validCount++;
                $import->update([
                    'import_status' => 'validated',
                    'validation_errors' => null,
                ]);
            } else {
                $invalidCount++;
                $import->update([
                    'validation_errors' => $validationErrors,
                ]);
                $errors[$import->id] = $validationErrors;
            }
        }

        return [
            'valid' => $validCount,
            'invalid' => $invalidCount,
            'errors' => $errors,
        ];
    }

    /**
     * Approve and sync import to SQL Server
     * 
     * @param int $importId
     * @param int $userId
     * @return bool
     */
    public function approveAndSync(int $importId, int $userId): bool
    {
        $import = CustomerImport::findOrFail($importId);

        DB::beginTransaction();
        try {
            // Mark as approved
            $import->approve($userId);

            // Sync to SQL Server
            $this->syncToSqlServer($import);

            // Mark as synced
            $import->markAsSynced($userId);

            // Create sync log
            $this->createSyncLog($import, $userId);

            DB::commit();

            Log::info("Customer import synced to SQL Server", [
                'import_id' => $importId,
                'retailer_code' => $import->retailer_code,
                'user_id' => $userId,
            ]);

            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error("Failed to sync customer import", [
                'import_id' => $importId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Bulk approve and sync imports
     * 
     * @param array $importIds
     * @param int $userId
     * @return array ['success' => int, 'failed' => int, 'errors' => array]
     */
    public function bulkApproveAndSync(array $importIds, int $userId): array
    {
        $successCount = 0;
        $failedCount = 0;
        $errors = [];

        foreach ($importIds as $importId) {
            try {
                $this->approveAndSync($importId, $userId);
                $successCount++;
            } catch (\Exception $e) {
                $failedCount++;
                $errors[$importId] = $e->getMessage();
            }
        }

        return [
            'success' => $successCount,
            'failed' => $failedCount,
            'errors' => $errors,
        ];
    }

    /**
     * Reject import
     * 
     * @param int $importId
     * @param int $userId
     * @param string $reason
     * @return bool
     */
    public function rejectImport(int $importId, int $userId, string $reason): bool
    {
        $import = CustomerImport::findOrFail($importId);
        $import->reject($userId, $reason);

        Log::info("Customer import rejected", [
            'import_id' => $importId,
            'retailer_code' => $import->retailer_code,
            'reason' => $reason,
            'user_id' => $userId,
        ]);

        return true;
    }

    // ========================================
    // PROTECTED HELPER METHODS
    // ========================================

    /**
     * Generate batch ID
     */
    protected function generateBatchId(string $source): string
    {
        return strtoupper($source) . '-' . now()->format('Ymd-His') . '-' . Str::random(4);
    }

    /**
     * Parse CSV file
     * 
     * @param string $filePath
     * @return array
     */
    protected function parseCsv(string $filePath): array
    {
        $rows = [];
        $handle = fopen($filePath, 'r');
        
        // Read header
        $header = fgetcsv($handle);
        
        // Read data rows
        while (($data = fgetcsv($handle)) !== false) {
            $row = array_combine($header, $data);
            
            // Clean and transform data
            $rows[] = $this->transformRow($row);
        }
        
        fclose($handle);
        
        return $rows;
    }

    /**
     * Transform CSV row to database structure
     */
    protected function transformRow(array $row): array
    {
        return [
            'retailer_code' => trim($row['retailer_code'] ?? ''),
            'business_name' => trim($row['business_name'] ?? ''),
            'sales_attribute' => trim($row['sales_attribute'] ?? ''),
            'latitude' => !empty($row['latitude']) ? (float) $row['latitude'] : null,
            'longitude' => !empty($row['longitude']) ? (float) $row['longitude'] : null,
            'credit_limit' => !empty($row['credit_limit']) ? (float) $row['credit_limit'] : null,
            'telephone' => trim($row['telephone'] ?? ''),
            'mobile' => trim($row['mobile'] ?? ''),
            'email' => trim($row['email'] ?? ''),
            'fax' => trim($row['fax'] ?? ''),
            'contact_person' => trim($row['contact_person'] ?? ''),
            
            // Primary Address
            'address_line1' => trim($row['address_line1'] ?? ''),
            'address_line2' => trim($row['address_line2'] ?? ''),
            'address_line3' => trim($row['address_line3'] ?? ''),
            'city' => trim($row['city'] ?? ''),
            'postcode' => trim($row['postcode'] ?? ''),
            'state' => trim($row['state'] ?? ''),
            'district' => trim($row['district'] ?? ''),
            'sub_district' => trim($row['sub_district'] ?? ''),
            'village' => trim($row['village'] ?? ''),
            'country' => trim($row['country'] ?? 'Indonesia'),
            
            // Alternative Address 2
            'retailer_address_address_line1_2' => trim($row['retailer_address_address_line1_2'] ?? ''),
            'retailer_address_address_line2_2' => trim($row['retailer_address_address_line2_2'] ?? ''),
            'retailer_address_address_line3_2' => trim($row['retailer_address_address_line3_2'] ?? ''),
            'retailer_address_district_2' => trim($row['retailer_address_district_2'] ?? ''),
            'retailer_address_sub_district_2' => trim($row['retailer_address_sub_district_2'] ?? ''),
            'retailer_address_village_2' => trim($row['retailer_address_village_2'] ?? ''),
            'retailer_address_city_2' => trim($row['retailer_address_city_2'] ?? ''),
            'retailer_address_postcode_2' => trim($row['retailer_address_postcode_2'] ?? ''),
            'retailer_address_state_2' => trim($row['retailer_address_state_2'] ?? ''),
            'retailer_address_contact_person_2' => trim($row['retailer_address_contact_person_2'] ?? ''),
            
            // Tax Information
            'company_tax_identifier' => trim($row['company_tax_identifier'] ?? ''),
            'retailer_tax_identifier' => trim($row['retailer_tax_identifier'] ?? ''),
            'tax_registration_date' => !empty($row['tax_registration_date']) ? $row['tax_registration_date'] : null,
            'tax_name' => trim($row['tax_name'] ?? ''),
            'customer_tax_name' => trim($row['customer_tax_name'] ?? ''),
            'customer_tax_address_line1' => trim($row['customer_tax_address_line1'] ?? ''),
            'customer_tax_address_line2' => trim($row['customer_tax_address_line2'] ?? ''),
            'customer_tax_address_line3' => trim($row['customer_tax_address_line3'] ?? ''),
            'customer_tax_district' => trim($row['customer_tax_district'] ?? ''),
            'customer_tax_sub_district' => trim($row['customer_tax_sub_district'] ?? ''),
            'customer_tax_postcode' => trim($row['customer_tax_postcode'] ?? ''),
            'customer_tax_city' => trim($row['customer_tax_city'] ?? ''),
            'customer_tax_state' => trim($row['customer_tax_state'] ?? ''),
            'customer_tax_country' => trim($row['customer_tax_country'] ?? ''),
            'customer_tax_area' => trim($row['customer_tax_area'] ?? ''),
            'customer_tax_contact_person' => trim($row['customer_tax_contact_person'] ?? ''),
            
            // Additional
            'Branch' => trim($row['Branch'] ?? ''),
            'special_retail' => !empty($row['special_retail']) && in_array(strtolower($row['special_retail']), ['1', 'true', 'yes']),
            'status' => trim($row['status'] ?? ''),
        ];
    }

    /**
     * Find retailer in SQL Server by code
     */
    protected function findRetailer(string $code): ?Retailer
    {
        return Retailer::where('code', $code)->first();
    }

    /**
     * Detect changes between existing and new data
     * 
     * @param Retailer $existing
     * @param array $newData
     * @return array ['field_name' => ['old' => value, 'new' => value]]
     */
    protected function detectChanges(Retailer $existing, array $newData): array
    {
        $changes = [];

        foreach ($this->comparableFields as $field) {
            $oldValue = $existing->{$field};
            $newValue = $newData[$field] ?? null;

            // Normalize for comparison
            $oldValue = $this->normalizeValue($oldValue);
            $newValue = $this->normalizeValue($newValue);

            // Check if different
            if ($oldValue !== $newValue) {
                $changes[$field] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                ];
            }
        }

        return $changes;
    }

    /**
     * Normalize value for comparison
     */
    protected function normalizeValue($value)
    {
        if (is_null($value)) {
            return null;
        }

        if (is_string($value)) {
            return trim($value) === '' ? null : trim($value);
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        if (is_bool($value)) {
            return $value;
        }

        return $value;
    }

    /**
     * Validate single import record
     * 
     * @return array Validation errors
     */
    protected function validateImport(CustomerImport $import): array
    {
        $errors = [];

        // Required fields
        if (empty($import->retailer_code)) {
            $errors[] = 'Retailer code is required';
        }

        if (empty($import->business_name)) {
            $errors[] = 'Business name is required';
        }

        // For new retailers, more validation
        if (!$import->retailer_exists) {
            if (empty($import->address_line1)) {
                $errors[] = 'Address is required for new retailers';
            }

            if (empty($import->city)) {
                $errors[] = 'City is required for new retailers';
            }
        }

        // Validate email format
        if (!empty($import->email) && !filter_var($import->email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format';
        }

        // Validate credit limit
        if (!is_null($import->credit_limit) && $import->credit_limit < 0) {
            $errors[] = 'Credit limit cannot be negative';
        }

        return $errors;
    }

    /**
     * Sync import data to SQL Server
     */
    protected function syncToSqlServer(CustomerImport $import): void
    {
        $data = [];

        // Map all fields from import to SQL Server structure
        foreach ($this->comparableFields as $field) {
            $data[$field] = $import->{$field};
        }

        // Add audit fields
        $data['rec_userupdate'] = auth()->user()->name ?? 'System';
        $data['rec_dateupdate'] = now();

        if ($import->retailer_exists) {
            // UPDATE existing retailer
            Retailer::where('code', $import->retailer_code)->update($data);
        } else {
            // CREATE new retailer
            $data['code'] = $import->retailer_code;
            $data['rec_usercreated'] = auth()->user()->name ?? 'System';
            $data['rec_datecreated'] = now();
            $data['rec_status'] = 'A'; // Active

            Retailer::create($data);
        }
    }

    /**
     * Create sync log entries for each changed field
     */
    protected function createSyncLog(CustomerImport $import, int $userId): void
    {
        $changedFields = $import->changes_detected ?? [];
        $originalValues = $import->original_values ?? [];
        
        // For new retailers (no existing record)
        if (!$import->retailer_exists) {
            CustomerSyncLog::create([
                'retailer_code' => $import->retailer_code,
                'import_id' => $import->id,
                'action' => 'created',
                'source' => $import->source ?? 'csv',
                'field_name' => null,
                'old_value' => null,
                'new_value' => $import->retailer_code,
                'changed_by' => $userId,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'notes' => "New retailer created: {$import->business_name}",
            ]);
            return;
        }
        
        // For updates - log each changed field
        if (!empty($changedFields)) {
            foreach ($changedFields as $field) {
                CustomerSyncLog::create([
                    'retailer_code' => $import->retailer_code,
                    'import_id' => $import->id,
                    'action' => 'updated',
                    'source' => $import->source ?? 'csv',
                    'field_name' => $field,
                    'old_value' => $originalValues[$field] ?? null,
                    'new_value' => $import->{$field},
                    'changed_by' => $userId,
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'notes' => "Synced from import batch: {$import->import_batch_id}",
                ]);
            }
        }
    }
}
