<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'sku_code',
        'sku_description',
        'price_pcs',
        'price_ctn',
        'pcs_per_ctn',
        'brand',
        'category',
        'is_active',
        'last_sync_at',
        'rcm_rec_status',
    ];

    protected $casts = [
        'price_pcs' => 'decimal:2',
        'price_ctn' => 'decimal:2',
        'pcs_per_ctn' => 'integer',
        'is_active' => 'boolean',
        'last_sync_at' => 'datetime',
    ];

    /**
     * Get the stock summaries for this product.
     */
    public function stockSummaries(): HasMany
    {
        return $this->hasMany(StockSummary::class);
    }

    /**
     * Scope to get only active products.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by brand.
     */
    public function scopeOfBrand($query, string $brand)
    {
        return $query->where('brand', $brand);
    }

    /**
     * Scope to search by SKU or description.
     */
    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('sku_code', 'like', "%{$term}%")
              ->orWhere('sku_description', 'like', "%{$term}%");
        });
    }

    /**
     * Get total stock across all warehouses.
     */
    public function getTotalStockAttribute(): float
    {
        return $this->stockSummaries()->sum('current_stock');
    }

    /**
     * Get total available stock across all warehouses.
     */
    public function getAvailableStockAttribute(): float
    {
        return $this->stockSummaries()
            ->selectRaw('SUM(current_stock - reserved_stock) as available')
            ->value('available') ?? 0;
    }

    /**
     * Get stock for a specific warehouse.
     */
    public function getStockInWarehouse(int $warehouseId): ?StockSummary
    {
        return $this->stockSummaries()
            ->where('warehouse_id', $warehouseId)
            ->first();
    }

    /**
     * Check if product has enough stock in warehouse.
     */
    public function hasAvailableStock(int $warehouseId, float $quantity): bool
    {
        $stock = $this->getStockInWarehouse($warehouseId);
        
        if (!$stock) {
            return false;
        }
        
        return $stock->available_stock >= $quantity;
    }

    /**
     * Find by SKU code.
     */
    public static function findBySku(string $skuCode): ?self
    {
        return static::where('sku_code', $skuCode)->first();
    }
}
