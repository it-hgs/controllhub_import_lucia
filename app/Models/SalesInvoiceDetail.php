<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesInvoiceDetail extends Model
{
    use SoftDeletes; // <--- tambahkan ini

    protected $connection = 'pgsql';
    protected $table = 'sales_invoice_details';

    protected $fillable = [
        'invoice_number',
        'site_code',
        'type',
        'line_number',
        'distributor_stock_keeping_unit',
        'unit_quantity',
        'unit',
        'eaches_quantity',
        'unit_price',
        'gross_value',
        'discount_percentage',
        'net_value',
        'last_updated_at',
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    protected $casts = [
        'unit_quantity' => 'decimal:2',
        'eaches_quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'gross_value' => 'decimal:2',
        // 'gross_value' => 'decimal:2',
        // 'discount_percentage' => 'decimal:2', // Changed to string
        'net_value' => 'decimal:2',
        'last_updated_at' => 'datetime',
    ];

    public function head()
    {
        return $this->belongsTo(
            SalesInvoiceHead::class,
            'invoice_number',
            'invoice_number'
        );
    }
}
