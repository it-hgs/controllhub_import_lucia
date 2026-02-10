<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Vendor Sales Order Detail - Rejected
 * 
 * Menyimpan SKU yang ditolak/bermasalah untuk evaluasi dan tracking
 * 
 * @property int $id
 * @property int|null $vendor_sales_order_h_id
 * @property string $sales_order_number
 * @property string $stock_keeping_unit
 * @property string $rejection_type
 * @property string|null $rejection_reason
 * @property int|null $rejected_by
 * @property \Carbon\Carbon $rejected_at
 * @property string|null $retailer_code
 * @property string|null $retailer_name
 */
class VendorSalesOrderDRejected extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'vendor_sales_order_d_rejected';

    protected $fillable = [
        'vendor_sales_order_h_id',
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
        // Product Info
        'product_name_from_master',
        // Validation
        'is_sku_valid',
        'is_stock_available',
        'available_stock',
        'validation_message',
        // Duplicate Info
        'is_duplicate_sku_by_name',
        'suggested_correct_sku',
        // Rejection Info
        'rejection_type',
        'rejection_reason',
        'rejected_by',
        'rejected_at',
        // Retailer Info for Evaluation
        'retailer_code',
        'retailer_name',
        'area_code',
        'unit_bisnis',
    ];

    protected $casts = [
        'line_number' => 'integer',
        'unit_quantity' => 'decimal:3',
        'eaches_quantity' => 'decimal:3',
        'unit_price' => 'decimal:3',
        'gross_value' => 'decimal:3',
        'discount_percentage' => 'decimal:2',
        'line_net_value' => 'decimal:3',
        'available_stock' => 'decimal:3',
        'vendor_last_updated_at' => 'datetime',
        'is_sku_valid' => 'boolean',
        'is_stock_available' => 'boolean',
        'is_duplicate_sku_by_name' => 'boolean',
        'rejected_at' => 'datetime',
    ];

    /**
     * Relasi ke SO Header (optional)
     */
    public function header(): BelongsTo
    {
        return $this->belongsTo(VendorSalesOrderH::class, 'vendor_sales_order_h_id');
    }

    /**
     * Relasi ke User yang reject
     */
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'rejected_by');
    }

    /**
     * Scope: Filter by rejection type
     */
    public function scopeRejectionType($query, string $type)
    {
        return $query->where('rejection_type', $type);
    }

    /**
     * Scope: Filter by retailer
     */
    public function scopeRetailer($query, string $retailerCode)
    {
        return $query->where('retailer_code', $retailerCode);
    }

    /**
     * Scope: Filter by SKU
     */
    public function scopeSku($query, string $sku)
    {
        return $query->where('stock_keeping_unit', $sku);
    }

    /**
     * Scope: Recent rejections (last N days)
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('rejected_at', '>=', now()->subDays($days));
    }

    /**
     * Get rejection type label
     */
    public function getRejectionTypeLabel(): string
    {
        return match($this->rejection_type) {
            'invalid_sku' => 'SKU Tidak Valid',
            'stock_empty' => 'Stock Kosong',
            'duplicate_sku' => 'SKU Duplicate',
            'user_manual' => 'Manual Rejection',
            default => $this->rejection_type,
        };
    }

    /**
     * Get rejection type color for badge
     */
    public function getRejectionTypeColor(): string
    {
        return match($this->rejection_type) {
            'invalid_sku' => 'danger',
            'stock_empty' => 'warning',
            'duplicate_sku' => 'info',
            'user_manual' => 'gray',
            default => 'gray',
        };
    }
}
