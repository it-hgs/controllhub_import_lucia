<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SalesDashboardView extends Model
{
    use HasFactory;

    // No updated_at
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'dashboard_type',
        'filters_applied',
        'export_format',
        'file_size',
        'viewed_at',
    ];

    protected $casts = [
        'filters_applied' => 'array',
        'file_size' => 'integer',
        'viewed_at' => 'datetime',
    ];

    /**
     * Get the user who viewed the dashboard
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope: By user
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope: By dashboard type
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('dashboard_type', $type);
    }

    /**
     * Scope: Exports only
     */
    public function scopeExportsOnly($query)
    {
        return $query->where('dashboard_type', 'export');
    }

    /**
     * Scope: Recent views
     */
    public function scopeRecent($query, int $days = 7)
    {
        return $query->where('viewed_at', '>=', now()->subDays($days));
    }

    /**
     * Log dashboard view
     */
    public static function logView(
        int $userId,
        string $dashboardType,
        ?array $filters = null,
        ?string $exportFormat = null,
        ?int $fileSize = null
    ): self {
        return static::create([
            'user_id' => $userId,
            'dashboard_type' => $dashboardType,
            'filters_applied' => $filters,
            'export_format' => $exportFormat,
            'file_size' => $fileSize,
            'viewed_at' => now(),
        ]);
    }

    /**
     * Get usage statistics
     */
    public static function getUsageStats(int $days = 30): array
    {
        $views = static::where('viewed_at', '>=', now()->subDays($days))->get();

        return [
            'total_views' => $views->count(),
            'unique_users' => $views->pluck('user_id')->unique()->count(),
            'total_exports' => $views->where('dashboard_type', 'export')->count(),
            'by_type' => $views->groupBy('dashboard_type')->map->count(),
            'by_format' => $views->whereNotNull('export_format')
                ->groupBy('export_format')->map->count(),
            'daily_views' => $views->groupBy(fn($v) => $v->viewed_at->format('Y-m-d'))
                ->map->count()
                ->sortKeys(),
        ];
    }

    /**
     * Get popular filters
     */
    public static function getPopularFilters(int $limit = 10): array
    {
        return static::whereNotNull('filters_applied')
            ->get()
            ->pluck('filters_applied')
            ->filter()
            ->take($limit)
            ->toArray();
    }
}
