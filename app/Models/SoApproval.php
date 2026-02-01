<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class SoApproval extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'approval_code',
        'so_code',
        'so_import_code',
        'order_code',
        'source_system',
        'retailer_code',
        'retailer_name',
        'area_code',
        'branch_code',
        'so_date',
        'so_value',
        'so_items_count',
        'credit_limit',
        'current_ar',
        'available_limit',
        'over_limit_amount',
        'over_limit_percent',
        'status',
        'rejection_reason',
        'level_required',
        'current_level',
        'config_id',
        'requested_by',
        'requested_at',
        'request_note',
        'is_urgent',
        'urgent_reason',
        'level1_approved_by',
        'level1_approved_at',
        'level1_status',
        'level1_note',
        'level2_approved_by',
        'level2_approved_at',
        'level2_status',
        'level2_note',
        'level3_approved_by',
        'level3_approved_at',
        'level3_status',
        'level3_note',
        'level4_approved_by',
        'level4_approved_at',
        'level4_status',
        'level4_note',
        'final_approved_by',
        'final_approved_at',
        'synced_to_rcm',
        'synced_at',
        'sync_error',
    ];

    protected $casts = [
        'so_date' => 'date',
        'so_value' => 'decimal:2',
        'credit_limit' => 'decimal:2',
        'current_ar' => 'decimal:2',
        'available_limit' => 'decimal:2',
        'over_limit_amount' => 'decimal:2',
        'over_limit_percent' => 'decimal:2',
        'level_required' => 'integer',
        'current_level' => 'integer',
        'requested_at' => 'datetime',
        'level1_approved_at' => 'datetime',
        'level2_approved_at' => 'datetime',
        'level3_approved_at' => 'datetime',
        'level4_approved_at' => 'datetime',
        'final_approved_at' => 'datetime',
        'synced_at' => 'datetime',
        'is_urgent' => 'boolean',
        'synced_to_rcm' => 'boolean',
    ];

    // Status constants
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_LEVEL1_PENDING = 'LEVEL1_PENDING';
    public const STATUS_LEVEL1_APPROVED = 'LEVEL1_APPROVED';
    public const STATUS_LEVEL2_PENDING = 'LEVEL2_PENDING';
    public const STATUS_LEVEL2_APPROVED = 'LEVEL2_APPROVED';
    public const STATUS_LEVEL3_PENDING = 'LEVEL3_PENDING';
    public const STATUS_LEVEL3_APPROVED = 'LEVEL3_APPROVED';
    public const STATUS_LEVEL4_PENDING = 'LEVEL4_PENDING';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_CANCELLED = 'CANCELLED';

    // Source system constants
    public const SOURCE_SO_IMPORT = 'SO_IMPORT';
    public const SOURCE_ORDERTAKE = 'ORDERTAKE';
    public const SOURCE_LUCIA = 'LUCIA';

    // Relationships
    public function config(): BelongsTo
    {
        return $this->belongsTo(SoApprovalConfig::class, 'config_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function level1Approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'level1_approved_by');
    }

    public function level2Approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'level2_approved_by');
    }

    public function level3Approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'level3_approved_by');
    }

    public function level4Approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'level4_approved_by');
    }

    public function finalApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'final_approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SoApprovalItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(SoApprovalHistory::class)->orderBy('created_at', 'desc');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->whereIn('status', [
            self::STATUS_PENDING,
            self::STATUS_LEVEL1_PENDING,
            self::STATUS_LEVEL2_PENDING,
            self::STATUS_LEVEL3_PENDING,
            self::STATUS_LEVEL4_PENDING,
        ]);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function scopeUrgent($query)
    {
        return $query->where('is_urgent', true);
    }

    public function scopeForLevel($query, int $level)
    {
        $status = match ($level) {
            1 => self::STATUS_LEVEL1_PENDING,
            2 => self::STATUS_LEVEL2_PENDING,
            3 => self::STATUS_LEVEL3_PENDING,
            4 => self::STATUS_LEVEL4_PENDING,
            default => null,
        };

        return $status ? $query->where('status', $status) : $query;
    }

    public function scopeNotSynced($query)
    {
        return $query->where('synced_to_rcm', false);
    }

    // Helper methods
    public static function generateApprovalCode(): string
    {
        $prefix = 'APPR';
        $date = now()->format('Ymd');
        $sequence = self::whereDate('created_at', now())->count() + 1;
        
        return sprintf('%s-%s-%04d', $prefix, $date, $sequence);
    }

    public function isPending(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_LEVEL1_PENDING,
            self::STATUS_LEVEL2_PENDING,
            self::STATUS_LEVEL3_PENDING,
            self::STATUS_LEVEL4_PENDING,
        ]);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function canBeApprovedBy(User $user): bool
    {
        // Check if the current level matches user's approval capability
        $userLevel = $user->getApprovalLevel(); // Implement this in User model
        $pendingLevel = $this->getPendingLevel();
        
        return $pendingLevel && $userLevel >= $pendingLevel;
    }

    public function getPendingLevel(): ?int
    {
        return match ($this->status) {
            self::STATUS_LEVEL1_PENDING => 1,
            self::STATUS_LEVEL2_PENDING => 2,
            self::STATUS_LEVEL3_PENDING => 3,
            self::STATUS_LEVEL4_PENDING => 4,
            default => null,
        };
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Pending',
            self::STATUS_LEVEL1_PENDING => 'Menunggu Approval Supervisor',
            self::STATUS_LEVEL1_APPROVED => 'Approved by Supervisor',
            self::STATUS_LEVEL2_PENDING => 'Menunggu Approval Area Manager',
            self::STATUS_LEVEL2_APPROVED => 'Approved by Area Manager',
            self::STATUS_LEVEL3_PENDING => 'Menunggu Approval Finance',
            self::STATUS_LEVEL3_APPROVED => 'Approved by Finance',
            self::STATUS_LEVEL4_PENDING => 'Menunggu Approval Director',
            self::STATUS_APPROVED => 'Fully Approved',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_CANCELLED => 'Cancelled',
            default => 'Unknown',
        };
    }

    public function getStatusColor(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'success',
            self::STATUS_REJECTED => 'danger',
            self::STATUS_CANCELLED => 'gray',
            default => 'warning',
        };
    }

    /**
     * Submit approval request
     */
    public function submit(): void
    {
        $this->status = match ($this->level_required) {
            1 => self::STATUS_LEVEL1_PENDING,
            2 => self::STATUS_LEVEL2_PENDING,
            3 => self::STATUS_LEVEL3_PENDING,
            4 => self::STATUS_LEVEL4_PENDING,
            default => self::STATUS_LEVEL1_PENDING,
        };
        
        // If level_required > 1, start from level 1
        if ($this->level_required > 1) {
            $this->status = self::STATUS_LEVEL1_PENDING;
        }
        
        $this->current_level = 1;
        $this->save();

        $this->logHistory('SUBMITTED', null, self::STATUS_PENDING, $this->status);
    }

    /**
     * Approve at current level
     */
    public function approve(int $level, ?string $note = null): bool
    {
        $user = Auth::user();
        $fromStatus = $this->status;
        
        // Update level-specific fields
        $this->{"level{$level}_approved_by"} = $user->id;
        $this->{"level{$level}_approved_at"} = now();
        $this->{"level{$level}_status"} = 'APPROVED';
        $this->{"level{$level}_note"} = $note;

        // Determine next status
        if ($level >= $this->level_required) {
            // Final approval
            $this->status = self::STATUS_APPROVED;
            $this->final_approved_by = $user->id;
            $this->final_approved_at = now();
        } else {
            // Move to next level
            $nextLevel = $level + 1;
            $this->status = match ($nextLevel) {
                2 => self::STATUS_LEVEL2_PENDING,
                3 => self::STATUS_LEVEL3_PENDING,
                4 => self::STATUS_LEVEL4_PENDING,
                default => self::STATUS_APPROVED,
            };
            $this->current_level = $nextLevel;
        }

        $this->save();

        $this->logHistory('APPROVED', $level, $fromStatus, $this->status, $note);

        return true;
    }

    /**
     * Reject at current level
     */
    public function reject(int $level, string $reason): bool
    {
        $user = Auth::user();
        $fromStatus = $this->status;

        $this->{"level{$level}_approved_by"} = $user->id;
        $this->{"level{$level}_approved_at"} = now();
        $this->{"level{$level}_status"} = 'REJECTED';
        $this->{"level{$level}_note"} = $reason;

        $this->status = self::STATUS_REJECTED;
        $this->rejection_reason = $reason;
        $this->save();

        $this->logHistory('REJECTED', $level, $fromStatus, $this->status, $reason);

        return true;
    }

    /**
     * Single-level approve (simplified - no multi-level)
     */
    public function approveSingle(?string $note = null): bool
    {
        $user = Auth::user();
        $fromStatus = $this->status;
        
        // Update level 1 fields (for record keeping)
        $this->level1_approved_by = $user->id;
        $this->level1_approved_at = now();
        $this->level1_status = 'APPROVED';
        $this->level1_note = $note;
        
        // Directly set to final approved
        $this->status = self::STATUS_APPROVED;
        $this->final_approved_by = $user->id;
        $this->final_approved_at = now();
        $this->current_level = 1;
        $this->level_required = 1;
        
        $this->save();

        $this->logHistory('APPROVED', 1, $fromStatus, $this->status, $note);

        return true;
    }

    /**
     * Single-level reject (simplified - no multi-level)
     */
    public function rejectSingle(string $reason): bool
    {
        $user = Auth::user();
        $fromStatus = $this->status;

        // Update level 1 fields (for record keeping)
        $this->level1_approved_by = $user->id;
        $this->level1_approved_at = now();
        $this->level1_status = 'REJECTED';
        $this->level1_note = $reason;

        $this->status = self::STATUS_REJECTED;
        $this->rejection_reason = $reason;
        $this->save();

        $this->logHistory('REJECTED', 1, $fromStatus, $this->status, $reason);

        return true;
    }

    /**
     * Log history entry
     */
    protected function logHistory(
        string $actionType,
        ?int $level = null,
        ?string $fromStatus = null,
        ?string $toStatus = null,
        ?string $note = null
    ): void {
        $user = Auth::user();

        $this->histories()->create([
            'action_type' => $actionType,
            'approval_level' => $level,
            'action_by' => $user?->id,
            'action_by_name' => $user?->name,
            'action_by_role' => $user?->role,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    // Boot method for auto-generate code
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->approval_code)) {
                $model->approval_code = self::generateApprovalCode();
            }
            if (empty($model->requested_at)) {
                $model->requested_at = now();
            }
        });
    }
}
