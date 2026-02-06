<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceCompareH extends Model
{
    protected $table = 'invoice_compare_h';

    protected $fillable = [
        'invoice_number',
        'sales_order_number',
        'retailer_code',
        'retailer_name',
        'sales_representative_code',
        'distributor_code',
        'bill_to',
        'payer',
        'ship_to',
        'invoice_date',
        'delivery_date',
        'sold_to',
        'terms',
        'subtotal',
        'tax',
        'net_value',
        'discount_format',
        'is_matched',
        'has_discrepancy',
        'matched_staging_id',
        'discrepancy_notes',
        'imported_at',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'delivery_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'net_value' => 'decimal:2',
        'is_matched' => 'boolean',
        'has_discrepancy' => 'boolean',
        'imported_at' => 'datetime',
    ];

    /**
     * Get the details for this invoice compare header
     */
    public function details(): HasMany
    {
        return $this->hasMany(InvoiceCompareD::class, 'invoice_number', 'invoice_number');
    }

    /**
     * Get the matched staging header
     */
    public function matchedStaging(): BelongsTo
    {
        return $this->belongsTo(InvoiceStagingH::class, 'matched_staging_id');
    }

    /**
     * Get the vendor sales order by sales_order_number
     */
    public function vendorSalesOrder()
    {
        return $this->hasOne(VendorSalesOrderH::class, 'sales_order_number', 'sales_order_number');
    }

    /**
     * Scope to get unmatched records
     */
    public function scopeUnmatched($query)
    {
        return $query->where('is_matched', false);
    }

    /**
     * Scope to get matched records
     */
    public function scopeMatched($query)
    {
        return $query->where('is_matched', true);
    }

    /**
     * Scope to get records with discrepancies
     */
    public function scopeWithDiscrepancies($query)
    {
        return $query->where('has_discrepancy', true);
    }
}
