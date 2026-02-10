<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

/**
 * TGU_dispatch_d - Product Detail per Invoice
 * 
 * Each record = 1 product line in an invoice
 * Total: 5,876,094 records
 */
class DispatchD extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_dispatch_d';

    public $timestamps = false;

    // No single primary key, use composite
    public $incrementing = false;

    protected $fillable = [
        'rec_usercreated',
        'rec_userupdate',
        'rec_datecreated',
        'rec_dateupdate',
        'rec_status',
        'rec_comcode',
        'rec_areacode',
        'Dpchd_inv_no',
        'Dpchd_sku_code',
        'Dpchd_sku_name',
        'Dpchd_qty',
        'Dpchd_price',
        'Dpchd_value',
    ];

    protected $casts = [
        'rec_datecreated' => 'datetime',
        'rec_dateupdate' => 'datetime',
        'Dpchd_qty' => 'decimal:4',
        'Dpchd_price' => 'decimal:4',
        'Dpchd_value' => 'decimal:4',
    ];

    /**
     * Parent invoice
     */
    public function invoice()
    {
        return $this->belongsTo(DispatchH::class, 'Dpchd_inv_no', 'Dpcth_SO');
    }

    /**
     * Scope by invoice number
     */
    public function scopeByInvoice($query, $invoiceNo)
    {
        return $query->where('Dpchd_inv_no', $invoiceNo);
    }
}
