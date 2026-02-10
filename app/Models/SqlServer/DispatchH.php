<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

/**
 * TGU_dispatch_h - Invoice per Trip
 * 
 * Each record = 1 invoice assigned to a dispatch trip
 * Total: 575,989 records
 */
class DispatchH extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_dispatch_h';

    public $timestamps = false;

    // Composite key - use Dpcth_SO as primary for Filament
    protected $primaryKey = 'Dpcth_SO';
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
        'Dpcth_code_h',
        'Dpcth_SO',
        'Dpcth_Vhcl_code',
        'Dpcth_Drv_code',
        'Dptch_date',
        'Dpch_type',
        'Dpch_status',
        'Dpch_retail',
        'Dpch_salesresentatip',
        'Dpch_value',
        'Dpch_code_list',
        'Dpch_Resaon',
        'Dpch_latLong',
        'Dpch_status_type',
        'Dpch_status_preset',
        'Dpch_kurier',
        'Dpch_dispach_to',
        'inv_id_transaction',
        'Dpcth_typetrip',
        'Dpcth_kodespktopup',
        'Dpcth_tripcostvalue',
        'Dpcth_qtytrip',
        'Dpcth_total',
        'Dpcth_bongkaranvalue',
        'Dpcth_valuebongkarangudang',
        'pod_drv_time',
        'Dptch_Est_Delivery_date',
        'driver_delivery_time',
        'Dptch_mobile_pod_delivery_time',
    ];

    protected $casts = [
        'rec_datecreated' => 'datetime',
        'rec_dateupdate' => 'datetime',
        'Dptch_date' => 'date',
        'Dptch_Est_Delivery_date' => 'date',
        'pod_drv_time' => 'datetime',
        'driver_delivery_time' => 'datetime',
        'Dptch_mobile_pod_delivery_time' => 'datetime',
        'Dpch_value' => 'decimal:4',
        'Dpcth_tripcostvalue' => 'decimal:4',
        'Dpcth_qtytrip' => 'decimal:4',
        'Dpcth_total' => 'decimal:4',
        'Dpcth_bongkaranvalue' => 'decimal:4',
        'Dpcth_valuebongkarangudang' => 'decimal:4',
    ];

    /**
     * Parent dispatch trip
     */
    public function dispatchMain()
    {
        return $this->belongsTo(DispatchMain::class, 'Dpcth_code_h', 'Dpcth_code_h');
    }

    /**
     * Product details for this invoice
     */
    public function products()
    {
        return $this->hasMany(DispatchD::class, 'Dpchd_inv_no', 'Dpcth_SO');
    }

    /**
     * Get status badge color
     */
    public function getStatusColorAttribute(): string
    {
        $status = strtolower(trim($this->Dpch_status ?? ''));
        
        return match(true) {
            str_contains($status, 'deliver') => 'success',
            $status === 'close' => 'success',
            $status === 'open' => 'warning',
            $status === 'planing' => 'info',
            $status === 'cancel' => 'danger',
            $status === 'reschedule' => 'warning',
            $status === 'visited' => 'info',
            default => 'gray',
        };
    }

    /**
     * Get normalized status
     */
    public function getNormalizedStatusAttribute(): string
    {
        $status = strtolower(trim($this->Dpch_status ?? ''));
        
        return match(true) {
            str_contains($status, 'deliver') => 'Delivered',
            $status === 'close' => 'Close',
            $status === 'open' => 'Open',
            $status === 'planing' => 'Planning',
            $status === 'cancel' => 'Cancel',
            $status === 'reschedule' => 'Reschedule',
            $status === 'visited' => 'Visited',
            default => $this->Dpch_status ?? 'Unknown',
        };
    }

    /**
     * Scope by dispatch code
     */
    public function scopeByDispatch($query, $dispatchCode)
    {
        return $query->where('Dpcth_code_h', $dispatchCode);
    }

    /**
     * Scope delivered invoices
     */
    public function scopeDelivered($query)
    {
        return $query->where('Dpch_status', 'LIKE', '%Deliver%');
    }

    /**
     * Scope cancelled invoices
     */
    public function scopeCancelled($query)
    {
        return $query->where('Dpch_status', 'Cancel');
    }
}
