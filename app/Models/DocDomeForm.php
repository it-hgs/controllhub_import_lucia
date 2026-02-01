<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documentation: Form & UI
 * 
 * Stores documentation about forms, UI components, and user interactions.
 * Used by AI and developers to understand the admin panel structure.
 */
class DocDomeForm extends Model
{
    protected $table = 'doc_dome_forms';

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
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
