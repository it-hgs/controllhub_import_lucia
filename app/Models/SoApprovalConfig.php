<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SoApprovalConfig extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'threshold_type',
        'min_percent',
        'max_percent',
        'min_amount',
        'max_amount',
        'approval_level',
        'approver_role',
        'priority',
        'is_active',
    ];

    protected $casts = [
        'min_percent' => 'decimal:2',
        'max_percent' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'approval_level' => 'integer',
        'priority' => 'integer',
        'is_active' => 'boolean',
    ];

    // Constants for threshold types
    public const TYPE_CREDIT_PERCENT = 'CREDIT_PERCENT';
    public const TYPE_FIXED_AMOUNT = 'FIXED_AMOUNT';
    public const TYPE_CUSTOMER_STATUS = 'CUSTOMER_STATUS';

    // Constants for approval levels
    public const LEVEL_SUPERVISOR = 1;
    public const LEVEL_AREA_MANAGER = 2;
    public const LEVEL_FINANCE = 3;
    public const LEVEL_DIRECTOR = 4;

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('threshold_type', $type);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('priority', 'asc');
    }

    // Relationships
    public function approvals()
    {
        return $this->hasMany(SoApproval::class, 'config_id');
    }

    // Helper methods
    public static function getLevelName(int $level): string
    {
        return match ($level) {
            self::LEVEL_SUPERVISOR => 'Supervisor',
            self::LEVEL_AREA_MANAGER => 'Area Manager',
            self::LEVEL_FINANCE => 'Finance',
            self::LEVEL_DIRECTOR => 'Director',
            default => 'Unknown',
        };
    }

    public static function getThresholdTypes(): array
    {
        return [
            self::TYPE_CREDIT_PERCENT => 'Credit Limit Percentage',
            self::TYPE_FIXED_AMOUNT => 'Fixed Amount',
            self::TYPE_CUSTOMER_STATUS => 'Customer Status',
        ];
    }

    /**
     * Find matching config for a given SO
     */
    public static function findMatchingConfig(
        float $overLimitPercent,
        float $soValue,
        ?string $customerStatus = null
    ): ?self {
        // First check by priority: fixed amount rules
        $amountConfig = self::active()
            ->byType(self::TYPE_FIXED_AMOUNT)
            ->where('min_amount', '<=', $soValue)
            ->where(function ($q) use ($soValue) {
                $q->whereNull('max_amount')
                    ->orWhere('max_amount', '>=', $soValue);
            })
            ->ordered()
            ->first();

        if ($amountConfig) {
            return $amountConfig;
        }

        // Then check credit limit percentage
        if ($overLimitPercent > 0) {
            $creditConfig = self::active()
                ->byType(self::TYPE_CREDIT_PERCENT)
                ->where('min_percent', '<=', $overLimitPercent)
                ->where(function ($q) use ($overLimitPercent) {
                    $q->whereNull('max_percent')
                        ->orWhere('max_percent', '>=', $overLimitPercent);
                })
                ->ordered()
                ->first();

            if ($creditConfig) {
                return $creditConfig;
            }
        }

        return null;
    }
}
