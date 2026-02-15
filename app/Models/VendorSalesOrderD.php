<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Vendor Sales Order Detail
 * 
 * Detail items untuk Vendor Sales Order
 * 
 * @property int $id
 * @property int $vendor_sales_order_h_id
 * @property string $site_code
 * @property string $sales_order_number
 * @property string|null $type
 * @property int $line_number
 * @property string $stock_keeping_unit
 * @property decimal $unit_quantity
 * @property string|null $unit
 * @property decimal $unit_price
 * @property decimal $gross_value
 * @property decimal $discount_percentage
 * @property decimal $line_net_value
 * @property bool|null $is_sku_valid
 * @property bool|null $is_stock_available
 */
class VendorSalesOrderD extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'vendor_sales_order_d';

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
        'import_filename',
        // Validation
        'is_sku_valid',
        'is_stock_available',
        'available_stock',
        'validation_message',
        // Deprecated SKU
        'is_deprecated_sku',
        'replacement_sku',
        'deprecated_sku_message',
        // SKU Change tracking
        'original_sku',
        'sku_change_note',
        'sku_changed_at',
        'sku_changed_by',
    ];

    protected $casts = [
        'line_number' => 'integer',
        'unit_quantity' => 'decimal:3',
        'eaches_quantity' => 'decimal:3',
        'unit_price' => 'decimal:3',
        'gross_value' => 'decimal:3',
        'discount_percentage' => 'decimal:2',
        'line_net_value' => 'decimal:3',
        'vendor_last_updated_at' => 'datetime',
        'is_sku_valid' => 'boolean',
        'is_stock_available' => 'boolean',
        'available_stock' => 'decimal:3',
        // Deprecated SKU
        'is_deprecated_sku' => 'boolean',
        // SKU Change tracking
        'sku_changed_at' => 'datetime',
    ];

    // ==================== RELATIONSHIPS ====================

    public function header(): BelongsTo
    {
        return $this->belongsTo(VendorSalesOrderH::class, 'vendor_sales_order_h_id');
    }

    // ==================== SCOPES ====================

    public function scopeValidSku($query)
    {
        return $query->where('is_sku_valid', true);
    }

    public function scopeInvalidSku($query)
    {
        return $query->where('is_sku_valid', false);
    }

    public function scopeHasStock($query)
    {
        return $query->where('is_stock_available', true);
    }

    // ==================== HELPERS ====================

    /**
     * Check if this line item is valid
     */
    public function isValid(): bool
    {
        return $this->is_sku_valid === true;
    }

    /**
     * Get formatted quantity with unit
     */
    public function getFormattedQuantity(): string
    {
        return number_format($this->unit_quantity, 0) . ' ' . ($this->unit ?? 'PC');
    }

    /**
     * Get formatted price
     */
    public function getFormattedPrice(): string
    {
        return number_format($this->unit_price, 0, ',', '.');
    }

    /**
     * Get formatted net value
     */
    public function getFormattedNetValue(): string
    {
        return number_format($this->line_net_value, 0, ',', '.');
    }

    // ==================== DISCOUNT & PPN CALCULATION ====================

    /**
     * Calculate breakdown: Gross, PPN, Discount
     * 
     * Formula yang BENAR dari user:
     * 1. Gross = GUNAKAN gross_value dari CSV (JANGAN hitung ulang!)
     * 2. Gross - Diskon = Subtotal (setelah diskon)
     * 3. Subtotal × 1.11 (PPN 11%) = line_net_value
     * 
     * Untuk mencari diskon (reverse calculation):
     * - Subtotal = line_net_value ÷ 1.11
     * - Diskon = Gross - Subtotal
     * - Diskon% = (Diskon ÷ Gross) × 100
     * 
     * PENTING: Gunakan gross_value dari CSV karena sudah dihitung dengan presisi tinggi,
     * jika dihitung ulang (unit_price × qty) akan ada selisih pembulatan!
     * 
     * Note: Jika diskon value mendekati 0 (karena pembulatan), anggap diskon = 0
     * 
     * @return array{
     *   gross: float,
     *   ppn_rate: float,
     *   subtotal_after_discount: float,
     *   ppn_value: float,
     *   discount_value: float,
     *   discount_percentage: float,
     *   net_value: float
     * }
     */
    public function calculateDiscountBreakdown(): array
    {
        // Step 1: Gunakan gross_value dari CSV (JANGAN hitung ulang!)
        // Karena gross_value di CSV sudah presisi, jika dihitung ulang akan ada selisih pembulatan
        $gross = (float)$this->gross_value;
        
        // Step 2: Subtotal (setelah diskon) = line_net_value ÷ 1.11
        $netValue = (float)$this->line_net_value;
        $ppnRate = 0.11; // 11%
        $subtotalAfterDiscount = $netValue / (1 + $ppnRate);
        
        // Step 3: Diskon = Gross - Subtotal
        $discountValue = $gross - $subtotalAfterDiscount;
        
        // Jika diskon value mendekati 0 (threshold: < 1), anggap tidak ada diskon
        $threshold = 1; // Rp 1
        if (abs($discountValue) < $threshold) {
            $discountValue = 0;
            $subtotalAfterDiscount = $gross; // Tidak ada diskon
        }
        
        // Step 4: Diskon% = (Diskon ÷ Gross) × 100
        $discountPercentage = ($gross > 0 && $discountValue > 0) 
            ? ($discountValue / $gross) * 100 
            : 0;
        
        // Step 5: PPN value = Subtotal × 11%
        $ppnValue = $subtotalAfterDiscount * $ppnRate;
        
        // Step 6: Total dengan PPN = Subtotal + PPN
        $totalWithPpn = $subtotalAfterDiscount + $ppnValue;
        
        return [
            'gross' => round($gross, 2),
            'ppn_rate' => $ppnRate * 100, // Return as percentage (11)
            'subtotal_after_discount' => round($subtotalAfterDiscount, 2),
            'ppn_value' => round($ppnValue, 2),
            'discount_value' => ceil($discountValue), // Bulatkan ke atas (Rp 6.366,66 → Rp 6.367)
            'discount_percentage' => round($discountPercentage, 2),
            'net_value' => $netValue,
            'total_with_ppn' => round($totalWithPpn, 2),
        ];
    }

    /**
     * Update discount_percentage based on calculation
     */
    public function updateCalculatedDiscount(): void
    {
        $breakdown = $this->calculateDiscountBreakdown();
        $this->discount_percentage = $breakdown['discount_percentage'];
        $this->save();
    }

    /**
     * Get formatted discount info
     * Menggunakan kolom dari CSV: unit_quantity, unit_price, gross_value, line_net_value
     */
    public function getDiscountInfo(): string
    {
        $breakdown = $this->calculateDiscountBreakdown();
        
        return sprintf(
            "Gross: Rp %s | PPN (11%%): Rp %s | Total+PPN: Rp %s | Diskon: Rp %s (%.2f%%) | Net: Rp %s",
            number_format($breakdown['gross'], 0, ',', '.'),
            number_format($breakdown['ppn_value'], 0, ',', '.'),
            number_format($breakdown['total_with_ppn'], 0, ',', '.'),
            number_format($breakdown['discount_value'], 0, ',', '.'),
            $breakdown['discount_percentage'],
            number_format($breakdown['net_value'], 0, ',', '.')
        );
    }
}
