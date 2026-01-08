<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class Retailer extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'tgu_ms_retailer';

    public $timestamps = false;

    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['code', 'sales_attribute', 'latitude', 'longitude'];
}
