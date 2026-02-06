<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceCompareD extends Model
{
    protected $table = 'invoice_compare_d';

    protected $fillable = [
        'invoice_number',
        'line_number',
        'distributor_stock_keeping_unit',
        'product_description',
        'quantity',
        'unit_of_measure',
        'unit_price',
        'subtotal',
        'tax',
        'net_value',
        'discount_percentage',
        'is_matched',
        'has_discrepancy',
        'matched_staging_detail_id',
        'discrepancy_notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'net_value' => 'decimal:2',
        'is_matched' => 'boolean',
        'has_discrepancy' => 'boolean',
    ];

    /**
     * Get the header for this detail
     */
    public function header(): BelongsTo
    {
        return $this->belongsTo(InvoiceCompareH::class, 'invoice_number', 'invoice_number');
    }

    /**
     * Get the matched staging detail
     */
    public function matchedStagingDetail(): BelongsTo
    {
        return $this->belongsTo(InvoiceStagingD::class, 'matched_staging_detail_id');
    }

    /**
     * Scope to get unmatched records
     */
    public function scopeUnmatched($query)
    {
        return $query->where('is_matched', false);
    }

    /**
     * Scope to get records with discrepancies
     */
    public function scopeWithDiscrepancies($query)
    {
        return $query->where('has_discrepancy', true);
    }

    /**
     * Get discount breakdown from format "0+2+0"
     */
    public function getDiscountBreakdownAttribute()
    {
        if (empty($this->discount_percentage)) {
            return [
                'discount1' => 0,
                'discount2' => 0,
                'discount3' => 0,
            ];
        }

        $parts = explode('+', $this->discount_percentage);
        
        return [
            'discount1' => (float)($parts[0] ?? 0),
            'discount2' => (float)($parts[1] ?? 0),
            'discount3' => (float)($parts[2] ?? 0),
        ];
    }
}
