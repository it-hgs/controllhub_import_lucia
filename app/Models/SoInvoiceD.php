<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoInvoiceD extends Model
{
    use HasFactory;

    protected $table = 'so_invoice_d';

    protected $fillable = [
        'so_invoice_h_id',
        'so_number',
        'order_code_h',
        'order_code_d',
        'line_number',
        'sku',
        'principal_stock_keeping_unit',
        'product_business_group',
        'description',
        'order_quantity',
        'order_amt',
        'confirmed_quantity',
        'confirmed_amt',
        'picked_quantity',
        'picked_amt',
        'packed_quantity',
        'packed_amt',
        'delivered_quantity',
        'invoice_amt',
        'sales_before_tax_amt',
        'tax_amt',
        'invoice_discount',
        'category',
        'quantity',
        'unit_price',
        'line_subtotal',
        'discount',
        'line_total',
        'unit_bisnis',
        'available_stock',
    ];

    protected $casts = [
        'so_invoice_h_id' => 'integer',
        'line_number' => 'integer',
        'order_quantity' => 'integer',
        'order_amt' => 'decimal:3',
        'confirmed_quantity' => 'integer',
        'confirmed_amt' => 'decimal:3',
        'picked_quantity' => 'integer',
        'picked_amt' => 'decimal:3',
        'packed_quantity' => 'integer',
        'packed_amt' => 'decimal:3',
        'delivered_quantity' => 'integer',
        'invoice_amt' => 'decimal:3',
        'sales_before_tax_amt' => 'decimal:3',
        'tax_amt' => 'decimal:3',
        'invoice_discount' => 'decimal:3',
        'category' => 'string',
        'quantity' => 'decimal:3',
        'unit_price' => 'decimal:3',
        'line_subtotal' => 'decimal:3',
        'discount' => 'decimal:3',
        'line_total' => 'decimal:3',
        'available_stock' => 'integer',
    ];

    /**
     * Get the header invoice
     */
    public function header(): BelongsTo
    {
        return $this->belongsTo(SoInvoiceH::class, 'so_invoice_h_id');
    }
}
