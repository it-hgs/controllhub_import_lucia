<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Documentation: Database Table
 * 
 * Stores documentation about database tables, columns, relations, and indexes.
 * Used by AI and developers to understand data structure.
 * 
 * Naming Convention: dome_doc_*
 * - dome_   : Application namespace (DOME)
 * - doc_    : Category (documentation)
 * - tables  : Entity name
 * 
 * Fields JSON Structure:
 * [
 *   {
 *     "name": "column_name",
 *     "type": "string(100)",
 *     "nullable": true/false,
 *     "default": "value or null",
 *     "description": "What this column stores",
 *     "purpose": "Why this column exists",
 *     "relation": {
 *       "type": "belongs_to|has_many|foreign_key",
 *       "table": "related_table",
 *       "column": "related_column",
 *       "description": "Relationship explanation"
 *     },
 *     "validation": "Laravel validation rules",
 *     "notes": "Additional notes"
 *   }
 * ]
 */
class DomeDocTable extends Model
{
    protected $table = 'dome_doc_tables';

    protected $fillable = [
        'table_name',
        'display_name',
        'connection',
        'purpose',
        'fields',
        'columns_doc',
        'relations_doc',
        'indexes_doc',
        'notes',
        'metadata',
        'updated_by',
        'doc_updated_at',
    ];

    protected $casts = [
        'fields' => 'array',
        'metadata' => 'array',
        'doc_updated_at' => 'datetime',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Auto-detect columns from actual database table
     */
    public static function detectColumnsFromTable(string $tableName, string $connection = 'mysql'): array
    {
        $columns = Schema::connection($connection)->getColumns($tableName);
        $result = [];

        foreach ($columns as $column) {
            $result[] = [
                'name' => $column['name'],
                'type' => $column['type_name'] . ($column['type'] !== $column['type_name'] ? " ({$column['type']})" : ''),
                'nullable' => $column['nullable'],
                'default' => $column['default'],
                'description' => '', // To be filled manually
                'purpose' => '', // To be filled manually
                'relation' => null, // To be filled manually
                'validation' => '', // To be filled manually
                'notes' => '',
            ];
        }

        return $result;
    }

    /**
     * Get field documentation by column name
     */
    public function getField(string $columnName): ?array
    {
        if (!$this->fields) return null;
        
        foreach ($this->fields as $field) {
            if ($field['name'] === $columnName) {
                return $field;
            }
        }
        return null;
    }

    /**
     * Update or add field documentation
     */
    public function setField(string $columnName, array $data): self
    {
        $fields = $this->fields ?? [];
        $found = false;

        foreach ($fields as $index => $field) {
            if ($field['name'] === $columnName) {
                $fields[$index] = array_merge($field, $data);
                $found = true;
                break;
            }
        }

        if (!$found) {
            $fields[] = array_merge(['name' => $columnName], $data);
        }

        $this->fields = $fields;
        return $this;
    }

    /**
     * Get all fields that have relations
     */
    public function getFieldsWithRelations(): array
    {
        if (!$this->fields) return [];
        
        return array_filter($this->fields, fn($f) => !empty($f['relation']));
    }

    /**
     * Generate markdown documentation from fields
     */
    public function generateFieldsMarkdown(): string
    {
        if (!$this->fields) return '';

        $md = "## Fields Documentation\n\n";
        $md .= "| Column | Type | Nullable | Description | Purpose |\n";
        $md .= "|--------|------|----------|-------------|--------|\n";

        foreach ($this->fields as $field) {
            $nullable = ($field['nullable'] ?? false) ? '✓' : '✗';
            $desc = $field['description'] ?? '-';
            $purpose = $field['purpose'] ?? '-';
            $md .= "| `{$field['name']}` | {$field['type']} | {$nullable} | {$desc} | {$purpose} |\n";
        }

        // Relations section
        $relations = $this->getFieldsWithRelations();
        if (!empty($relations)) {
            $md .= "\n## Relations\n\n";
            foreach ($relations as $field) {
                $rel = $field['relation'];
                $md .= "- **`{$field['name']}`** → `{$rel['table']}.{$rel['column']}` ({$rel['type']})\n";
                if (!empty($rel['description'])) {
                    $md .= "  - {$rel['description']}\n";
                }
            }
        }

        return $md;
    }
}
