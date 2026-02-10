<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

/**
 * TGU_tr_invoice_d_driver - Driver Handover Detail
 * 
 * Detail per invoice in driver handover
 * Total: 1,057,877 records
 */
class InvoiceDriverD extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_tr_invoice_d_driver';

    public $timestamps = false;

    // No single primary key
    public $incrementing = false;

    protected $fillable = [
        'rec_comcode',
        'rec_areacode',
        'inv_code',
        'inv_Dpcthcodeh',
        'inv_invoice_number',
        'inv_sales_order_number',
        'inv_type',
        'inv_retailer_code',
        'inv_invoice_date',
        'inv_sales_order_date',
        'inv_remarks',
        'inv_checkno',
        'inv_Bankcode',
        'inv_valuegiro',
        'inv_checkdate',
        'inv_transaksicoa',
        'inv_value',
        'inv_cabcode',
        'inv_valuevalidation',
        'inv_repay',
        'inv_valuepay',
        'inv_validationgiro',
        'inv_status',
        'inv_movoloccode',
        'inv_statuspay',
        'inv_bkbcode',
        'inv_resi',
        'inv_invinreturvhcode',
        'inv_type_invoice',
        'inv_status_pengiriman',
        'inv_value_epay',
        'inv_value_credit',
        'inv_value_sisa',
        'inv_id_transaction',
    ];

    protected $casts = [
        'inv_invoice_date' => 'datetime',
        'inv_sales_order_date' => 'datetime',
        'inv_checkdate' => 'datetime',
        'inv_value' => 'decimal:4',
        'inv_valuegiro' => 'decimal:4',
        'inv_valuevalidation' => 'decimal:4',
        'inv_repay' => 'decimal:4',
        'inv_valuepay' => 'decimal:4',
        'inv_validationgiro' => 'decimal:4',
        'inv_value_epay' => 'decimal:4',
        'inv_value_credit' => 'decimal:4',
        'inv_value_sisa' => 'decimal:4',
    ];

    /**
     * Parent header
     */
    public function header()
    {
        return $this->belongsTo(InvoiceDriverH::class, 'inv_code', 'inv_code');
    }

    /**
     * Get delivery status label
     */
    public function getDeliveryStatusLabelAttribute(): string
    {
        $status = strtolower(trim($this->inv_status_pengiriman ?? ''));
        
        return match(true) {
            str_contains($status, 'deliver') => 'Delivered',
            $status === 'cancel' => 'Cancel',
            $status === 'reschedule' => 'Reschedule',
            default => $this->inv_status_pengiriman ?? 'Unknown',
        };
    }

    /**
     * Get delivery status color
     */
    public function getDeliveryStatusColorAttribute(): string
    {
        $status = strtolower(trim($this->inv_status_pengiriman ?? ''));
        
        return match(true) {
            str_contains($status, 'deliver') => 'success',
            $status === 'cancel' => 'danger',
            $status === 'reschedule' => 'warning',
            default => 'gray',
        };
    }

    /**
     * Scope delivered
     */
    public function scopeDelivered($query)
    {
        return $query->where('inv_status_pengiriman', 'LIKE', '%Deliver%');
    }

    /**
     * Scope cancelled
     */
    public function scopeCancelled($query)
    {
        return $query->where('inv_status_pengiriman', 'Cancel');
    }
}
