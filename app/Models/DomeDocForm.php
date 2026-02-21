<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documentation: Form & UI
 * 
 * Stores documentation about forms, UI components, and user interactions.
 * Used by AI and developers to understand the admin panel structure.
 * 
 * Naming Convention: dome_doc_*
 * - dome_  : Application namespace (DOME)
 * - doc_   : Category (documentation)
 * - forms  : Entity name
 */
class DomeDocForm extends Model
{
    protected $table = 'dome_doc_forms';

    protected $fillable = [
        'slug',
        'title',
        'resource_class',
        'purpose',
        'fields_doc',
        'validations',
        'actions_doc',
        'dependencies',
        'notes',
        'metadata',
        'updated_by',
        'doc_updated_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'doc_updated_at' => 'datetime',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
