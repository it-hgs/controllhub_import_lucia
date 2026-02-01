<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class ProductBusiness extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'tgu_ms_product_Business';

    public $timestamps = false;

    protected $primaryKey = 'SKU_Business';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['SKU_Business', 'Business', 'SKU_Hargajual_pcs', 'SKU_Hargabeli_pcs'];
}
