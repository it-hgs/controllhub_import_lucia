<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class MsGudang extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_ms_gudang';
    
    public $timestamps = false;
    
    protected $primaryKey = 'Gudang_code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['Gudang_code', 'Gudang_desc', 'Gudang_business'];
}

