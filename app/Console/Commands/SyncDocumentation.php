<?php

namespace App\Console\Commands;

use App\Models\DomeDocTable;
use App\Models\DomeDocErd;
use App\Models\DomeDocWorkflow;
use App\Models\DomeDocConcept;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SyncDocumentation extends Command
{
    protected $signature = 'dome:sync-docs 
                            {--type=all : Type to sync (all, tables, erds, workflows, concepts)}
                            {--connection= : Specific connection for tables}';

    protected $description = 'Sync documentation from database to markdown files for AI readability';

    protected string $docsPath;

    public function handle(): int
    {
        $this->docsPath = base_path('docs');
        $type = $this->option('type');

        $this->info('🔄 Syncing documentation to markdown files...');
        $this->newLine();

        if ($type === 'all' || $type === 'tables') {
            $this->syncTables();
        }

        if ($type === 'all' || $type === 'erds') {
            $this->syncErds();
        }

        if ($type === 'all' || $type === 'workflows') {
            $this->syncWorkflows();
        }

        if ($type === 'all' || $type === 'concepts') {
            $this->syncConcepts();
        }

        $this->generateIndex();

        $this->newLine();
        $this->info('✅ Documentation synced successfully!');
        $this->line('   AI can now read documentation from docs/ folder');

        return self::SUCCESS;
    }

    protected function syncTables(): void
    {
        $this->info('📊 Syncing table documentation...');

        $connection = $this->option('connection');
        $query = DomeDocTable::query()->orderBy('connection')->orderBy('table_name');
        
        if ($connection) {
            $query->where('connection', $connection);
        }

        $tables = $query->get();

        // Create DATABASE_TABLES.md (main index)
        $content = $this->generateTablesIndex($tables);
        File::put("{$this->docsPath}/DATABASE_TABLES.md", $content);
        $this->line("   Created: docs/DATABASE_TABLES.md");

        // Group by connection
        $grouped = $tables->groupBy('connection');

        foreach ($grouped as $conn => $connTables) {
            // Create connection summary
            $connContent = $this->generateConnectionDoc($conn, $connTables);
            $filename = "DATABASE_TABLES_{$conn}.md";
            File::put("{$this->docsPath}/{$filename}", $connContent);
            $this->line("   Created: docs/{$filename}");
        }

        $this->line("   Total: {$tables->count()} tables documented");
    }

    protected function generateTablesIndex($tables): string
    {
        $grouped = $tables->groupBy('connection');
        $now = now()->format('Y-m-d H:i:s');

        $content = <<<MD
# DOME Database Tables Documentation

> Auto-generated on {$now}
> Run `php artisan dome:sync-docs` to update

## Summary

| Connection | Tables | Description |
|------------|--------|-------------|
MD;

        foreach ($grouped as $conn => $connTables) {
            $desc = match($conn) {
                'mysql' => 'DOME Application (Local staging)',
                'sqlsrv_tgu' => 'RCM SQL Server (Production)',
                'mysql_hr' => 'HR System (Read-only)',
                default => $conn
            };
            $count = $connTables->count();
            $content .= "\n| `{$conn}` | {$count} | {$desc} |";
        }

        $content .= "\n\n## Quick Reference\n\n";

        foreach ($grouped as $conn => $connTables) {
            $content .= "### {$conn}\n\n";
            $content .= "| Table | Purpose |\n";
            $content .= "|-------|--------|\n";
            
            foreach ($connTables as $table) {
                $purpose = Str::limit($table->purpose ?? '-', 80);
                $content .= "| `{$table->table_name}` | {$purpose} |\n";
            }
            $content .= "\n";
        }

        $content .= "---\n\n";
        $content .= "For detailed field information, see:\n";
        foreach ($grouped->keys() as $conn) {
            $content .= "- [DATABASE_TABLES_{$conn}.md](DATABASE_TABLES_{$conn}.md)\n";
        }

        return $content;
    }

    protected function generateConnectionDoc($connection, $tables): string
    {
        $now = now()->format('Y-m-d H:i:s');
        $connDesc = match($connection) {
            'mysql' => 'DOME Application Database (MySQL Local)',
            'sqlsrv_tgu' => 'RCM Production Database (SQL Server)',
            'mysql_hr' => 'HR System Database (MySQL Remote)',
            default => $connection
        };

        $content = <<<MD
# {$connDesc}

> Connection: `{$connection}`
> Tables: {$tables->count()}
> Auto-generated on {$now}

---

MD;

        foreach ($tables as $table) {
            $content .= $this->generateTableDoc($table);
            $content .= "\n---\n\n";
        }

        return $content;
    }

    protected function generateTableDoc($table): string
    {
        $displayName = $table->display_name 
            ? " ({$table->display_name})" 
            : '';

        $content = "## `{$table->table_name}`{$displayName}\n\n";

        if ($table->purpose) {
            $content .= "**Purpose:** {$table->purpose}\n\n";
        }

        // Fields table
        $fields = $table->fields ?? [];
        if (count($fields) > 0) {
            $content .= "### Fields\n\n";
            $content .= "| Field | Type | Null | Description | Relation |\n";
            $content .= "|-------|------|------|-------------|----------|\n";

            foreach ($fields as $key => $field) {
                $fieldName = is_array($field) && isset($field['name']) ? $field['name'] : $key;
                $type = $field['type'] ?? '-';
                $nullable = isset($field['nullable']) && $field['nullable'] ? 'YES' : 'NO';
                $desc = $field['description'] ?? '-';
                
                $relation = '-';
                if (isset($field['relation']) && $field['relation']) {
                    if (is_array($field['relation'])) {
                        $relation = "→ {$field['relation']['table']}.{$field['relation']['column']}";
                    } else {
                        $relation = "→ {$field['relation']}";
                    }
                }

                $content .= "| `{$fieldName}` | `{$type}` | {$nullable} | {$desc} | {$relation} |\n";
            }
            $content .= "\n";
        }

        // Notes
        if ($table->notes) {
            $content .= "### Notes\n\n{$table->notes}\n\n";
        }

        return $content;
    }

    protected function syncErds(): void
    {
        $this->info('📐 Syncing ERD documentation...');

        $erds = DomeDocErd::all();
        
        if ($erds->isEmpty()) {
            $this->line("   No ERDs to sync");
            return;
        }

        $now = now()->format('Y-m-d H:i:s');
        $content = <<<MD
# DOME ERD (Entity Relationship Diagrams)

> Auto-generated on {$now}
> Total ERDs: {$erds->count()}

---

MD;

        foreach ($erds as $erd) {
            $content .= "## {$erd->title}\n\n";
            $content .= "**Slug:** `{$erd->slug}`\n";
            $content .= "**Scope:** {$erd->scope}\n\n";

            if ($erd->description) {
                $content .= "{$erd->description}\n\n";
            }

            // Entities
            if ($erd->entities && is_array($erd->entities)) {
                $content .= "### Entities\n\n";
                $content .= "| Table | Alias | Connection |\n";
                $content .= "|-------|-------|------------|\n";
                foreach ($erd->entities as $entity) {
                    $table = $entity['table'] ?? $entity['name'] ?? '-';
                    $alias = $entity['alias'] ?? '-';
                    $conn = $entity['connection'] ?? 'mysql';
                    $content .= "| `{$table}` | {$alias} | {$conn} |\n";
                }
                $content .= "\n";
            }

            // Relationships
            if ($erd->relationships && is_array($erd->relationships)) {
                $content .= "### Relationships\n\n";
                $content .= "| From | To | Type | Description |\n";
                $content .= "|------|-----|------|-------------|\n";
                foreach ($erd->relationships as $rel) {
                    $from = ($rel['from_table'] ?? $rel['from'] ?? '-') . '.' . ($rel['from_column'] ?? 'id');
                    $to = ($rel['to_table'] ?? $rel['to'] ?? '-') . '.' . ($rel['to_column'] ?? 'id');
                    $type = $rel['type'] ?? '-';
                    $desc = $rel['description'] ?? '-';
                    $content .= "| `{$from}` | `{$to}` | {$type} | {$desc} |\n";
                }
                $content .= "\n";
            }

            // Mermaid diagram
            if ($erd->mermaid) {
                $content .= "### Mermaid Diagram\n\n";
                $content .= "```mermaid\n{$erd->mermaid}\n```\n\n";
            }

            // Notes
            if ($erd->notes) {
                $content .= "### Notes\n\n{$erd->notes}\n\n";
            }

            $content .= "---\n\n";
        }

        File::put("{$this->docsPath}/ERD_DIAGRAMS.md", $content);
        $this->line("   Created: docs/ERD_DIAGRAMS.md ({$erds->count()} ERDs)");
    }

    protected function syncWorkflows(): void
    {
        $this->info('🔄 Syncing workflow documentation...');

        $workflows = DomeDocWorkflow::all();
        
        if ($workflows->isEmpty()) {
            $this->line("   No workflows to sync");
            return;
        }

        $now = now()->format('Y-m-d H:i:s');
        $content = <<<MD
# DOME Workflows Documentation

> Auto-generated on {$now}
> Total Workflows: {$workflows->count()}

---

MD;

        foreach ($workflows as $wf) {
            $content .= "## {$wf->title}\n\n";
            $content .= "**Slug:** `{$wf->slug}`\n";
            if ($wf->category) {
                $content .= "**Category:** {$wf->category}\n";
            }
            $content .= "\n";

            if ($wf->summary) {
                $content .= "{$wf->summary}\n\n";
            }

            if ($wf->context) {
                $content .= "### Context\n\n{$wf->context}\n\n";
            }

            if ($wf->steps) {
                $content .= "### Steps\n\n";
                if (is_array($wf->steps)) {
                    foreach ($wf->steps as $i => $step) {
                        $num = $i + 1;
                        $title = is_array($step) ? ($step['title'] ?? $step['name'] ?? "Step {$num}") : "Step {$num}";
                        $desc = is_array($step) ? ($step['description'] ?? '') : $step;
                        $content .= "{$num}. **{$title}**\n";
                        if ($desc) {
                            $content .= "   {$desc}\n";
                        }
                    }
                } else {
                    $content .= "{$wf->steps}\n";
                }
                $content .= "\n";
            }

            if ($wf->mermaid) {
                $content .= "### Flow Diagram\n\n```mermaid\n{$wf->mermaid}\n```\n\n";
            }

            $content .= "---\n\n";
        }

        File::put("{$this->docsPath}/WORKFLOWS.md", $content);
        $this->line("   Created: docs/WORKFLOWS.md ({$workflows->count()} workflows)");
    }

    protected function syncConcepts(): void
    {
        $this->info('💡 Syncing concept documentation...');

        $concepts = DomeDocConcept::all();
        
        if ($concepts->isEmpty()) {
            $this->line("   No concepts to sync");
            return;
        }

        $now = now()->format('Y-m-d H:i:s');
        $content = <<<MD
# DOME Business Concepts & Rules

> Auto-generated on {$now}
> Total Concepts: {$concepts->count()}

---

MD;

        foreach ($concepts as $concept) {
            $content .= "## {$concept->title}\n\n";
            $content .= "**Slug:** `{$concept->slug}`\n";
            if ($concept->category) {
                $content .= "**Category:** {$concept->category}\n";
            }
            $content .= "\n";

            if ($concept->summary) {
                $content .= "{$concept->summary}\n\n";
            }

            if ($concept->context) {
                $content .= "### Context\n\n{$concept->context}\n\n";
            }

            if ($concept->solution) {
                $content .= "### Solution\n\n{$concept->solution}\n\n";
            }

            if ($concept->implementation) {
                $content .= "### Implementation\n\n{$concept->implementation}\n\n";
            }

            $content .= "---\n\n";
        }

        File::put("{$this->docsPath}/BUSINESS_CONCEPTS.md", $content);
        $this->line("   Created: docs/BUSINESS_CONCEPTS.md ({$concepts->count()} concepts)");
    }

    protected function generateIndex(): void
    {
        $this->info('📑 Generating documentation index...');

        $now = now()->format('Y-m-d H:i:s');
        
        $tableCount = DomeDocTable::count();
        $erdCount = DomeDocErd::count();
        $workflowCount = DomeDocWorkflow::count();
        $conceptCount = DomeDocConcept::count();

        $content = <<<MD
# DOME Documentation Index

> Auto-generated on {$now}
> Run `php artisan dome:sync-docs` to update

## 📊 Statistics

| Type | Count |
|------|-------|
| Tables | {$tableCount} |
| ERD Diagrams | {$erdCount} |
| Workflows | {$workflowCount} |
| Concepts | {$conceptCount} |

## 📁 Documentation Files

### Database Tables
- [DATABASE_TABLES.md](DATABASE_TABLES.md) - All tables overview
- [DATABASE_TABLES_mysql.md](DATABASE_TABLES_mysql.md) - DOME MySQL tables (detailed)
- [DATABASE_TABLES_sqlsrv_tgu.md](DATABASE_TABLES_sqlsrv_tgu.md) - RCM SQL Server tables (detailed)

### Architecture & Design
- [ERD_DIAGRAMS.md](ERD_DIAGRAMS.md) - Entity Relationship Diagrams
- [WORKFLOWS.md](WORKFLOWS.md) - Business process workflows
- [BUSINESS_CONCEPTS.md](BUSINESS_CONCEPTS.md) - Business rules & concepts

### Other Documentation
- [ARCHITECTURE.md](ARCHITECTURE.md) - System architecture overview
- [DEVELOPER_GUIDE.md](DEVELOPER_GUIDE.md) - Development guidelines
- [MODULAR_ARCHITECTURE.md](MODULAR_ARCHITECTURE.md) - Module structure

---

## 🤖 For AI Assistants

When working with DOME codebase:

1. **Database queries** - Check `DATABASE_TABLES_*.md` for table structure
2. **Business logic** - Check `BUSINESS_CONCEPTS.md` for rules
3. **Data flow** - Check `WORKFLOWS.md` for process understanding
4. **Relationships** - Check `ERD_DIAGRAMS.md` for table relations

### Key Files to Read

```
docs/DATABASE_TABLES.md          # Quick table reference
docs/DATABASE_TABLES_mysql.md    # DOME app tables with fields
docs/DATABASE_TABLES_sqlsrv_tgu.md # SQL Server tables with fields
docs/ERD_DIAGRAMS.md             # Table relationships
docs/WORKFLOWS.md                # Business processes
```

MD;

        File::put("{$this->docsPath}/DOC_INDEX.md", $content);
        $this->line("   Created: docs/DOC_INDEX.md");
    }
}
