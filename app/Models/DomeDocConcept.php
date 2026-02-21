<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documentation: Architecture & Concepts
 * 
 * Stores documentation about architecture decisions, design patterns,
 * analysis results, and conceptual documentation.
 * Used by AI and developers to understand the "why" behind the code.
 * 
 * Naming Convention: dome_doc_*
 * - dome_    : Application namespace (DOME)
 * - doc_     : Category (documentation)
 * - concepts : Entity name
 */
class DomeDocConcept extends Model
{
    protected $table = 'dome_doc_concepts';

    protected $fillable = [
        'slug',
        'title',
        'category', // architecture, pattern, decision, analysis
        'summary',
        'context',
        'solution',
        'implementation',
        'tradeoffs',
        'references',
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

    /**
     * Available categories for concepts
     */
    public static function categories(): array
    {
        return [
            'architecture' => 'Architecture',
            'pattern' => 'Design Pattern',
            'decision' => 'Decision Record',
            'analysis' => 'Analysis',
            'finding' => 'Finding/Discovery',
            'rule' => 'Business Rule',
        ];
    }
}
