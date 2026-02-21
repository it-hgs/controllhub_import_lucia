<?php

namespace App\Models;

use App\Models\SqlServer\Retailer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;

class PjpAssignment extends Model
{
    protected $fillable = [
        'retailer_code',
        'retailer_name',
        'sr_code',
        'sr_name',
        'pjp_code',
        'pjp_code_id',
        'original_alternate_route',
        'has_change',
        'is_synced',
        'synced_at',
        'synced_by',
        'import_batch_id',
        'imported_by',
    ];

    protected $casts = [
        'has_change' => 'boolean',
        'is_synced' => 'boolean',
        'synced_at' => 'datetime',
    ];

    /**
     * Get the PJP code relationship
     */
    public function pjpCodeRelation(): BelongsTo
    {
        return $this->belongsTo(PjpCode::class, 'pjp_code_id');
    }

    /**
     * Get the user who synced this assignment
     */
    public function syncedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'synced_by');
    }

    /**
     * Get the user who imported this assignment
     */
    public function importedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    /**
     * Alias for importedByUser relationship (used in table)
     */
    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    /**
     * Get the PJP code model (accessor for table use)
     */
    public function getPjpCodeModelAttribute(): ?PjpCode
    {
        if ($this->pjp_code_id) {
            return $this->pjpCodeRelation;
        }
        
        return PjpCode::where('code', $this->pjp_code)->first();
    }

    /**
     * Link to PJP code by code string
     */
    public function linkPjpCode(): void
    {
        if ($this->pjp_code) {
            $pjpCode = PjpCode::where('code', $this->pjp_code)->first();
            if ($pjpCode) {
                $this->pjp_code_id = $pjpCode->id;
                $this->save();
            }
        }
    }

    /**
     * Check against SQL Server and detect changes
     */
    public function detectChanges(): void
    {
        try {
            $retailer = Retailer::where('code', $this->retailer_code)->first();
            
            if ($retailer) {
                $this->original_alternate_route = $retailer->alternate_route;
                $this->has_change = strtoupper(trim($this->pjp_code)) !== strtoupper(trim($retailer->alternate_route ?? ''));
            } else {
                $this->original_alternate_route = null;
                $this->has_change = true; // New retailer, consider as change
            }
            
            $this->save();
        } catch (\Exception $e) {
            Log::warning("Failed to detect changes for retailer: {$this->retailer_code}", [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Sync PJP code to SQL Server (update alternate_route)
     */
    public function syncToSqlServer(?int $userId = null): bool
    {
        try {
            $retailer = Retailer::where('code', $this->retailer_code)->first();
            
            if (!$retailer) {
                Log::warning("Retailer not found in SQL Server: {$this->retailer_code}");
                return false;
            }

            $userId = $userId ?? auth()->id();

            $retailer->alternate_route = $this->pjp_code;
            $retailer->rec_userupdate = auth()->user()?->name ?? 'System';
            $retailer->rec_dateupdate = now();
            $retailer->save();

            $this->is_synced = true;
            $this->synced_at = now();
            $this->synced_by = $userId;
            $this->save();

            Log::info("PJP synced to SQL Server", [
                'retailer_code' => $this->retailer_code,
                'pjp_code' => $this->pjp_code,
                'user_id' => $userId,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to sync PJP to SQL Server", [
                'retailer_code' => $this->retailer_code,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Scope: Filter by PJP code
     */
    public function scopeByPjpCode($query, string $code)
    {
        return $query->where('pjp_code', $code);
    }

    /**
     * Scope: Filter by salesperson
     */
    public function scopeBySalesperson($query, string $srCode)
    {
        return $query->where('sr_code', 'like', "%{$srCode}%");
    }

    /**
     * Scope: Has changes
     */
    public function scopeHasChanges($query)
    {
        return $query->where('has_change', true);
    }

    /**
     * Scope: Not synced
     */
    public function scopeNotSynced($query)
    {
        return $query->where('is_synced', false);
    }

    /**
     * Scope: Filter by codes active today
     */
    public function scopeActiveToday($query)
    {
        $activeCodes = PjpCode::getActiveForToday()->pluck('code')->toArray();
        return $query->whereIn('pjp_code', $activeCodes);
    }
}
