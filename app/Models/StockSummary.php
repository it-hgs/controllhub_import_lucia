<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockSummary extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'warehouse_id',
        'product_code',
        'warehouse_code',
        'area_code',
        'area_name',
        'current_stock',
        'reserved_stock',
        'min_stock_level',
        'qty_expired',
        'qty_expiring_soon',
        'last_sync_at',
        'sync_source',
    ];

    protected $casts = [
        'current_stock' => 'decimal:2',
        'reserved_stock' => 'decimal:2',
        'min_stock_level' => 'decimal:2',
        'qty_expired' => 'decimal:2',
        'qty_expiring_soon' => 'decimal:2',
        'last_sync_at' => 'datetime',
    ];

    /**
     * Get the product for this stock summary.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the warehouse for this stock summary.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Calculate available stock (current - reserved).
     */
    public function getAvailableStockAttribute(): float
    {
        return (float) $this->current_stock - (float) $this->reserved_stock;
    }

    /**
     * Check if this is low stock.
     */
    public function getIsLowStockAttribute(): bool
    {
        if ($this->min_stock_level <= 0) {
            return false;
        }
        
        return $this->available_stock < $this->min_stock_level;
    }

    /**
     * Check if has expiring stock.
     */
    public function getHasExpiringStockAttribute(): bool
    {
        return $this->qty_expiring_soon > 0;
    }

    /**
     * Get stock status label.
     */
    public function getStatusAttribute(): string
    {
        if ($this->available_stock <= 0) {
            return 'out_of_stock';
        }
        
        if ($this->is_low_stock) {
            return 'low_stock';
        }
        
        if ($this->has_expiring_stock) {
            return 'expiring';
        }
        
        return 'ok';
    }

    /**
     * Get status color for UI.
     */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'out_of_stock' => 'danger',
            'low_stock' => 'warning',
            'expiring' => 'info',
            default => 'success',
        };
    }

    /**
     * Scope for low stock items.
     */
    public function scopeLowStock($query)
    {
        return $query->whereRaw('(current_stock - reserved_stock) < min_stock_level')
            ->where('min_stock_level', '>', 0);
    }

    /**
     * Scope for out of stock items.
     */
    public function scopeOutOfStock($query)
    {
        return $query->whereRaw('(current_stock - reserved_stock) <= 0');
    }

    /**
     * Scope for items with expiring stock.
     */
    public function scopeHasExpiringStock($query)
    {
        return $query->where('qty_expiring_soon', '>', 0);
    }

    /**
     * Scope to filter by warehouse.
     */
    public function scopeInWarehouse($query, int $warehouseId)
    {
        return $query->where('warehouse_id', $warehouseId);
    }

    /**
     * Reserve stock for a pending SO.
     */
    public function reserveStock(float $quantity): bool
    {
        if ($this->available_stock < $quantity) {
            return false;
        }
        
        $this->increment('reserved_stock', $quantity);
        return true;
    }

    /**
     * Release reserved stock (when SO is rejected/cancelled).
     */
    public function releaseReservedStock(float $quantity): void
    {
        $this->decrement('reserved_stock', min($quantity, $this->reserved_stock));
    }

    /**
     * Confirm reserved stock (when SO is approved and processed).
     * Decrements both current_stock and reserved_stock.
     */
    public function confirmReservedStock(float $quantity): void
    {
        $this->decrement('current_stock', $quantity);
        $this->decrement('reserved_stock', min($quantity, $this->reserved_stock));
    }

    /**
     * Find stock by product code and warehouse code.
     */
    public static function findByProductAndWarehouse(string $productCode, string $warehouseCode): ?self
    {
        return static::where('product_code', $productCode)
            ->where('warehouse_code', $warehouseCode)
            ->first();
    }

    /**
     * Get stock for multiple products in a warehouse.
     * Returns array keyed by product_code.
     */
    public static function getStockForProducts(array $productCodes, string $warehouseCode): array
    {
        return static::whereIn('product_code', $productCodes)
            ->where('warehouse_code', $warehouseCode)
            ->get()
            ->keyBy('product_code')
            ->toArray();
    }
}
