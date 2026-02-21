<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CustomerHealthScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'customer_name',
        'rfm_score',
        'recency_score',
        'frequency_score',
        'monetary_score',
        'health_status',
        'segment',
        'last_order_date',
        'expected_next_order_date',
        'days_overdue',
        'avg_order_cycle_days',
        'total_value_6mo',
        'avg_order_value',
        'order_count_6mo',
        'potential_lost_revenue',
        'last_calculated_at',
    ];

    protected $casts = [
        'rfm_score' => 'decimal:1',
        'recency_score' => 'integer',
        'frequency_score' => 'integer',
        'monetary_score' => 'integer',
        'last_order_date' => 'date',
        'expected_next_order_date' => 'date',
        'days_overdue' => 'integer',
        'avg_order_cycle_days' => 'integer',
        'total_value_6mo' => 'decimal:2',
        'avg_order_value' => 'decimal:2',
        'order_count_6mo' => 'integer',
        'potential_lost_revenue' => 'decimal:2',
        'last_calculated_at' => 'datetime',
    ];

    /**
     * Scope: Healthy customers
     */
    public function scopeHealthy($query)
    {
        return $query->where('health_status', 'healthy');
    }

    /**
     * Scope: At risk customers
     */
    public function scopeAtRisk($query)
    {
        return $query->where('health_status', 'at_risk');
    }

    /**
     * Scope: Critical customers
     */
    public function scopeCritical($query)
    {
        return $query->where('health_status', 'critical');
    }

    /**
     * Scope: By segment
     */
    public function scopeBySegment($query, string $segment)
    {
        return $query->where('segment', $segment);
    }

    /**
     * Scope: Champions (RFM 9-10)
     */
    public function scopeChampions($query)
    {
        return $query->where('rfm_score', '>=', 9);
    }

    /**
     * Scope: High value (top monetary score)
     */
    public function scopeHighValue($query, int $threshold = 8)
    {
        return $query->where('monetary_score', '>=', $threshold);
    }

    /**
     * Scope: Dormant (overdue > X days)
     */
    public function scopeDormant($query, int $days = 30)
    {
        return $query->where('days_overdue', '>', $days);
    }

    /**
     * Scope: High potential lost revenue
     */
    public function scopeHighPotentialLoss($query, float $minRevenue = 1000000)
    {
        return $query->where('potential_lost_revenue', '>=', $minRevenue);
    }

    /**
     * Get status color for UI
     */
    public function getStatusColorAttribute(): string
    {
        return match ($this->health_status) {
            'healthy' => 'success',
            'at_risk' => 'warning',
            'critical' => 'danger',
            default => 'secondary',
        };
    }

    /**
     * Get status icon
     */
    public function getStatusIconAttribute(): string
    {
        return match ($this->health_status) {
            'healthy' => 'heroicon-o-check-circle',
            'at_risk' => 'heroicon-o-exclamation-triangle',
            'critical' => 'heroicon-o-x-circle',
            default => 'heroicon-o-question-mark-circle',
        };
    }

    /**
     * Get segment color
     */
    public function getSegmentColorAttribute(): string
    {
        return match ($this->segment) {
            'champion' => 'success',
            'loyal' => 'info',
            'potential' => 'warning',
            'need_attention' => 'danger',
            'hibernating' => 'gray',
            default => 'secondary',
        };
    }

    /**
     * Get formatted total value
     */
    public function getFormattedTotalValueAttribute(): string
    {
        return 'Rp ' . number_format($this->total_value_6mo, 0, ',', '.');
    }

    /**
     * Get formatted potential lost revenue
     */
    public function getFormattedPotentialLossAttribute(): string
    {
        return 'Rp ' . number_format($this->potential_lost_revenue, 0, ',', '.');
    }

    /**
     * Check if customer needs urgent attention
     */
    public function needsUrgentAttention(): bool
    {
        return $this->health_status === 'critical' 
            && $this->monetary_score >= 7 
            && $this->days_overdue > 30;
    }

    /**
     * Get priority level (1-5, 5 = highest)
     */
    public function getPriorityLevel(): int
    {
        if ($this->health_status === 'critical' && $this->monetary_score >= 8) {
            return 5; // Urgent
        } elseif ($this->health_status === 'critical' || 
                  ($this->health_status === 'at_risk' && $this->monetary_score >= 7)) {
            return 4; // High
        } elseif ($this->health_status === 'at_risk') {
            return 3; // Medium
        } elseif ($this->days_overdue > 0) {
            return 2; // Low
        }
        return 1; // Normal
    }
}
