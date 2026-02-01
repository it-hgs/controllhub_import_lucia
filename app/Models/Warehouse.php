<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'rcm_codes',
        'type',
        'address',
        'city',
        'is_active',
    ];

    protected $casts = [
        'rcm_codes' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get the stock summaries for this warehouse.
     */
    public function stockSummaries(): HasMany
    {
        return $this->hasMany(StockSummary::class);
    }

    /**
     * Scope to get only active warehouses.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Get total stock value for this warehouse.
     */
    public function getTotalStockAttribute(): float
    {
        return $this->stockSummaries()->sum('current_stock');
    }

    /**
     * Get total available stock for this warehouse.
     */
    public function getAvailableStockAttribute(): float
    {
        return $this->stockSummaries()
            ->selectRaw('SUM(current_stock - reserved_stock) as available')
            ->value('available') ?? 0;
    }

    /**
     * Get count of low stock items.
     */
    public function getLowStockCountAttribute(): int
    {
        return $this->stockSummaries()
            ->whereRaw('(current_stock - reserved_stock) < min_stock_level')
            ->where('min_stock_level', '>', 0)
            ->count();
    }

    /**
     * Find warehouse by RCM rec_comcode.
     */
    public static function findByRcmCode(string $rcmCode): ?self
    {
        return static::active()
            ->get()
            ->first(function ($warehouse) use ($rcmCode) {
                return in_array($rcmCode, $warehouse->rcm_codes ?? []);
            });
    }

    /**
     * Get a mapping of all RCM codes to warehouse IDs.
     * Useful for bulk operations.
     */
    public static function getRcmCodeMapping(): array
    {
        $mapping = [];
        
        foreach (static::active()->get() as $warehouse) {
            foreach ($warehouse->rcm_codes ?? [] as $rcmCode) {
                $mapping[$rcmCode] = $warehouse->id;
            }
        }
        
        return $mapping;
    }
}
