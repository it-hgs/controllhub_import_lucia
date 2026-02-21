<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SalesFollowUpTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'customer_name',
        'task_type',
        'priority',
        'reason',
        'description',
        'potential_revenue',
        'assigned_to',
        'due_date',
        'status',
        'completed_at',
        'completion_notes',
        'created_by',
    ];

    protected $casts = [
        'potential_revenue' => 'decimal:2',
        'due_date' => 'date',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the user assigned to this task
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the user who created this task
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope: Pending tasks
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope: In progress tasks
     */
    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    /**
     * Scope: Completed tasks
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope: Urgent priority
     */
    public function scopeUrgent($query)
    {
        return $query->where('priority', 'urgent');
    }

    /**
     * Scope: High priority
     */
    public function scopeHighPriority($query)
    {
        return $query->whereIn('priority', ['urgent', 'high']);
    }

    /**
     * Scope: Overdue tasks
     */
    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now())
            ->whereIn('status', ['pending', 'in_progress']);
    }

    /**
     * Scope: Due today
     */
    public function scopeDueToday($query)
    {
        return $query->whereDate('due_date', today())
            ->whereIn('status', ['pending', 'in_progress']);
    }

    /**
     * Scope: For user
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('assigned_to', $userId);
    }

    /**
     * Scope: By task type
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('task_type', $type);
    }

    /**
     * Get priority color
     */
    public function getPriorityColorAttribute(): string
    {
        return match ($this->priority) {
            'urgent' => 'danger',
            'high' => 'warning',
            'medium' => 'info',
            'low' => 'gray',
            default => 'secondary',
        };
    }

    /**
     * Get priority icon
     */
    public function getPriorityIconAttribute(): string
    {
        return match ($this->priority) {
            'urgent' => 'heroicon-o-exclamation-circle',
            'high' => 'heroicon-o-arrow-up',
            'medium' => 'heroicon-o-minus',
            'low' => 'heroicon-o-arrow-down',
            default => 'heroicon-o-minus',
        };
    }

    /**
     * Get status color
     */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'warning',
            'in_progress' => 'info',
            'completed' => 'success',
            'cancelled' => 'gray',
            default => 'secondary',
        };
    }

    /**
     * Get task type label
     */
    public function getTaskTypeLabelAttribute(): string
    {
        return match ($this->task_type) {
            'call' => 'Telepon',
            'visit' => 'Kunjungan',
            'email' => 'Email',
            'cross_sell' => 'Cross-sell',
            'quote_followup' => 'Follow-up Quote',
            default => $this->task_type,
        };
    }

    /**
     * Get reason label
     */
    public function getReasonLabelAttribute(): string
    {
        return match ($this->reason) {
            'dormant' => 'Customer Dormant',
            'declining' => 'Penjualan Menurun',
            'overdue' => 'Order Terlambat',
            'cross_sell_opportunity' => 'Peluang Cross-sell',
            'quote_pending' => 'Quote Pending',
            default => $this->reason,
        };
    }

    /**
     * Get formatted potential revenue
     */
    public function getFormattedPotentialRevenueAttribute(): string
    {
        return 'Rp ' . number_format($this->potential_revenue, 0, ',', '.');
    }

    /**
     * Check if task is overdue
     */
    public function isOverdue(): bool
    {
        return $this->due_date < today() 
            && in_array($this->status, ['pending', 'in_progress']);
    }

    /**
     * Check if task is due soon (within 3 days)
     */
    public function isDueSoon(): bool
    {
        return $this->due_date <= today()->addDays(3)
            && $this->due_date >= today()
            && in_array($this->status, ['pending', 'in_progress']);
    }

    /**
     * Mark task as completed
     */
    public function markCompleted(string $notes = null): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
            'completion_notes' => $notes,
        ]);
    }

    /**
     * Assign to user
     */
    public function assignToUser(int $userId): void
    {
        $this->update([
            'assigned_to' => $userId,
            'status' => 'pending',
        ]);
    }
}
