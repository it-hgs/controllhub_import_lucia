<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Dome Lucia Import Draft Header
 * 
 * SQL Server table for storing imported SO data from Lucia vendor
 * before validation and sync to RCM.
 * 
 * Naming Convention: dome_{source}_{purpose}_{type}
 * - dome_   : DOME application namespace
 * - lucia_  : Data source (Lucia vendor)
 * - import_draft_ : Purpose (draft before sync)
 * - h       : Header
 * 
 * Flow: CSV → dome_lucia_import_draft_h → validation → TGU_tr_ordertake_sales_h
 * 
 * @property int $id
 * @property string $site_code
 * @property string $sales_order_number
 * @property string|null $type
 * @property string|null $auxiliary_number
 * @property string|null $company_code
 * @property string $retailer_code
 * @property \Carbon\Carbon|null $order_date
 * @property int $terms
 * @property decimal $net_value
 * @property bool $is_format_valid
 * @property bool|null $is_retailer_valid
 * @property bool|null $is_sku_valid
 * @property string $approval_status
 * @property string $sync_status
 * @property \Carbon\Carbon $import_timestamp
 * @property string $import_filename
 * @property string|null $import_folder
 * @property array|null $import_metadata
 */
class DomeLuciaImportDraftH extends Model
{
    use SoftDeletes;

    /**
     * SQL Server connection
     */
    protected $connection = 'sqlsrv_tgu';

    /**
     * Table name
     */
    protected $table = 'dome_lucia_import_draft_h';

    /**
     * Primary key
     */
    protected $primaryKey = 'id';

    /**
     * Auto-increment
     */
    public $incrementing = true;

    /**
     * Timestamps format for SQL Server
     */
    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';
    const DELETED_AT = 'deleted_at';

    protected $fillable = [
        // CSV Data
        'site_code',
        'sales_order_number',
        'type',
        'auxiliary_number',
        'company_code',
        'customer_purchase_order_number',
        'van_eod_number',
        'cashbill_number',
        'retailer_code',
        'sales_representative_code',
        'order_date',
        'terms',
        'payment_method',
        'remarks',
        'billing_retailer_code',
        'invoice_discount',
        'line_count',
        'net_value',
        'vendor_status',
        'vendor_last_updated_at',
        
        // RCM Area
        'rec_areacode',
        'rec_comcode',
        'preferred_unit_bisnis',
        
        // Validation Flags
        'is_format_valid',
        'is_retailer_valid',
        'is_terms_valid',
        'is_sku_valid',
        'is_stock_valid',
        'is_duplicate',
        'has_gantungan',
        'gantungan_amount',
        'available_stock',
        'total_qty_ordered',
        'is_stock_sufficient',
        'is_business_name_valid',
        'rcm_business_name',
        'valid_sku_count',
        'invalid_sku_count',
        'validation_message',
        'validated_at',
        
        // Invoice
        'invoice_status',
        'invoice_number',
        'invoice_date',
        'invoice_generated_at',
        
        // Approval
        'approval_status',
        'approved_by',
        'approved_at',
        'approval_notes',
        
        // Sync
        'sync_status',
        'synced_at',
        'sync_message',
        'sync_attempts',
        
        // Import Metadata
        'import_timestamp',
        'import_filename',
        'import_folder',
        'import_user_id',
        'import_user_name',
        'import_batch',
        'import_row_number',
        'import_file_size',
        'import_file_modified_at',
        'import_source_system',
        'import_metadata',
        
        // Deprecated SKU
        'has_deprecated_sku',
        'deprecated_sku_count',
        'deprecated_sku_details',
    ];

    protected $casts = [
        // Date/Time
        'order_date' => 'date',
        'vendor_last_updated_at' => 'datetime',
        'validated_at' => 'datetime',
        'invoice_date' => 'date',
        'invoice_generated_at' => 'datetime',
        'approved_at' => 'datetime',
        'synced_at' => 'datetime',
        'import_timestamp' => 'datetime',
        'import_file_modified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        
        // Integer
        'terms' => 'integer',
        'payment_method' => 'integer',
        'line_count' => 'integer',
        'available_stock' => 'integer',
        'total_qty_ordered' => 'integer',
        'valid_sku_count' => 'integer',
        'invalid_sku_count' => 'integer',
        'approved_by' => 'integer',
        'sync_attempts' => 'integer',
        'import_user_id' => 'integer',
        'import_row_number' => 'integer',
        'import_file_size' => 'integer',
        'deprecated_sku_count' => 'integer',
        
        // Decimal
        'invoice_discount' => 'decimal:2',
        'net_value' => 'decimal:2',
        'gantungan_amount' => 'decimal:2',
        
        // Boolean
        'is_format_valid' => 'boolean',
        'is_retailer_valid' => 'boolean',
        'is_terms_valid' => 'boolean',
        'is_sku_valid' => 'boolean',
        'is_stock_valid' => 'boolean',
        'is_duplicate' => 'boolean',
        'has_gantungan' => 'boolean',
        'is_stock_sufficient' => 'boolean',
        'is_business_name_valid' => 'boolean',
        'has_deprecated_sku' => 'boolean',
        
        // JSON
        'import_metadata' => 'array',
        'deprecated_sku_details' => 'array',
    ];

    protected $attributes = [
        'terms' => 0,
        'payment_method' => 0,
        'line_count' => 0,
        'net_value' => 0,
        'invoice_discount' => 0,
        'is_format_valid' => false,
        'is_duplicate' => false,
        'has_gantungan' => false,
        'gantungan_amount' => 0,
        'available_stock' => 0,
        'total_qty_ordered' => 0,
        'valid_sku_count' => 0,
        'invalid_sku_count' => 0,
        'sync_attempts' => 0,
        'has_deprecated_sku' => false,
        'deprecated_sku_count' => 0,
        'invoice_status' => 'PENDING',
        'approval_status' => 'PENDING',
        'sync_status' => 'PENDING',
        'import_source_system' => 'LUCIA',
    ];

    // ==================== RELATIONSHIPS ====================

    /**
     * Get all details for this header
     */
    public function details(): HasMany
    {
        return $this->hasMany(DomeLuciaImportDraftD::class, 'dome_lucia_import_draft_h_id');
    }

    // ==================== SCOPES ====================

    /**
     * Scope: Only format-valid records
     */
    public function scopeFormatValid($query)
    {
        return $query->where('is_format_valid', true);
    }

    /**
     * Scope: Pending validation
     */
    public function scopePendingValidation($query)
    {
        return $query->where('is_format_valid', true)
                     ->whereNull('validated_at');
    }

    /**
     * Scope: Ready for approval
     */
    public function scopeReadyForApproval($query)
    {
        return $query->where('is_retailer_valid', true)
                     ->where('is_sku_valid', true)
                     ->where('approval_status', 'PENDING');
    }

    /**
     * Scope: Pending sync
     */
    public function scopePendingSync($query)
    {
        return $query->where('approval_status', 'APPROVED')
                     ->where('sync_status', 'PENDING');
    }

    /**
     * Scope: Filter by import batch
     */
    public function scopeByBatch($query, string $batch)
    {
        return $query->where('import_batch', $batch);
    }

    /**
     * Scope: Filter by import filename
     */
    public function scopeByFilename($query, string $filename)
    {
        return $query->where('import_filename', $filename);
    }

    /**
     * Scope: Filter by import date
     */
    public function scopeImportedOn($query, $date)
    {
        return $query->whereDate('import_timestamp', $date);
    }

    /**
     * Scope: Filter by import date range
     */
    public function scopeImportedBetween($query, $startDate, $endDate)
    {
        return $query->whereBetween('import_timestamp', [$startDate, $endDate]);
    }

    // ==================== HELPERS ====================

    /**
     * Check if ready for sync to RCM
     */
    public function isReadyForSync(): bool
    {
        return $this->is_format_valid
            && $this->is_retailer_valid
            && $this->is_sku_valid
            && $this->approval_status === 'APPROVED'
            && $this->sync_status === 'PENDING';
    }

    /**
     * Check if all validations passed
     */
    public function isFullyValidated(): bool
    {
        return $this->is_format_valid
            && $this->is_retailer_valid !== null
            && $this->is_sku_valid !== null
            && $this->validated_at !== null;
    }

    /**
     * Get validation summary
     */
    public function getValidationSummary(): array
    {
        return [
            'format_valid' => $this->is_format_valid,
            'retailer_valid' => $this->is_retailer_valid,
            'terms_valid' => $this->is_terms_valid,
            'sku_valid' => $this->is_sku_valid,
            'stock_valid' => $this->is_stock_valid,
            'is_duplicate' => $this->is_duplicate,
            'has_gantungan' => $this->has_gantungan,
            'valid_sku_count' => $this->valid_sku_count,
            'invalid_sku_count' => $this->invalid_sku_count,
            'message' => $this->validation_message,
        ];
    }

    /**
     * Get import metadata summary
     */
    public function getImportInfo(): array
    {
        return [
            'timestamp' => $this->import_timestamp?->format('Y-m-d H:i:s'),
            'filename' => $this->import_filename,
            'folder' => $this->import_folder,
            'user' => $this->import_user_name,
            'batch' => $this->import_batch,
            'row_number' => $this->import_row_number,
            'file_size' => $this->import_file_size,
            'source_system' => $this->import_source_system,
            'metadata' => $this->import_metadata,
        ];
    }
}
