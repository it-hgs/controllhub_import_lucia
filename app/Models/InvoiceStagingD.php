<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceStagingD extends Model
{
    use SoftDeletes;

    protected $table = 'invoice_staging_d';

    protected $fillable = [
        'invoice_staging_h_id',
        'vendor_so_code',
        'vendor_so_detail_id',
        'invimp_no',
        'line_number',
        'distributor_stock_keeping_unit',
        'principal_stock_keeping_unit',
        'product_name',
        'unit',
        'unit_quantity',
        'original_unit_quantity',
        'eaches_quantity',
        'unit_price',
        'gross_value',
        'original_gross_value',
        'discount_percentage',
        'discount_value',
        'ppn_value',
        'subtotal_after_discount',
        'net_value',
        'original_net_value',
        'harga_beli',
        'cogs',
        'margin',
        'rec_comcode',
        'rec_areacode',
        'sync_status',
    ];

    protected $casts = [
        'invoice_staging_h_id' => 'integer',
        'vendor_so_detail_id' => 'integer',
        'invimp_no' => 'integer',
        'line_number' => 'integer',
        'unit_quantity' => 'integer',
        'original_unit_quantity' => 'integer',
        'unit_price' => 'decimal:3',
        'gross_value' => 'decimal:3',
        'original_gross_value' => 'decimal:2',
        'discount_percentage' => 'string', // Keep format like "0+23.68+0.75"
        'discount_value' => 'decimal:3',
        'ppn_value' => 'decimal:3',
        'subtotal_after_discount' => 'decimal:3',
        'net_value' => 'decimal:3',
        'original_net_value' => 'decimal:2',
        'harga_beli' => 'decimal:3',
        'cogs' => 'decimal:3',
        'margin' => 'decimal:3',
    ];

    /**
     * Relation ke Header
     */
    public function header(): BelongsTo
    {
        return $this->belongsTo(InvoiceStagingH::class, 'invoice_staging_h_id');
    }

    /**
     * Relation ke Vendor Sales Order Detail (source)
     */
    public function vendorSalesOrderDetail(): BelongsTo
    {
        return $this->belongsTo(VendorSalesOrderD::class, 'vendor_so_detail_id');
    }

    /**
     * Calculate discount breakdown from vendor SO detail
     */
    public function calculateFromVendorSODetail(VendorSalesOrderD $detail): void
    {
        $breakdown = $detail->calculateDiscountBreakdown();
        
        $this->unit_quantity = $detail->unit_quantity;
        $this->unit_price = $detail->unit_price;
        $this->gross_value = $breakdown['gross'];
        $this->discount_percentage = $breakdown['discount_percentage'];
        $this->discount_value = $breakdown['discount_value'];
        $this->ppn_value = $breakdown['ppn_value'];
        $this->subtotal_after_discount = $breakdown['subtotal_after_discount'];
        $this->net_value = $breakdown['net_value'];
    }
}
