<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceReadyH extends InvoiceStagingH
{
    protected $table = 'invoice_ready_h';

    /**
     * Relation ke Detail Items
     */
    public function details(): HasMany
    {
        return $this->hasMany(InvoiceReadyD::class, 'invoice_ready_h_id');
    }

    /**
     * Relation ke Vendor Sales Order Header (source)
     */
    public function vendorSalesOrder(): BelongsTo
    {
        return $this->belongsTo(VendorSalesOrderH::class, 'vendor_so_id');
    }
}
