<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockSyncLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'sync_type',
        'status',
        'records_fetched',
        'records_updated',
        'records_created',
        'records_skipped',
        'started_at',
        'completed_at',
        'duration_seconds',
        'error_message',
        'error_details',
        'triggered_by',
        'metadata',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'error_details' => 'array',
        'metadata' => 'array',
    ];

    /**
     * Start a new sync log.
     */
    public static function startSync(string $type, string $triggeredBy = 'scheduler'): self
    {
        return static::create([
            'sync_type' => $type,
            'status' => 'started',
            'started_at' => now(),
            'triggered_by' => $triggeredBy,
        ]);
    }

    /**
     * Mark sync as running with fetched count.
     */
    public function markRunning(int $recordsFetched): void
    {
        $this->update([
            'status' => 'running',
            'records_fetched' => $recordsFetched,
        ]);
    }

    /**
     * Mark sync as completed.
     */
    public function markCompleted(int $created = 0, int $updated = 0, int $skipped = 0): void
    {
        $completedAt = now();
        $duration = $completedAt->diffInSeconds($this->started_at);
        
        $this->update([
            'status' => 'completed',
            'records_created' => $created,
            'records_updated' => $updated,
            'records_skipped' => $skipped,
            'completed_at' => $completedAt,
            'duration_seconds' => $duration,
        ]);
    }

    /**
     * Mark sync as failed.
     */
    public function markFailed(string $message, ?array $details = null): void
    {
        $completedAt = now();
        $duration = $completedAt->diffInSeconds($this->started_at);
        
        $this->update([
            'status' => 'failed',
            'error_message' => $message,
            'error_details' => $details,
            'completed_at' => $completedAt,
            'duration_seconds' => $duration,
        ]);
    }

    /**
     * Add metadata to the log.
     */
    public function addMetadata(array $data): void
    {
        $metadata = $this->metadata ?? [];
        $this->update([
            'metadata' => array_merge($metadata, $data),
        ]);
    }

    /**
     * Scope to get recent logs.
     */
    public function scopeRecent($query, int $days = 7)
    {
        return $query->where('started_at', '>=', now()->subDays($days));
    }

    /**
     * Scope to get failed syncs.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope to get completed syncs.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Get the last successful sync.
     */
    public static function getLastSuccessfulSync(): ?self
    {
        return static::completed()
            ->latest('completed_at')
            ->first();
    }

    /**
     * Get the last sync (any status).
     */
    public static function getLastSync(): ?self
    {
        return static::latest('started_at')->first();
    }

    /**
     * Check if a sync is currently running.
     */
    public static function isSyncRunning(): bool
    {
        return static::whereIn('status', ['started', 'running'])
            ->where('started_at', '>=', now()->subHours(1)) // Timeout after 1 hour
            ->exists();
    }

    /**
     * Get status badge color.
     */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'completed' => 'success',
            'failed' => 'danger',
            'running' => 'info',
            'started' => 'warning',
            default => 'gray',
        };
    }

    /**
     * Get formatted duration.
     */
    public function getFormattedDurationAttribute(): string
    {
        if (!$this->duration_seconds) {
            return '-';
        }
        
        if ($this->duration_seconds < 60) {
            return $this->duration_seconds . 's';
        }
        
        $minutes = floor($this->duration_seconds / 60);
        $seconds = $this->duration_seconds % 60;
        
        return "{$minutes}m {$seconds}s";
    }
}
