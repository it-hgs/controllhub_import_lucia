<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'retailer_code',
        'name',
        'address',
        'city',
        'province',
        'postal_code',
        'phone',
        'mobile',
        'email',
        'pic_name',
        'latitude',
        'longitude',
        'credit_limit',
        'store_type',
        'customer_type',
        'tax_id',
        'is_active',
        'notes',
        // Sync fields
        'source',
        'synced_at',
        'sync_status',
        'last_verified_at',
        'verified_by',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'credit_limit' => 'decimal:2',
        'is_active' => 'boolean',
        'synced_at' => 'datetime',
        'last_verified_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the user who verified this customer
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Get all sync logs for this customer
     */
    public function syncLogs(): HasMany
    {
        return $this->hasMany(CustomerSyncLog::class);
    }

    /**
     * Get recent sync logs (last 10)
     */
    public function recentSyncLogs(): HasMany
    {
        return $this->syncLogs()->latest()->limit(10);
    }

    /**
     * Get imports related to this customer
     */
    public function imports(): HasMany
    {
        return $this->hasMany(CustomerImport::class, 'existing_customer_id');
    }

    /**
     * Scope: Only active customers
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: By source
     */
    public function scopeFromSource($query, string $source)
    {
        return $query->where('source', $source);
    }

    /**
     * Scope: By sync status
     */
    public function scopeBySyncStatus($query, string $status)
    {
        return $query->where('sync_status', $status);
    }

    /**
     * Check if customer needs data verification
     * (not verified in last 90 days)
     */
    public function needsVerification(): bool
    {
        if (! $this->last_verified_at) {
            return true;
        }

        return $this->last_verified_at->diffInDays(now()) > 90;
    }

    /**
     * Get formatted credit limit
     */
    public function getFormattedCreditLimitAttribute(): string
    {
        return 'Rp ' . number_format($this->credit_limit, 0, ',', '.');
    }

    /**
     * Get display address
     */
    public function getFullAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address,
            $this->city,
            $this->province,
            $this->postal_code,
        ]);

        return implode(', ', $parts);
    }
}
