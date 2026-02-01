<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class OrdertakeProdD extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_tr_ordertake_prod_d';

    public $timestamps = false;

    protected $primaryKey = null;
    public $incrementing = false;

    protected $fillable = [
        'rec_usercreated',
        'rec_userupdate',
        'rec_datecreated',
        'rec_dateupdate',
        'rec_status',
        'order_code_h',
        'order_code_d',
        'order_prod_code',
        'order_ms_prod',
        'order_qty_pcs',
        'order_qty_crd',
        'order_price',
        'order_price_crd',
        'order_ms_status_order',
        'order_total_value_after_disc_ppn',
        'discount_percent',
        'ppn_value',
        'discount_val',
        'ppn_val',
        'import_batch',
    ];

    protected $casts = [
        'rec_datecreated' => 'datetime',
        'rec_dateupdate' => 'datetime',
        'order_qty_pcs' => 'integer',
        'order_qty_crd' => 'integer',
        'order_price' => 'decimal:4',
        'order_price_crd' => 'decimal:4',
        'discount_percent' => 'decimal:2',
        'ppn_value' => 'decimal:2',
    ];

    /**
     * Relationship to HEAD
     */
    public function head()
    {
        return $this->belongsTo(OrdertakeSalesH::class, 'order_code_h', 'order_code_h');
    }

    /**
     * Relationship to DETAIL
     */
    public function detail()
    {
        return $this->belongsTo(OrdertakeSalesD::class, 'order_code_d', 'order_code_d');
    }
}
