<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CustomerImport extends Model
{
    use HasFactory;

    protected $fillable = [
        // Batch & Source
        'import_batch_id',
        'source',
        
        // Retailer Code (Matching Key)
        'retailer_code',
        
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
        
        // Additional Info
        'Branch',
        'special_retail',
        'sales_area',
        'status',
        
        // Matching & Comparison
        'retailer_exists',
        'changes_detected',
        'original_values',
        'changes_count',
        
        // Approval Workflow
        'import_status',
        'validation_errors',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'synced_at',
        'synced_by',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'credit_limit' => 'decimal:2',
        'special_retail' => 'boolean',
        'retailer_exists' => 'boolean',
        'changes_detected' => 'array',
        'original_values' => 'array',
        'validation_errors' => 'array',
        'changes_count' => 'integer',
        'tax_registration_date' => 'date',
        'approved_at' => 'datetime',
        'synced_at' => 'datetime',
    ];

    /**
     * Get the user who approved this import
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the user who synced this import
     */
    public function syncer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'synced_by');
    }

    /**
     * Get sync logs created from this import
     */
    public function syncLogs(): HasMany
    {
        return $this->hasMany(CustomerSyncLog::class, 'import_id');
    }

    /**
     * Scope: By batch
     */
    public function scopeByBatch($query, string $batchId)
    {
        return $query->where('import_batch_id', $batchId);
    }

    /**
     * Scope: Pending imports
     */
    public function scopePending($query)
    {
        return $query->where('import_status', 'pending');
    }

    /**
     * Scope: Validated imports
     */
    public function scopeValidated($query)
    {
        return $query->where('import_status', 'validated');
    }

    /**
     * Scope: Approved imports
     */
    public function scopeApproved($query)
    {
        return $query->where('import_status', 'approved');
    }

    /**
     * Scope: Rejected imports
     */
    public function scopeRejected($query)
    {
        return $query->where('import_status', 'rejected');
    }

    /**
     * Scope: Synced to SQL Server
     */
    public function scopeSynced($query)
    {
        return $query->where('import_status', 'synced');
    }

    /**
     * Scope: New retailers (not exists in SQL Server)
     */
    public function scopeNewRetailers($query)
    {
        return $query->where('retailer_exists', false);
    }

    /**
     * Scope: Updates (exists in SQL Server)
     */
    public function scopeUpdates($query)
    {
        return $query->where('retailer_exists', true);
    }

    /**
     * Scope: Has field changes (different from SQL Server data)
     */
    public function scopeHasFieldChanges($query)
    {
        return $query->where('changes_count', '>', 0);
    }

    /**
     * Scope: No field changes (identical to SQL Server data)
     */
    public function scopeNoFieldChanges($query)
    {
        return $query->where('changes_count', 0);
    }

    /**
     * Check if this is a new retailer (not exists in SQL Server)
     */
    public function isNewRetailer(): bool
    {
        return ! $this->retailer_exists;
    }

    /**
     * Check if this is an update to existing retailer
     */
    public function isUpdate(): bool
    {
        return $this->retailer_exists;
    }

    /**
     * Check if has field changes detected (different from Laravel's hasChanges for tracking attributes)
     */
    public function hasFieldChanges(): bool
    {
        return $this->changes_count > 0;
    }

    /**
     * Check if has validation errors
     */
    public function hasValidationErrors(): bool
    {
        return ! empty($this->validation_errors);
    }

    /**
     * Get status badge color
     */
    public function getStatusColorAttribute(): string
    {
        return match ($this->import_status) {
            'pending' => 'gray',
            'validated' => 'info',
            'approved' => 'warning',
            'synced' => 'success',
            'rejected' => 'danger',
            default => 'gray',
        };
    }

    /**
     * Get status label
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->import_status) {
            'pending' => 'Pending Validation',
            'validated' => 'Validated',
            'approved' => 'Approved (Waiting Sync)',
            'synced' => 'Synced to SQL Server',
            'rejected' => 'Rejected',
            default => 'Unknown',
        };
    }

    /**
     * Get formatted changes summary
     */
    public function getChangesSummaryAttribute(): string
    {
        if ($this->changes_count === 0) {
            return 'No changes detected';
        }

        return "{$this->changes_count} field(s) will be updated";
    }

    /**
     * Approve this import
     */
    public function approve(int $userId): void
    {
        $this->update([
            'import_status' => 'approved',
            'approved_by' => $userId,
            'approved_at' => now(),
        ]);
    }

    /**
     * Reject this import
     */
    public function reject(int $userId, string $reason): void
    {
        $this->update([
            'import_status' => 'rejected',
            'approved_by' => $userId,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * Mark as synced to SQL Server
     */
    public function markAsSynced(int $userId): void
    {
        $this->update([
            'import_status' => 'synced',
            'synced_by' => $userId,
            'synced_at' => now(),
        ]);
    }
}
