<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class OrdertakeSalesD extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_tr_ordertake_sales_d';

    public $timestamps = false;

    protected $primaryKey = null;
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'rec_usercreated',
        'rec_userupdate',
        'rec_datecreated',
        'rec_dateupdate',
        'rec_comcode',
        'rec_areacode',
        'rec_status',
        'order_code_h',
        'order_code_d',
        'order_outlet_code',
        'order_latitude',
        'order_longtitude',
        'order_time',
        'order_sales_code',
        'order_sales_name',
        'order_payment_method',
        'order_business_unit',
        'import_batch',
    ];

    protected $casts = [
        'rec_datecreated' => 'datetime',
        'rec_dateupdate' => 'datetime',
        'order_time' => 'datetime',
    ];

    /**
     * Relationship to HEAD
     */
    public function head()
    {
        return $this->belongsTo(OrdertakeSalesH::class, 'order_code_h', 'order_code_h');
    }
}
