<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class MsCabang extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'ms_cabang';

    public $timestamps = false;

    protected $primaryKey = 'cab_code'; // Assumption, will verify or user can correct
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'cab_code',
        'cab_desc',
        // Add other columns if needed
    ];
}
