<?php

namespace App\Models\SqlServer;

use Illuminate\Database\Eloquent\Model;

class ProductPrice extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_ms_product_price';

    public $timestamps = false;

    protected $primaryKey = 'SKU_code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'SKU_code',
        'Branch',
        'Price_pcs',
        'rec_dateupdate',
    ];

    protected $casts = [
        'Price_pcs' => 'float',
        'rec_dateupdate' => 'datetime',
    ];

    /**
     * Get the latest price for a specific SKU and Branch
     *
     * @param string $skuCode
     * @param string $branch
     * @return static|null
     */
    public static function getLatestPrice(string $skuCode, string $branch): ?self
    {
        return static::where('SKU_Supplier', $skuCode)
            ->where('Branch', $branch)
            ->orderByDesc('rec_dateupdate')
            ->first();
    }
}
