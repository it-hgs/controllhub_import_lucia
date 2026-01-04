<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class MutasiRak extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_tr_inv_main_mutasi_rack';

    public $timestamps = false;

    protected $guarded = [];
}
