<?php

namespace App\Models\Sqlserver;

use Illuminate\Database\Eloquent\Model;

class SkuHistory extends Model
{
    protected $connection = 'sqlsrv_tgu';
    
    protected $table = 'TGU_tr_inv_out_h';
    
    protected $primaryKey = 'inv_out_code';
    
    public $incrementing = false;
    
    protected $keyType = 'string';
    
    public $timestamps = false;
    
    protected $fillable = [
        'inv_out_code',
        'BKB_code',
        'rec_dateupdate',
        'BKB_code',
        'inv_out_date',
    ];
}
