<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceReadyD extends InvoiceStagingD
{
    protected $table = 'invoice_ready_d';
    protected $fillable = [
        'invoice_ready_h_id',
        'vendor_so_code',
        'vendor_so_detail_id',
        'invimp_no',
        'line_number',
        'distributor_stock_keeping_unit',
        'principal_stock_keeping_unit',
        'original_sku',
        'sku_change_note',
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

    /**
     * Relation ke Header
     */
    public function header(): BelongsTo
    {
        return $this->belongsTo(InvoiceReadyH::class, 'invoice_ready_h_id');
    }

    /**
     * Relation ke Vendor Sales Order Detail (source)
     */
    public function vendorSalesOrderDetail(): BelongsTo
    {
        return $this->belongsTo(VendorSalesOrderD::class, 'vendor_so_detail_id');
    }
}
