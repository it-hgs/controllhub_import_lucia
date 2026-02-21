<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documentation: Entity Relationship Diagram
 * 
 * Stores ERD diagrams and relationship documentation.
 * Supports multiple diagram formats: Mermaid, DBML, PlantUML
 * 
 * Naming Convention: dome_doc_*
 * - dome_   : Application namespace (DOME)
 * - doc_    : Category (documentation)
 * - erds    : Entity name
 * 
 * Relationships JSON Structure:
 * [
 *   {
 *     "from_table": "sales_invoice_heads",
 *     "from_column": "id",
 *     "to_table": "sales_invoice_details",
 *     "to_column": "invoice_head_id",
 *     "type": "one_to_many",
 *     "description": "Invoice has many detail lines"
 *   }
 * ]
 * 
 * Entities JSON Structure:
 * [
 *   {
 *     "table": "sales_invoice_heads",
 *     "alias": "Invoice Header",
 *     "connection": "mysql",
 *     "key_columns": ["id", "invoice_number"]
 *   }
 * ]
 */
class DomeDocErd extends Model
{
    protected $table = 'dome_doc_erds';

    protected $fillable = [
        'slug',
        'title',
        'scope',
        'description',
        'mermaid',
        'dbml',
        'plantuml',
        'entities',
        'relationships',
        'notes',
        'metadata',
        'updated_by',
        'doc_updated_at',
    ];

    protected $casts = [
        'entities' => 'array',
        'relationships' => 'array',
        'metadata' => 'array',
        'doc_updated_at' => 'datetime',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Available scope types
     */
    public static function scopes(): array
    {
        return [
            'full' => 'Full Database',
            'module' => 'Module/Feature',
            'subset' => 'Subset/Custom',
        ];
    }

    /**
     * Generate Mermaid ERD from relationships
     */
    public function generateMermaid(): string
    {
        if (!$this->relationships) return '';

        $lines = ['erDiagram'];
        
        foreach ($this->relationships as $rel) {
            $cardinality = match($rel['type'] ?? 'one_to_many') {
                'one_to_one' => '||--||',
                'one_to_many' => '||--o{',
                'many_to_one' => '}o--||',
                'many_to_many' => '}o--o{',
                default => '||--o{',
            };
            
            $lines[] = "    {$rel['from_table']} {$cardinality} {$rel['to_table']} : \"{$rel['description']}\"";
        }

        return implode("\n", $lines);
    }

    /**
     * Generate DBML from relationships
     */
    public function generateDbml(): string
    {
        if (!$this->entities || !$this->relationships) return '';

        $lines = [];
        
        // Tables
        foreach ($this->entities as $entity) {
            $lines[] = "Table {$entity['table']} {";
            foreach ($entity['key_columns'] ?? [] as $col) {
                $lines[] = "  {$col}";
            }
            $lines[] = "}";
            $lines[] = "";
        }

        // Relationships
        foreach ($this->relationships as $rel) {
            $refType = match($rel['type'] ?? 'one_to_many') {
                'one_to_one' => '-',
                'one_to_many' => '<',
                'many_to_one' => '>',
                'many_to_many' => '<>',
                default => '<',
            };
            $lines[] = "Ref: {$rel['from_table']}.{$rel['from_column']} {$refType} {$rel['to_table']}.{$rel['to_column']}";
        }

        return implode("\n", $lines);
    }

    /**
     * Get tables involved in this ERD
     */
    public function getTableNames(): array
    {
        if (!$this->entities) return [];
        return array_column($this->entities, 'table');
    }

    /**
     * Add a relationship
     */
    public function addRelationship(
        string $fromTable,
        string $fromColumn,
        string $toTable,
        string $toColumn,
        string $type = 'one_to_many',
        string $description = ''
    ): self {
        $relationships = $this->relationships ?? [];
        
        $relationships[] = [
            'from_table' => $fromTable,
            'from_column' => $fromColumn,
            'to_table' => $toTable,
            'to_column' => $toColumn,
            'type' => $type,
            'description' => $description,
        ];

        $this->relationships = $relationships;
        return $this;
    }

    /**
     * Add an entity
     */
    public function addEntity(
        string $table,
        string $alias = '',
        string $connection = 'mysql',
        array $keyColumns = []
    ): self {
        $entities = $this->entities ?? [];
        
        $entities[] = [
            'table' => $table,
            'alias' => $alias ?: $table,
            'connection' => $connection,
            'key_columns' => $keyColumns,
        ];

        $this->entities = $entities;
        return $this;
    }
}
