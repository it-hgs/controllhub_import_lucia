<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Master SKU Replacement
 * 
 * Menyimpan data SKU lama yang sudah tidak aktif dan mapping ke SKU penggantinya.
 * Digunakan untuk validasi di Vendor SO agar bisa memberikan warning/suggestion.
 */
class SkuReplacement extends Model
{
    protected $fillable = [
        'old_sku',
        'old_sku_description',
        'new_sku',
        'new_sku_description',
        'business',
        'reason',
        'status',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Status options for SKU replacement
     */
    const STATUS_INACTIVE = 'inactive';       // SKU tidak aktif tapi tidak ada pengganti
    const STATUS_REPLACED = 'replaced';       // SKU sudah diganti dengan SKU baru
    const STATUS_DISCONTINUED = 'discontinued'; // SKU dihentikan sepenuhnya

    /**
     * Get status options for form select
     */
    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_INACTIVE => 'Tidak Aktif',
            self::STATUS_REPLACED => 'Digantikan SKU Baru',
            self::STATUS_DISCONTINUED => 'Dihentikan (Discontinued)',
        ];
    }

    /**
     * Get status color for badges
     */
    public function getStatusColor(): string
    {
        return match($this->status) {
            self::STATUS_INACTIVE => 'warning',
            self::STATUS_REPLACED => 'info',
            self::STATUS_DISCONTINUED => 'danger',
            default => 'gray',
        };
    }

    /**
     * Get status icon
     */
    public function getStatusIcon(): string
    {
        return match($this->status) {
            self::STATUS_INACTIVE => '⚠️',
            self::STATUS_REPLACED => '🔄',
            self::STATUS_DISCONTINUED => '❌',
            default => '❓',
        };
    }

    /**
     * User who created this record
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * User who last updated this record
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Auto set created_by and updated_by
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (Auth::check()) {
                $model->created_by = Auth::id();
                $model->updated_by = Auth::id();
            }
        });

        static::updating(function ($model) {
            if (Auth::check()) {
                $model->updated_by = Auth::id();
            }
        });
    }

    /**
     * Check if a SKU is deprecated/replaced
     */
    public static function isDeprecated(string $sku, ?string $business = null): bool
    {
        $query = self::where('old_sku', $sku)
            ->where('is_active', true);

        if ($business) {
            $query->where(function ($q) use ($business) {
                $q->where('business', $business)
                  ->orWhereNull('business');
            });
        }

        return $query->exists();
    }

    /**
     * Get replacement info for a deprecated SKU
     */
    public static function getReplacementInfo(string $sku, ?string $business = null): ?self
    {
        $query = self::where('old_sku', $sku)
            ->where('is_active', true);

        if ($business) {
            $query->where(function ($q) use ($business) {
                $q->where('business', $business)
                  ->orWhereNull('business');
            });
        }

        return $query->first();
    }

    /**
     * Get all deprecated SKUs as array for quick lookup
     */
    public static function getDeprecatedSkuList(?string $business = null): array
    {
        $query = self::where('is_active', true);

        if ($business) {
            $query->where(function ($q) use ($business) {
                $q->where('business', $business)
                  ->orWhereNull('business');
            });
        }

        return $query->pluck('old_sku')->toArray();
    }

    /**
     * Scope for active replacements only
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope filter by business
     */
    public function scopeForBusiness($query, ?string $business)
    {
        if ($business) {
            return $query->where(function ($q) use ($business) {
                $q->where('business', $business)
                  ->orWhereNull('business');
            });
        }
        return $query;
    }
}
