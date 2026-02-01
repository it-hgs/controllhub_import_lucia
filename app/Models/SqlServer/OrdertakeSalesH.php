<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class OrdertakeSalesH extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_tr_ordertake_sales_h';

    public $timestamps = false;

    protected $primaryKey = 'order_code_h';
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
        'order_code_h',
        'order_total_call',
        'order_time_open',
        'order_time_close',
        'so_date',
        'so_number',
        'import_batch',
    ];

    protected $casts = [
        'rec_datecreated' => 'datetime',
        'rec_dateupdate' => 'datetime',
        'order_time_open' => 'datetime',
        'order_time_close' => 'datetime',
        'so_date' => 'datetime',
        'order_total_call' => 'decimal:4',
    ];

    /**
     * Relationship to DETAILS
     */
    public function details()
    {
        return $this->hasMany(OrdertakeSalesD::class, 'order_code_h', 'order_code_h');
    }
}

