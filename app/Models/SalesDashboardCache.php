<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SalesDashboardCache extends Model
{
    use HasFactory;

    // No timestamps
    public $timestamps = false;

    protected $fillable = [
        'cache_key',
        'cache_data',
        'period_type',
        'filter_hash',
        'cached_at',
        'expires_at',
        'hit_count',
    ];

    protected $casts = [
        'cache_data' => 'array',
        'cached_at' => 'datetime',
        'expires_at' => 'datetime',
        'hit_count' => 'integer',
    ];

    /**
     * Scope: Not expired
     */
    public function scopeNotExpired($query)
    {
        return $query->where('expires_at', '>', now());
    }

    /**
     * Scope: Expired
     */
    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    /**
     * Scope: By period type
     */
    public function scopeByPeriodType($query, string $periodType)
    {
        return $query->where('period_type', $periodType);
    }

    /**
     * Check if cache is expired
     */
    public function isExpired(): bool
    {
        return $this->expires_at <= now();
    }

    /**
     * Increment hit count
     */
    public function incrementHitCount(): void
    {
        $this->increment('hit_count');
    }

    /**
     * Get cache data or null if expired
     */
    public function getValidData(): ?array
    {
        if ($this->isExpired()) {
            return null;
        }

        $this->incrementHitCount();
        return $this->cache_data;
    }

    /**
     * Set cache data with TTL
     */
    public static function store(string $key, array $data, string $periodType, int $ttlMinutes = 15): self
    {
        return static::updateOrCreate(
            ['cache_key' => $key],
            [
                'cache_data' => $data,
                'period_type' => $periodType,
                'filter_hash' => md5(json_encode($data)),
                'cached_at' => now(),
                'expires_at' => now()->addMinutes($ttlMinutes),
                'hit_count' => 0,
            ]
        );
    }

    /**
     * Cleanup expired cache entries
     */
    public static function cleanup(): int
    {
        return static::expired()->delete();
    }
}
