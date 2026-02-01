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
 */
class DocDomeWorkflow extends Model
{
    protected $table = 'doc_dome_workflows';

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
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
