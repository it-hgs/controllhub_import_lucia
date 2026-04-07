<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dome Lucia Import Draft Detail
 * 
 * SQL Server table for storing imported SO detail items from Lucia vendor
 * before validation and sync to RCM.
 * 
 * Naming Convention: dome_{source}_{purpose}_{type}
 * - dome_   : DOME application namespace
 * - lucia_  : Data source (Lucia vendor)
 * - import_draft_ : Purpose (draft before sync)
 * - d       : Detail
 * 
 * Flow: CSV → dome_lucia_import_draft_d → validation → TGU_tr_ordertake_prod_d
 * 
 * @property int $id
 * @property int $dome_lucia_import_draft_h_id
 * @property string $site_code
 * @property string $sales_order_number
 * @property int $line_number
 * @property string $stock_keeping_unit
 * @property decimal $unit_quantity
 * @property decimal $unit_price
 * @property decimal $line_net_value
 * @property bool|null $is_sku_valid
 * @property \Carbon\Carbon $import_timestamp
 * @property string $import_filename
 * @property string|null $import_folder
 * @property array|null $import_metadata
 */
class DomeLuciaImportDraftD extends Model
{
    use SoftDeletes;

    /**
     * SQL Server connection
     */
    protected $connection = 'sqlsrv_tgu';

    /**
     * Table name
     */
    protected $table = 'dome_lucia_import_draft_d';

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
        // Foreign Key
        'dome_lucia_import_draft_h_id',
        
        // CSV Data
        'site_code',
        'sales_order_number',
        'type',
        'line_number',
        'stock_keeping_unit',
        'unit_quantity',
        'unit',
        'eaches_quantity',
        'unit_price',
        'gross_value',
        'discount_percentage',
        'line_net_value',
        'vendor_last_updated_at',
        
        // Validation
        'is_sku_valid',
        'is_stock_available',
        'available_stock',
        'validation_message',
        
        // Deprecated SKU
        'is_deprecated_sku',
        'replacement_sku',
        'deprecated_sku_message',
        
        // SKU Change Tracking
        'original_sku',
        'sku_change_note',
        'sku_changed_at',
        'sku_changed_by',
        
        // Import Metadata
        'import_timestamp',
        'import_filename',
        'import_folder',
        'import_batch',
        'import_row_number',
        'import_metadata',
    ];

    protected $casts = [
        // Date/Time
        'vendor_last_updated_at' => 'datetime',
        'sku_changed_at' => 'datetime',
        'import_timestamp' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        
        // Integer
        'dome_lucia_import_draft_h_id' => 'integer',
        'line_number' => 'integer',
        'sku_changed_by' => 'integer',
        'import_row_number' => 'integer',
        
        // Decimal
        'unit_quantity' => 'decimal:3',
        'eaches_quantity' => 'decimal:3',
        'unit_price' => 'decimal:3',
        'gross_value' => 'decimal:3',
        'discount_percentage' => 'decimal:2',
        'line_net_value' => 'decimal:3',
        'available_stock' => 'decimal:3',
        
        // Boolean
        'is_sku_valid' => 'boolean',
        'is_stock_available' => 'boolean',
        'is_deprecated_sku' => 'boolean',
        
        // JSON
        'import_metadata' => 'array',
    ];

    protected $attributes = [
        'line_number' => 0,
        'unit_quantity' => 0,
        'eaches_quantity' => 0,
        'unit_price' => 0,
        'gross_value' => 0,
        'discount_percentage' => 0,
        'line_net_value' => 0,
        'available_stock' => 0,
        'is_deprecated_sku' => false,
    ];

    // ==================== RELATIONSHIPS ====================

    /**
     * Get the header for this detail
     */
    public function header(): BelongsTo
    {
        return $this->belongsTo(DomeLuciaImportDraftH::class, 'dome_lucia_import_draft_h_id');
    }

    // ==================== SCOPES ====================

    /**
     * Scope: Only SKU-valid records
     */
    public function scopeValidSku($query)
    {
        return $query->where('is_sku_valid', true);
    }

    /**
     * Scope: Only invalid SKU records
     */
    public function scopeInvalidSku($query)
    {
        return $query->where('is_sku_valid', false);
    }

    /**
     * Scope: Only deprecated SKU records
     */
    public function scopeDeprecatedSku($query)
    {
        return $query->where('is_deprecated_sku', true);
    }

    /**
     * Scope: Filter by import batch
     */
    public function scopeByBatch($query, string $batch)
    {
        return $query->where('import_batch', $batch);
    }

    /**
     * Scope: Filter by SKU
     */
    public function scopeBySku($query, string $sku)
    {
        return $query->where('stock_keeping_unit', $sku);
    }

    /**
     * Scope: Filter by header ID
     */
    public function scopeForHeader($query, int $headerId)
    {
        return $query->where('dome_lucia_import_draft_h_id', $headerId);
    }

    // ==================== HELPERS ====================

    /**
     * Check if SKU needs replacement
     */
    public function needsSkuReplacement(): bool
    {
        return $this->is_deprecated_sku && !empty($this->replacement_sku);
    }

    /**
     * Get validation info
     */
    public function getValidationInfo(): array
    {
        return [
            'sku' => $this->stock_keeping_unit,
            'is_valid' => $this->is_sku_valid,
            'is_deprecated' => $this->is_deprecated_sku,
            'replacement_sku' => $this->replacement_sku,
            'available_stock' => $this->available_stock,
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
            'batch' => $this->import_batch,
            'row_number' => $this->import_row_number,
            'metadata' => $this->import_metadata,
        ];
    }

    /**
     * Calculate line total
     */
    public function calculateLineTotal(): float
    {
        $gross = $this->unit_quantity * $this->unit_price;
        $discount = $gross * ($this->discount_percentage / 100);
        return $gross - $discount;
    }
}
