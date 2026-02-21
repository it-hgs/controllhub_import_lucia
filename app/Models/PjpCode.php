<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class PjpCode extends Model
{
    protected $fillable = [
        'code',
        'frequency_type',
        'week_type',
        'day_of_week',
        'description',
        'day_name',
        'is_active',
    ];

    protected $casts = [
        'day_of_week' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get assignments for this PJP code
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(PjpAssignment::class, 'pjp_code_id');
    }

    /**
     * Check if this PJP code is active for a given date
     */
    public function isActiveForDate(Carbon|string $date): bool
    {
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }
        
        // Check day of week (1=Monday, 6=Saturday in our system)
        // Carbon: 1=Monday, 7=Sunday
        if ($date->dayOfWeekIso !== $this->day_of_week) {
            return false;
        }

        // For weekly, always active on that day
        if ($this->frequency_type === 'weekly') {
            return true;
        }

        // For biweekly, check week type
        $weekOfMonth = $this->getWeekOfMonth($date);
        $isOddWeek = in_array($weekOfMonth, [1, 3]);
        
        if ($this->week_type === 'odd' && $isOddWeek) {
            return true;
        }
        
        if ($this->week_type === 'even' && !$isOddWeek) {
            return true;
        }

        return false;
    }

    /**
     * Get week of month (1-4) based on date
     * Week 1: 1-7, Week 2: 8-14, Week 3: 15-21, Week 4: 22-31
     */
    public function getWeekOfMonth(Carbon|string $date): int
    {
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }
        
        $day = $date->day;
        
        if ($day <= 7) return 1;
        if ($day <= 14) return 2;
        if ($day <= 21) return 3;
        return 4;
    }

    /**
     * Get all PJP codes active for today
     */
    public static function getActiveForToday(): \Illuminate\Database\Eloquent\Collection
    {
        return self::getActiveForDate(Carbon::today());
    }

    /**
     * Get all PJP codes active for a given date
     */
    public static function getActiveForDate(Carbon|string $date): \Illuminate\Database\Eloquent\Collection
    {
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }
        
        return self::where('is_active', true)
            ->get()
            ->filter(fn ($code) => $code->isActiveForDate($date));
    }

    /**
     * Get dates in a month when this PJP code is active
     */
    public function getDatesInMonth(int $year, int $month): array
    {
        $dates = [];
        $startOfMonth = Carbon::createFromDate($year, $month, 1);
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $current = $startOfMonth->copy();
        while ($current <= $endOfMonth) {
            if ($this->isActiveForDate($current)) {
                $dates[] = $current->copy();
            }
            $current->addDay();
        }

        return $dates;
    }

    /**
     * Scope: Active codes only
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Weekly codes
     */
    public function scopeWeekly($query)
    {
        return $query->where('frequency_type', 'weekly');
    }

    /**
     * Scope: Biweekly codes
     */
    public function scopeBiweekly($query)
    {
        return $query->where('frequency_type', 'biweekly');
    }
}
