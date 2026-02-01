<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoApprovalItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'so_approval_id',
        'sku_code',
        'sku_name',
        'principal_code',
        'principal_name',
        'qty_pcs',
        'qty_carton',
        'uom',
        'unit_price',
        'discount_percent',
        'discount_amount',
        'line_value',
        'promo_code',
        'note',
    ];

    protected $casts = [
        'qty_pcs' => 'integer',
        'qty_carton' => 'integer',
        'unit_price' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'line_value' => 'decimal:2',
    ];

    // Relationships
    public function approval(): BelongsTo
    {
        return $this->belongsTo(SoApproval::class, 'so_approval_id');
    }

    // Helper methods
    public function calculateLineValue(): float
    {
        $grossValue = $this->qty_pcs * $this->unit_price;
        $discountValue = $this->discount_amount ?: ($grossValue * ($this->discount_percent / 100));
        
        return $grossValue - $discountValue;
    }

    public function getFormattedQty(): string
    {
        if ($this->qty_carton > 0) {
            return "{$this->qty_carton} CTN ({$this->qty_pcs} pcs)";
        }
        
        return "{$this->qty_pcs} pcs";
    }
}
