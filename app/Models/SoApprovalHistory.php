<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoApprovalHistory extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'so_approval_id',
        'action_type',
        'approval_level',
        'action_by',
        'action_by_name',
        'action_by_role',
        'from_status',
        'to_status',
        'note',
        'metadata',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'approval_level' => 'integer',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    // Action type constants
    public const ACTION_CREATED = 'CREATED';
    public const ACTION_SUBMITTED = 'SUBMITTED';
    public const ACTION_APPROVED = 'APPROVED';
    public const ACTION_REJECTED = 'REJECTED';
    public const ACTION_ESCALATED = 'ESCALATED';
    public const ACTION_CANCELLED = 'CANCELLED';
    public const ACTION_RESUBMITTED = 'RESUBMITTED';
    public const ACTION_SYNCED = 'SYNCED';
    public const ACTION_VIEWED = 'VIEWED';

    // Relationships
    public function approval(): BelongsTo
    {
        return $this->belongsTo(SoApproval::class, 'so_approval_id');
    }

    public function actionByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'action_by');
    }

    // Helper methods
    public function getActionLabel(): string
    {
        return match ($this->action_type) {
            self::ACTION_CREATED => 'Request dibuat',
            self::ACTION_SUBMITTED => 'Request disubmit',
            self::ACTION_APPROVED => "Approved di Level {$this->approval_level}",
            self::ACTION_REJECTED => "Rejected di Level {$this->approval_level}",
            self::ACTION_ESCALATED => 'Di-eskalasi ke level berikutnya',
            self::ACTION_CANCELLED => 'Request dibatalkan',
            self::ACTION_RESUBMITTED => 'Request disubmit ulang',
            self::ACTION_SYNCED => 'Disinkronkan ke RCM',
            self::ACTION_VIEWED => 'Dilihat',
            default => $this->action_type,
        };
    }

    public function getActionIcon(): string
    {
        return match ($this->action_type) {
            self::ACTION_CREATED => 'heroicon-o-plus-circle',
            self::ACTION_SUBMITTED => 'heroicon-o-paper-airplane',
            self::ACTION_APPROVED => 'heroicon-o-check-circle',
            self::ACTION_REJECTED => 'heroicon-o-x-circle',
            self::ACTION_ESCALATED => 'heroicon-o-arrow-up-circle',
            self::ACTION_CANCELLED => 'heroicon-o-no-symbol',
            self::ACTION_RESUBMITTED => 'heroicon-o-arrow-path',
            self::ACTION_SYNCED => 'heroicon-o-cloud-arrow-up',
            default => 'heroicon-o-information-circle',
        };
    }

    public function getActionColor(): string
    {
        return match ($this->action_type) {
            self::ACTION_APPROVED => 'success',
            self::ACTION_REJECTED, self::ACTION_CANCELLED => 'danger',
            self::ACTION_SUBMITTED, self::ACTION_RESUBMITTED => 'primary',
            self::ACTION_SYNCED => 'info',
            default => 'gray',
        };
    }

    // Boot method for auto-set created_at
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->created_at)) {
                $model->created_at = now();
            }
        });
    }
}
