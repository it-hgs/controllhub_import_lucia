<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Vendor Sales Order Header
 * 
 * Jalur baru: CSV Vendor → Validasi → Invoice → Approval → Sync
 * 
 * @property int $id
 * @property int $user_id
 * @property string $site_code
 * @property string $sales_order_number
 * @property string|null $type
 * @property string|null $auxiliary_number
 * @property string|null $company_code
 * @property string $retailer_code
 * @property string|null $sales_representative_code
 * @property \Carbon\Carbon|null $order_date
 * @property int $terms
 * @property decimal $net_value
 * @property string|null $vendor_status
 * @property bool|null $is_retailer_valid
 * @property bool|null $is_terms_valid
 * @property bool|null $is_sku_valid
 * @property bool|null $is_stock_valid
 * @property string $invoice_status
 * @property string|null $invoice_number
 * @property string $approval_status
 * @property string $sync_status
 */
class VendorSalesOrderH extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'vendor_sales_order_h';

    protected $fillable = [
        'user_id',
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
        'payment_method', // 0=Cash, 1=Credit
        'remarks',
        'billing_retailer_code',
        'invoice_discount',
        'line_count',
        'net_value',
        'vendor_status',
        'vendor_last_updated_at',
        // RCM Area (seperti di so_heads)
        'rec_areacode',
        'rec_comcode',
        'preferred_unit_bisnis', // Unit bisnis (Heinz, Kraft, etc)
        // Validation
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
        // Upload
        'upload_batch',
        'import_filename',
        'uploaded_at',
        // Deprecated SKU (dari master SKU Replacement)
        'has_deprecated_sku',
        'deprecated_sku_count',
        'deprecated_sku_details',
    ];

    protected $casts = [
        'order_date' => 'date',
        'terms' => 'integer',
        'invoice_discount' => 'decimal:2',
        'line_count' => 'integer',
        'net_value' => 'decimal:2',
        'vendor_last_updated_at' => 'datetime',
        // Validation
        'is_retailer_valid' => 'boolean',
        'is_terms_valid' => 'boolean',
        'is_sku_valid' => 'boolean',
        'is_stock_valid' => 'boolean',
        'is_duplicate' => 'boolean',
        'has_gantungan' => 'boolean',
        'gantungan_amount' => 'decimal:2',
        'available_stock' => 'integer',
        'total_qty_ordered' => 'integer',
        'is_stock_sufficient' => 'boolean',
        'is_business_name_valid' => 'boolean',
        'valid_sku_count' => 'integer',
        'invalid_sku_count' => 'integer',
        'validated_at' => 'datetime',
        // Invoice
        'invoice_date' => 'date',
        'invoice_generated_at' => 'datetime',
        // Approval
        'approved_at' => 'datetime',
        // Sync
        'synced_at' => 'datetime',
        'sync_attempts' => 'integer',
        // Upload
        'uploaded_at' => 'datetime',
        // Deprecated SKU
        'has_deprecated_sku' => 'boolean',
        'deprecated_sku_count' => 'integer',
        'deprecated_sku_details' => 'array',
    ];

    // ==================== RELATIONSHIPS ====================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(VendorSalesOrderD::class, 'vendor_sales_order_h_id');
    }

    public function invoiceStaging()
    {
        return $this->hasOne(InvoiceStagingH::class, 'vendor_so_id', 'id');
    }

    // ==================== SCOPES ====================

    public function scopePending($query)
    {
        return $query->where('approval_status', 'PENDING');
    }

    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'APPROVED');
    }

    public function scopeReadyForInvoice($query)
    {
        return $query->where('invoice_status', 'PENDING')
                     ->where('is_retailer_valid', true)
                     ->where('is_sku_valid', true);
    }

    public function scopeReadyForSync($query)
    {
        return $query->where('invoice_status', 'GENERATED')
                     ->where('approval_status', 'APPROVED')
                     ->where('sync_status', 'PENDING');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // ==================== HELPERS ====================

    /**
     * Check if all validations passed
     */
    public function isValidationPassed(): bool
    {
        return $this->is_retailer_valid === true
            && $this->is_sku_valid === true
            && $this->is_duplicate === false;
    }

    /**
     * Check if ready for invoice generation
     */
    public function canGenerateInvoice(): bool
    {
        return $this->isValidationPassed()
            && $this->invoice_status === 'PENDING';
    }

    /**
     * Check if ready for approval
     */
    public function canApprove(): bool
    {
        return $this->invoice_status === 'GENERATED'
            && $this->approval_status === 'PENDING';
    }

    /**
     * Check if ready for sync to SQL Server
     */
    public function canSync(): bool
    {
        return $this->invoice_status === 'GENERATED'
            && $this->approval_status === 'APPROVED'
            && $this->sync_status !== 'SYNCED';
    }

    /**
     * Get validation summary as array
     */
    public function getValidationSummary(): array
    {
        return [
            'retailer' => $this->is_retailer_valid,
            'terms' => $this->is_terms_valid,
            'sku' => $this->is_sku_valid,
            'stock' => $this->is_stock_valid,
            'duplicate' => !$this->is_duplicate,
            'all_passed' => $this->isValidationPassed(),
        ];
    }

    /**
     * Get retailer name from RCM database
     */
    public function getRetailerName(): ?string
    {
        try {
            $retailer = \DB::connection('sqlsrv_tgu')
                ->table('tgu_ms_retailer')
                ->where('code', $this->retailer_code)
                ->first();

            return $retailer ? ($retailer->business_name ?? $retailer->name ?? null) : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Check if retailer payment method from RCM
     * Returns: 'CASH' or 'CREDIT'
     */
    public function getRetailerPaymentMethod(): ?string
    {
        try {
            $retailer = \DB::connection('sqlsrv_tgu')
                ->table('tgu_ms_retailer')
                ->where('code', $this->retailer_code)
                ->first();

            if (!$retailer) return null;

            // Gunakan sales_attribute seperti di SoHead
            $salesAttribute = strtolower(trim($retailer->sales_attribute ?? ''));
            
            // Jika sales_attribute = cash/tunai, return CASH
            if (in_array($salesAttribute, ['cash', 'tunai', '0', 'cash/ transfer', 'cash/transfer'])) {
                return 'CASH';
            }
            
            // Selain itu, anggap CREDIT
            return 'CREDIT';
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Validate if payment switch is allowed
     * Rule: CREDIT toko bisa pilih CASH/CREDIT, CASH toko hanya bisa CASH
     * 
     * @return array{allowed: bool, message: string, retailer_method: string|null, csv_method: string}
     */
    public function validatePaymentSwitch(): array
    {
        $retailerMethod = $this->getRetailerPaymentMethod(); // CASH or CREDIT dari RCM
        $csvMethod = $this->terms == 0 ? 'CASH' : 'CREDIT'; // CASH or CREDIT dari CSV

        // Jika tidak bisa ambil data retailer
        if (!$retailerMethod) {
            return [
                'allowed' => false,
                'message' => 'Data toko tidak ditemukan',
                'retailer_method' => null,
                'csv_method' => $csvMethod,
            ];
        }

        // Rule: Toko CREDIT bisa pilih CASH atau CREDIT (allowed)
        if ($retailerMethod === 'CREDIT') {
            return [
                'allowed' => true,
                'message' => 'Toko CREDIT bisa bayar CASH/CREDIT',
                'retailer_method' => $retailerMethod,
                'csv_method' => $csvMethod,
            ];
        }

        // Rule: Toko CASH hanya bisa CASH (not allowed if CSV = CREDIT)
        if ($retailerMethod === 'CASH' && $csvMethod === 'CREDIT') {
            return [
                'allowed' => false,
                'message' => 'Toko CASH tidak bisa bayar CREDIT',
                'retailer_method' => $retailerMethod,
                'csv_method' => $csvMethod,
            ];
        }

        // Toko CASH bayar CASH (allowed)
        return [
            'allowed' => true,
            'message' => 'Toko CASH bayar CASH',
            'retailer_method' => $retailerMethod,
            'csv_method' => $csvMethod,
        ];
    }
}
