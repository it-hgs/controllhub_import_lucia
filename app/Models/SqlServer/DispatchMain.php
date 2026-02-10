<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

/**
 * TGU_dispatch_main - Trip/Truck Assignment
 * 
 * 1 record = 1 trip (1 truck + 1 driver + multiple invoices)
 * Total: 66,883 records
 */
class DispatchMain extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_dispatch_main';

    public $timestamps = false;

    protected $primaryKey = 'Dpcth_code_h';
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
        'Dpch_jml',
        'Dpch_status_type',
        'Dpch_status_preset',
        'Dpch_kurier',
        'Dpch_dispach_inv_total',
        'Dpch_dispach_inv_cash',
        'Dpch_dispach_inv_cancel',
        'Dpch_dispach_inv_partial',
        'Dpch_dispach_inv_reschedule',
        'Dpch_pod_android',
        'Dpch_Tol_Estimasi',
        'Dpch_Tol_Realisasi',
        'Dpch_KM_Awal',
        'Dpch_KM_Akhir',
        'Dptch_Est_Delivery_date',
    ];

    protected $casts = [
        'rec_datecreated' => 'datetime',
        'rec_dateupdate' => 'datetime',
        'Dptch_date' => 'date',
        'Dptch_Est_Delivery_date' => 'date',
        'Dpch_value' => 'decimal:4',
        'Dpch_jml' => 'decimal:4',
        'Dpch_Tol_Estimasi' => 'decimal:4',
        'Dpch_Tol_Realisasi' => 'decimal:4',
        'Dpch_dispach_inv_total' => 'integer',
        'Dpch_dispach_inv_cash' => 'integer',
        'Dpch_dispach_inv_cancel' => 'integer',
        'Dpch_dispach_inv_partial' => 'integer',
        'Dpch_dispach_inv_reschedule' => 'integer',
        'Dpch_KM_Awal' => 'integer',
        'Dpch_KM_Akhir' => 'integer',
    ];

    /**
     * Invoices in this dispatch trip
     */
    public function invoices()
    {
        return $this->hasMany(DispatchH::class, 'Dpcth_code_h', 'Dpcth_code_h');
    }

    /**
     * Driver handover record
     */
    public function driverHandover()
    {
        return $this->hasOne(InvoiceDriverH::class, 'inv_Dpcthcodeh', 'Dpcth_code_h');
    }

    /**
     * Get status badge color
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->Dpch_status) {
            'Close', 'Delivered' => 'success',
            'Open', 'open' => 'warning',
            'PLANING' => 'info',
            'Cancel' => 'danger',
            'Reschedule' => 'orange',
            default => 'gray',
        };
    }

    /**
     * Get status icon
     */
    public function getStatusIconAttribute(): string
    {
        return match($this->Dpch_status) {
            'Close', 'Delivered' => 'heroicon-o-check-circle',
            'Open', 'open' => 'heroicon-o-clock',
            'PLANING' => 'heroicon-o-calendar',
            'Cancel' => 'heroicon-o-x-circle',
            'Reschedule' => 'heroicon-o-arrow-path',
            default => 'heroicon-o-question-mark-circle',
        };
    }

    /**
     * Scope for active dispatches
     */
    public function scopeActive($query)
    {
        return $query->whereIn('Dpch_status', ['Open', 'open']);
    }

    /**
     * Scope for closed dispatches
     */
    public function scopeClosed($query)
    {
        return $query->where('Dpch_status', 'Close');
    }

    /**
     * Scope by date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('Dptch_date', [$startDate, $endDate]);
    }

    /**
     * Scope by area
     */
    public function scopeByArea($query, $areaCode)
    {
        return $query->where('rec_areacode', $areaCode);
    }
}
