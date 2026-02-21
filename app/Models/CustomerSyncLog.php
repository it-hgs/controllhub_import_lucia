<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CustomerSyncLog extends Model
{
    use HasFactory;

    // Immutable - no updated_at
    const UPDATED_AT = null;

    protected $fillable = [
        'customer_id',
        'retailer_code',
        'import_id',
        'action',
        'source',
        'field_name',
        'old_value',
        'new_value',
        'changed_by',
        'ip_address',
        'user_agent',
        'notes',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Get the customer this log belongs to
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the import that created this log (if any)
     */
    public function import(): BelongsTo
    {
        return $this->belongsTo(CustomerImport::class, 'import_id');
    }

    /**
     * Get the user who made the change
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * Scope: By customer
     */
    public function scopeForCustomer($query, int $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    /**
     * Scope: By action
     */
    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope: By source
     */
    public function scopeFromSource($query, string $source)
    {
        return $query->where('source', $source);
    }

    /**
     * Scope: Field updates only (excluding create actions)
     */
    public function scopeFieldUpdates($query)
    {
        return $query->whereNotNull('field_name');
    }

    /**
     * Scope: Recent logs
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Get formatted change description
     */
    public function getChangeDescriptionAttribute(): string
    {
        if ($this->action === 'created') {
            return "Customer created from {$this->source}";
        }

        if ($this->action === 'verified') {
            return "Data verified as correct";
        }

        if ($this->action === 'archived') {
            return "Customer archived";
        }

        // For updates
        if ($this->field_name) {
            $fieldLabel = str_replace('_', ' ', $this->field_name);
            $fieldLabel = ucwords($fieldLabel);
            
            return "{$fieldLabel}: {$this->old_value} → {$this->new_value}";
        }

        return "Customer updated";
    }

    /**
     * Get action badge color
     */
    public function getActionColorAttribute(): string
    {
        return match ($this->action) {
            'created' => 'success',
            'updated' => 'info',
            'verified' => 'primary',
            'archived' => 'warning',
            default => 'gray',
        };
    }

    /**
     * Get action icon
     */
    public function getActionIconAttribute(): string
    {
        return match ($this->action) {
            'created' => 'heroicon-o-plus-circle',
            'updated' => 'heroicon-o-pencil',
            'verified' => 'heroicon-o-check-badge',
            'archived' => 'heroicon-o-archive-box',
            default => 'heroicon-o-document',
        };
    }
}
