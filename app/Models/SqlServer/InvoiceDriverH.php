<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

/**
 * TGU_tr_invoice_h_driver - Driver Handover Header
 * 
 * Links to dispatch_main via inv_Dpcthcodeh
 * Total: 104,729 records
 */
class InvoiceDriverH extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_tr_invoice_h_driver';

    public $timestamps = false;

    protected $primaryKey = 'inv_code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'rec_usercreated',
        'rec_userupdate',
        'rec_datecreated',
        'rec_dateupdate',
        'rec_status',
        'rec_comcode',
        'rec_areacode',
        'inv_code',
        'inv_Dpcthcodeh',
        'inv_statuspay',
        'inv_total',
        'inv_totalbayar',
        'inv_totalsisa',
    ];

    protected $casts = [
        'rec_datecreated' => 'datetime',
        'rec_dateupdate' => 'datetime',
        'inv_total' => 'decimal:4',
        'inv_totalbayar' => 'decimal:4',
        'inv_totalsisa' => 'decimal:4',
    ];

    /**
     * Parent dispatch
     */
    public function dispatch()
    {
        return $this->belongsTo(DispatchMain::class, 'inv_Dpcthcodeh', 'Dpcth_code_h');
    }

    /**
     * Invoice details
     */
    public function details()
    {
        return $this->hasMany(InvoiceDriverD::class, 'inv_code', 'inv_code');
    }

    /**
     * Get payment status label
     */
    public function getPaymentStatusLabelAttribute(): string
    {
        return match($this->inv_statuspay) {
            '02' => 'Lunas',
            '01' => 'Partial',
            '0', '00' => 'Belum Bayar',
            default => $this->inv_statuspay ?? 'Unknown',
        };
    }

    /**
     * Get payment status color
     */
    public function getPaymentStatusColorAttribute(): string
    {
        return match($this->inv_statuspay) {
            '02' => 'success',
            '01' => 'warning',
            '0', '00' => 'danger',
            default => 'gray',
        };
    }
}
