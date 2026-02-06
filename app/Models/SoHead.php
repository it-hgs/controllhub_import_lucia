<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Contracts\Activity;

class SoHead extends Model
{
    use SoftDeletes, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('so_head');
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $props = optional($activity)->properties?->toArray() ?? [];
        $props = array_merge($props, [
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
        $activity->properties = collect($props);
    }

    protected $table = 'so_heads';

    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'user_id',
        'import_batch',
        'so_date',
        'so_number',
        'retailer_code',
        'business_name',
        'cat1',
        'cat2',
        'route',
        'name',
        'sr_code',
        'sr_name',
        'product_business_group',
        'principal_stock_keeping_unit',
        'description',
        'order_quantity',
        'order_amt',
        'confirmed_quantity',
        'confirmed_amt',
        'picked_quantity',
        'picked_amt',
        'packed_quantity',
        'packed_amt',
        'delivered_quantity',
        'invoice_amt',
        'sales_before_tax_amt',
        'tax_amt',
        'category',
        'invoice_discount',
        'so_status',
        'upload_status',
        'uploaded_at',
        'upload_message',
        'is_retailer_valid',
        'is_business_name_valid',
        'is_sku_valid',
        'is_special_retailer',
        'available_stock',
        // =====================================================
        // KOLOM STOCK PER UNIT BISNIS (DISABLED - tidak digunakan)
        // Sekarang hanya pakai available_stock dari temp_stock_sku
        // Uncomment jika butuh tracking stock per unit bisnis
        // =====================================================
        // 'stock_heinz',
        // 'stock_heinz_project',
        // 'stock_multi',
        // 'stock_trading',
        // 'stock_dai',
        // 'stock_japfa',
        // 'stock_unilever',
        // 'stock_gain_yum',
        // 'stock_bukamart',
        // 'stock_mitra_bukalapak',
        // 'stock_by_unit_bisnis',
        // =====================================================
        // TETAP AKTIF: preferred_unit_bisnis dibutuhkan untuk sync ke RCM
        'preferred_unit_bisnis',
        'payment_method', // Cash atau Credit dari master toko
        'rec_areacode',
        'rec_comcode',
        // Approval columns
        'approval_status',
        'so_approval_id',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'so_date' => 'date',
        'uploaded_at' => 'datetime',
        'approved_at' => 'datetime',

        'order_quantity' => 'integer',
        'confirmed_quantity' => 'integer',
        'picked_quantity' => 'integer',
        'packed_quantity' => 'integer',
        'delivered_quantity' => 'integer',

        'order_amt' => 'decimal:3',
        'confirmed_amt' => 'decimal:3',
        'picked_amt' => 'decimal:3',
        'packed_amt' => 'decimal:3',
        'invoice_amt' => 'decimal:3',
        'sales_before_tax_amt' => 'decimal:3',
        'tax_amt' => 'decimal:3',
        'invoice_discount' => 'decimal:3',

        'is_retailer_valid' => 'boolean',
        'is_sku_valid' => 'boolean',
        
        'stock_by_unit_bisnis' => 'array',
    ];

    /**
     * Unit Bisnis yang aktif untuk tracking stock
     * (Masih digunakan untuk referensi, tapi kolom individual di-disable)
     */
    public const UNIT_BISNIS_LIST = [
        'HEINZ' => 'Heinz',
        'HEINZ PROJECT' => 'Heinz Project',
        'MULTI' => 'Multi',
        'TRADING' => 'Trading',
        'DAI' => 'DAI',
        'JAPFA' => 'Japfa',
        'UNILEVER' => 'Unilever',
        'GAIN YUM' => 'Gain Yum',
        'BUKAMART' => 'BukaMart',
        'MITRA BUKALAPAK' => 'Mitra Bukalapak',
    ];

    // =====================================================
    // DISABLED: Stock per Unit Bisnis tidak lagi digunakan
    // Sekarang hanya pakai available_stock dari temp_stock_sku
    // =====================================================
    /*
    public const UNIT_BISNIS_COLUMN_MAP = [
        'HEINZ' => 'stock_heinz',
        'HEINZ PROJECT' => 'stock_heinz_project',
        'MULTI' => 'stock_multi',
        'TRADING' => 'stock_trading',
        'DAI' => 'stock_dai',
        'JAPFA' => 'stock_japfa',
        'UNILEVER' => 'stock_unilever',
        'GAIN YUM' => 'stock_gain_yum',
        'BUKAMART' => 'stock_bukamart',
        'MITRA BUKALAPAK' => 'stock_mitra_bukalapak',
    ];

    public function getStockForUnitBisnis(string $unitBisnis): ?int
    {
        $key = strtoupper($unitBisnis);
        $column = self::UNIT_BISNIS_COLUMN_MAP[$key] ?? null;
        
        if ($column && isset($this->{$column})) {
            return $this->{$column};
        }
        
        $stockData = $this->stock_by_unit_bisnis ?? [];
        return $stockData[$key] ?? null;
    }

    public function getBestUnitBisnis(): ?string
    {
        $priority = ['HEINZ PROJECT', 'HEINZ', 'MULTI', 'TRADING', 'DAI', 'JAPFA', 'UNILEVER', 'GAIN YUM', 'BUKAMART', 'MITRA BUKALAPAK'];
        
        foreach ($priority as $ub) {
            $stock = $this->getStockForUnitBisnis($ub);
            if ($stock !== null && $stock > 0) {
                return self::UNIT_BISNIS_LIST[$ub] ?? $ub;
            }
        }
        
        return null;
    }
    */
    // =====================================================

    /**
     * Relationship to User
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * Relationship to SoApproval (jika SO membutuhkan approval)
     */
    public function soApproval()
    {
        return $this->belongsTo(\App\Models\SoApproval::class);
    }

    /**
     * Relationship to User yang approve/reject
     */
    public function approver()
    {
        return $this->belongsTo(\App\Models\User::class, 'approved_by');
    }

    /**
     * Scope untuk filter by upload status
     */
    public function scopePending($query)
    {
        return $query->where('upload_status', 'pending');
    }

    public function scopeSent($query)
    {
        return $query->where('upload_status', 'sent');
    }

    public function scopeFailed($query)
    {
        return $query->where('upload_status', 'failed');
    }

    // Approval Status Constants
    public const APPROVAL_PENDING = 'pending';
    public const APPROVAL_SENT = 'sent';
    public const APPROVAL_PENDING_APPROVAL = 'pending_approval';
    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_REJECTED = 'rejected';

    /**
     * Scope untuk filter by approval status
     */
    public function scopeApprovalPending($query)
    {
        return $query->where('approval_status', self::APPROVAL_PENDING);
    }

    public function scopeNeedsApproval($query)
    {
        return $query->where('approval_status', self::APPROVAL_PENDING_APPROVAL);
    }

    public function scopeApproved($query)
    {
        return $query->where('approval_status', self::APPROVAL_APPROVED);
    }

    public function scopeRejected($query)
    {
        return $query->where('approval_status', self::APPROVAL_REJECTED);
    }

    /**
     * Check if SO needs approval (over credit limit)
     */
    public function needsApproval(): bool
    {
        return $this->approval_status === self::APPROVAL_PENDING_APPROVAL;
    }

    /**
     * Check if SO is approved
     */
    public function isApproved(): bool
    {
        return $this->approval_status === self::APPROVAL_APPROVED;
    }

    /**
     * Check if SO is rejected
     */
    public function isRejected(): bool
    {
        return $this->approval_status === self::APPROVAL_REJECTED;
    }
}
