<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SalesTarget extends Model
{
    use HasFactory;

    protected $fillable = [
        'target_period',
        'target_type',
        'target_entity_id',
        'entity_name',
        'target_amount',
        'achieved_amount',
        'achievement_percentage',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'target_amount' => 'decimal:2',
        'achieved_amount' => 'decimal:2',
        'achievement_percentage' => 'decimal:2',
    ];

    /**
     * Get the user who created this target
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated this target
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope: By period
     */
    public function scopeForPeriod($query, string $period)
    {
        return $query->where('target_period', $period);
    }

    /**
     * Scope: By type
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('target_type', $type);
    }

    /**
     * Scope: Company-wide targets
     */
    public function scopeCompanyWide($query)
    {
        return $query->where('target_type', 'company')
            ->whereNull('target_entity_id');
    }

    /**
     * Scope: Current month
     */
    public function scopeCurrentMonth($query)
    {
        return $query->where('target_period', now()->format('Y-m'));
    }

    /**
     * Get achievement status color
     */
    public function getStatusColorAttribute(): string
    {
        if ($this->achievement_percentage >= 100) {
            return 'success'; // Green
        } elseif ($this->achievement_percentage >= 80) {
            return 'warning'; // Yellow
        } else {
            return 'danger'; // Red
        }
    }

    /**
     * Get achievement status label
     */
    public function getStatusLabelAttribute(): string
    {
        if ($this->achievement_percentage >= 100) {
            return 'Target Tercapai';
        } elseif ($this->achievement_percentage >= 80) {
            return 'Hampir Tercapai';
        } else {
            return 'Perlu Peningkatan';
        }
    }

    /**
     * Get formatted target amount
     */
    public function getFormattedTargetAttribute(): string
    {
        return 'Rp ' . number_format($this->target_amount, 0, ',', '.');
    }

    /**
     * Get formatted achieved amount
     */
    public function getFormattedAchievedAttribute(): string
    {
        return 'Rp ' . number_format($this->achieved_amount, 0, ',', '.');
    }

    /**
     * Get remaining to target
     */
    public function getRemainingAttribute(): float
    {
        return max(0, $this->target_amount - $this->achieved_amount);
    }

    /**
     * Get formatted remaining
     */
    public function getFormattedRemainingAttribute(): string
    {
        return 'Rp ' . number_format($this->remaining, 0, ',', '.');
    }

    /**
     * Calculate and update achievement
     */
    public function updateAchievement(float $achievedAmount): void
    {
        $this->achieved_amount = $achievedAmount;
        $this->achievement_percentage = $this->target_amount > 0
            ? ($achievedAmount / $this->target_amount) * 100
            : 0;
        $this->save();
    }
}
