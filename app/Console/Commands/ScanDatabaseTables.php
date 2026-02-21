<?php

namespace App\Console\Commands;

use App\Models\DomeDocTable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ScanDatabaseTables extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dome:scan-tables 
                            {--connection=mysql : Database connection to scan}
                            {--table= : Specific table to scan (optional)}
                            {--force : Overwrite existing documentation}
                            {--dry-run : Show what would be created without saving}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan database tables and auto-generate documentation entries';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $connection = $this->option('connection');
        $specificTable = $this->option('table');
        $force = $this->option('force');
        $dryRun = $this->option('dry-run');

        $this->info("Scanning database: {$connection}");
        
        try {
            $tables = $this->getTables($connection, $specificTable);
        } catch (\Exception $e) {
            $this->error("Failed to connect to {$connection}: " . $e->getMessage());
            return self::FAILURE;
        }

        if (empty($tables)) {
            $this->warn('No tables found.');
            return self::SUCCESS;
        }

        $this->info("Found " . count($tables) . " tables");
        
        $created = 0;
        $skipped = 0;
        $updated = 0;

        $progressBar = $this->output->createProgressBar(count($tables));
        $progressBar->start();

        foreach ($tables as $tableName) {
            $existing = DomeDocTable::where('table_name', $tableName)
                ->where('connection', $connection)
                ->first();

            if ($existing && !$force) {
                $skipped++;
                $progressBar->advance();
                continue;
            }

            $tableDoc = $this->generateTableDoc($connection, $tableName);

            if ($dryRun) {
                $this->newLine();
                $this->line("  Would create: {$tableName}");
                $progressBar->advance();
                continue;
            }

            if ($existing && $force) {
                $existing->update($tableDoc);
                $updated++;
            } else {
                DomeDocTable::create($tableDoc);
                $created++;
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        $this->info("Results:");
        $this->line("  Created: {$created}");
        $this->line("  Updated: {$updated}");
        $this->line("  Skipped: {$skipped} (already exists, use --force to overwrite)");

        return self::SUCCESS;
    }

    /**
     * Get list of tables from the database
     */
    protected function getTables(string $connection, ?string $specificTable = null): array
    {
        if ($specificTable) {
            return [$specificTable];
        }

        // Get tables based on connection type
        $driver = config("database.connections.{$connection}.driver");

        if ($driver === 'sqlsrv') {
            $tables = DB::connection($connection)
                ->select("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE = 'BASE TABLE' AND TABLE_CATALOG = DB_NAME()");
            return collect($tables)->pluck('TABLE_NAME')->toArray();
        }

        // MySQL
        $tables = DB::connection($connection)->select('SHOW TABLES');
        $key = 'Tables_in_' . config("database.connections.{$connection}.database");
        return collect($tables)->pluck($key)->toArray();
    }

    /**
     * Generate documentation for a single table
     */
    protected function generateTableDoc(string $connection, string $tableName): array
    {
        $columns = $this->getColumns($connection, $tableName);
        $indexes = $this->getIndexes($connection, $tableName);
        $foreignKeys = $this->getForeignKeys($connection, $tableName);

        // Build fields array
        $fields = [];
        foreach ($columns as $column) {
            $field = [
                'name' => $column['name'],
                'type' => $this->formatColumnType($column),
                'nullable' => $column['nullable'],
                'default' => $column['default'],
                'description' => $this->guessDescription($column['name'], $tableName),
                'purpose' => '',
                'relation' => $this->findRelation($column['name'], $foreignKeys),
                'validation' => $this->guessValidation($column),
                'notes' => '',
            ];
            $fields[] = $field;
        }

        // Generate display name
        $displayName = Str::of($tableName)
            ->replace('_', ' ')
            ->title()
            ->toString();

        // Generate purpose based on table name
        $purpose = $this->guessPurpose($tableName);

        return [
            'table_name' => $tableName,
            'display_name' => $displayName,
            'connection' => $connection,
            'purpose' => $purpose,
            'fields' => $fields,
            'columns_doc' => $this->generateColumnsDoc($columns),
            'relations_doc' => $this->generateRelationsDoc($foreignKeys, $tableName),
            'indexes_doc' => $this->generateIndexesDoc($indexes),
            'notes' => "Auto-generated on " . now()->format('Y-m-d H:i:s') . ". Please review and update descriptions.",
            'doc_updated_at' => now(),
        ];
    }

    /**
     * Get columns for a table
     */
    protected function getColumns(string $connection, string $tableName): array
    {
        try {
            return Schema::connection($connection)->getColumns($tableName);
        } catch (\Exception $e) {
            $this->warn("  Could not get columns for {$tableName}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get indexes for a table
     */
    protected function getIndexes(string $connection, string $tableName): array
    {
        try {
            return Schema::connection($connection)->getIndexes($tableName);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get foreign keys for a table
     */
    protected function getForeignKeys(string $connection, string $tableName): array
    {
        try {
            return Schema::connection($connection)->getForeignKeys($tableName);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Format column type for display
     */
    protected function formatColumnType(array $column): string
    {
        $type = $column['type_name'] ?? $column['type'] ?? 'unknown';
        
        if (isset($column['type']) && $column['type'] !== $column['type_name']) {
            return "{$type} ({$column['type']})";
        }
        
        return $type;
    }

    /**
     * Guess description based on column name
     */
    protected function guessDescription(string $columnName, string $tableName): string
    {
        $descriptions = [
            'id' => 'Primary key identifier',
            'uuid' => 'Unique identifier (UUID)',
            'user_id' => 'Reference to users table',
            'created_at' => 'Record creation timestamp',
            'updated_at' => 'Last update timestamp',
            'deleted_at' => 'Soft delete timestamp',
            'created_by' => 'User who created this record',
            'updated_by' => 'User who last updated this record',
            'name' => 'Name or title',
            'email' => 'Email address',
            'password' => 'Hashed password',
            'status' => 'Current status',
            'is_active' => 'Active/inactive flag',
            'description' => 'Description or notes',
            'notes' => 'Additional notes',
            'metadata' => 'Additional metadata (JSON)',
            'remember_token' => 'Remember me token for authentication',
            'email_verified_at' => 'Email verification timestamp',
        ];

        // Check exact match
        if (isset($descriptions[$columnName])) {
            return $descriptions[$columnName];
        }

        // Check patterns
        if (Str::endsWith($columnName, '_id')) {
            $related = Str::beforeLast($columnName, '_id');
            return "Reference to {$related} table";
        }

        if (Str::endsWith($columnName, '_at')) {
            $action = Str::beforeLast($columnName, '_at');
            return ucfirst(str_replace('_', ' ', $action)) . " timestamp";
        }

        if (Str::endsWith($columnName, '_by')) {
            $action = Str::beforeLast($columnName, '_by');
            return "User who " . str_replace('_', ' ', $action);
        }

        if (Str::startsWith($columnName, 'is_')) {
            $flag = Str::after($columnName, 'is_');
            return ucfirst(str_replace('_', ' ', $flag)) . " flag (boolean)";
        }

        if (Str::startsWith($columnName, 'has_')) {
            $flag = Str::after($columnName, 'has_');
            return "Has " . str_replace('_', ' ', $flag) . " flag (boolean)";
        }

        if (Str::contains($columnName, 'code')) {
            return ucfirst(str_replace('_', ' ', $columnName));
        }

        if (Str::contains($columnName, 'number')) {
            return ucfirst(str_replace('_', ' ', $columnName));
        }

        if (Str::contains($columnName, 'date')) {
            return ucfirst(str_replace('_', ' ', $columnName));
        }

        if (Str::contains($columnName, 'amount') || Str::contains($columnName, 'total') || Str::contains($columnName, 'price')) {
            return ucfirst(str_replace('_', ' ', $columnName)) . " (monetary value)";
        }

        if (Str::contains($columnName, 'qty') || Str::contains($columnName, 'quantity')) {
            return ucfirst(str_replace('_', ' ', $columnName)) . " (numeric)";
        }

        return ucfirst(str_replace('_', ' ', $columnName));
    }

    /**
     * Guess table purpose based on name
     */
    protected function guessPurpose(string $tableName): string
    {
        $purposes = [
            'users' => 'User accounts and authentication',
            'roles' => 'User roles for access control',
            'permissions' => 'Permission definitions',
            'role_has_permissions' => 'Pivot table linking roles to permissions',
            'model_has_roles' => 'Pivot table linking models (users) to roles',
            'model_has_permissions' => 'Pivot table linking models to permissions',
            'activity_log' => 'Audit log of system activities',
            'sessions' => 'User session storage',
            'cache' => 'Application cache storage',
            'jobs' => 'Queue jobs storage',
            'failed_jobs' => 'Failed queue jobs storage',
            'password_reset_tokens' => 'Password reset tokens',
            'personal_access_tokens' => 'API tokens for authentication',
            'migrations' => 'Database migration tracking',
        ];

        if (isset($purposes[$tableName])) {
            return $purposes[$tableName];
        }

        // Pattern matching
        if (Str::contains($tableName, 'invoice')) {
            if (Str::contains($tableName, 'head')) {
                return 'Invoice header/master records';
            }
            if (Str::contains($tableName, 'detail')) {
                return 'Invoice line items/details';
            }
            return 'Invoice related data';
        }

        if (Str::contains($tableName, 'so_') || Str::contains($tableName, 'sales_order')) {
            if (Str::contains($tableName, 'head')) {
                return 'Sales order header/master records';
            }
            if (Str::contains($tableName, 'detail')) {
                return 'Sales order line items/details';
            }
            return 'Sales order related data';
        }

        if (Str::contains($tableName, 'chat')) {
            return 'Chat/messaging related data';
        }

        if (Str::contains($tableName, 'log')) {
            return 'Logging/audit trail data';
        }

        if (Str::startsWith($tableName, 'ms_') || Str::contains($tableName, 'master')) {
            return 'Master data table';
        }

        if (Str::startsWith($tableName, 'tr_') || Str::contains($tableName, 'transaction')) {
            return 'Transaction data table';
        }

        if (Str::contains($tableName, 'pivot') || Str::contains($tableName, '_has_')) {
            return 'Pivot/junction table for many-to-many relationship';
        }

        return "Stores " . Str::of($tableName)->replace('_', ' ')->lower() . " data";
    }

    /**
     * Find relation for a column from foreign keys
     */
    protected function findRelation(string $columnName, array $foreignKeys): ?array
    {
        foreach ($foreignKeys as $fk) {
            if (in_array($columnName, $fk['columns'] ?? [])) {
                return [
                    'type' => 'belongs_to',
                    'table' => $fk['foreign_table'] ?? 'unknown',
                    'column' => $fk['foreign_columns'][0] ?? 'id',
                    'description' => "Foreign key to {$fk['foreign_table']}",
                ];
            }
        }

        // Guess from column name pattern
        if (Str::endsWith($columnName, '_id') && $columnName !== 'id') {
            $related = Str::beforeLast($columnName, '_id');
            $relatedTable = Str::plural($related);
            return [
                'type' => 'belongs_to',
                'table' => $relatedTable,
                'column' => 'id',
                'description' => "Reference to {$relatedTable} (inferred from column name)",
            ];
        }

        return null;
    }

    /**
     * Guess validation rules
     */
    protected function guessValidation(array $column): string
    {
        $rules = [];

        if (!$column['nullable']) {
            $rules[] = 'required';
        } else {
            $rules[] = 'nullable';
        }

        $type = strtolower($column['type_name'] ?? $column['type'] ?? '');

        if (Str::contains($type, 'int')) {
            $rules[] = 'integer';
        } elseif (Str::contains($type, 'decimal') || Str::contains($type, 'float') || Str::contains($type, 'double')) {
            $rules[] = 'numeric';
        } elseif (Str::contains($type, 'bool') || Str::contains($type, 'tinyint(1)')) {
            $rules[] = 'boolean';
        } elseif (Str::contains($type, 'date') && !Str::contains($type, 'datetime')) {
            $rules[] = 'date';
        } elseif (Str::contains($type, 'datetime') || Str::contains($type, 'timestamp')) {
            $rules[] = 'date';
        } elseif (Str::contains($type, 'json')) {
            $rules[] = 'array';
        } elseif (Str::contains($type, 'varchar') || Str::contains($type, 'char')) {
            $rules[] = 'string';
            // Extract max length
            if (preg_match('/\((\d+)\)/', $column['type'] ?? '', $matches)) {
                $rules[] = "max:{$matches[1]}";
            }
        } elseif (Str::contains($type, 'text')) {
            $rules[] = 'string';
        }

        // Special column name rules
        $name = $column['name'];
        if ($name === 'email') {
            $rules[] = 'email';
        }

        return implode('|', $rules);
    }

    /**
     * Generate columns documentation in markdown
     */
    protected function generateColumnsDoc(array $columns): string
    {
        if (empty($columns)) {
            return '';
        }

        $md = "## Columns\n\n";
        $md .= "| Column | Type | Nullable | Default |\n";
        $md .= "|--------|------|----------|--------|\n";

        foreach ($columns as $column) {
            $nullable = $column['nullable'] ? 'Yes' : 'No';
            $default = $column['default'] ?? '-';
            $type = $this->formatColumnType($column);
            $md .= "| `{$column['name']}` | {$type} | {$nullable} | {$default} |\n";
        }

        return $md;
    }

    /**
     * Generate relations documentation in markdown
     */
    protected function generateRelationsDoc(array $foreignKeys, string $tableName): string
    {
        if (empty($foreignKeys)) {
            return "## Relations\n\nNo foreign keys defined. Relations may be handled at application level.";
        }

        $md = "## Foreign Keys\n\n";

        foreach ($foreignKeys as $fk) {
            $columns = implode(', ', $fk['columns'] ?? []);
            $foreignTable = $fk['foreign_table'] ?? 'unknown';
            $foreignColumns = implode(', ', $fk['foreign_columns'] ?? []);
            $md .= "- `{$columns}` → `{$foreignTable}`.`{$foreignColumns}`\n";
        }

        return $md;
    }

    /**
     * Generate indexes documentation in markdown
     */
    protected function generateIndexesDoc(array $indexes): string
    {
        if (empty($indexes)) {
            return '';
        }

        $md = "## Indexes\n\n";
        $md .= "| Name | Columns | Type |\n";
        $md .= "|------|---------|------|\n";

        foreach ($indexes as $index) {
            $columns = implode(', ', $index['columns'] ?? []);
            $type = $index['primary'] ? 'PRIMARY' : ($index['unique'] ? 'UNIQUE' : 'INDEX');
            $name = $index['name'] ?? '-';
            $md .= "| {$name} | {$columns} | {$type} |\n";
        }

        return $md;
    }
}
