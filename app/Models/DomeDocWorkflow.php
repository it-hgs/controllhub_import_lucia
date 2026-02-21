<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documentation: Workflow & Process
 * 
 * Stores documentation about business processes, system workflows,
 * and operational procedures. Used by AI and developers to understand
 * how the system works.
 * 
 * Naming Convention: dome_doc_*
 * - dome_     : Application namespace (DOME)
 * - doc_      : Category (documentation)
 * - workflows : Entity name
 */
class DomeDocWorkflow extends Model
{
    protected $table = 'dome_doc_workflows';

    protected $fillable = [
        'slug',
        'title',
        'summary',
        'trigger',
        'steps',
        'validations',
        'error_handling',
        'related_code',
        'notes',
        'metadata',
        'updated_by',
        'doc_updated_at',
    ];

    protected $casts = [
        'steps' => 'array',
        'metadata' => 'array',
        'doc_updated_at' => 'datetime',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
