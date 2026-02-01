# DOME Documentation System Rules

## Naming Convention

All documentation tables follow the prefix: `doc_dome_*`

| Table | Model | Purpose |
|-------|-------|---------|
| `doc_dome_tables` | `DocDomeTable` | Database table documentation |
| `doc_dome_workflows` | `DocDomeWorkflow` | Workflow & process documentation |
| `doc_dome_forms` | `DocDomeForm` | Form & UI documentation |
| `doc_dome_concepts` | `DocDomeConcept` | Architecture & design concepts |
| `doc_dome_erds` | `DocDomeErd` | Entity Relationship Diagrams |

---

## Purpose

This documentation system is designed to:

1. **Store Context** - Save analysis, findings, and decisions for future reference
2. **AI-Readable** - Structured data that AI can read and understand
3. **Developer-Friendly** - Human-readable markdown content
4. **Searchable** - Easy to query and find relevant documentation

---

## Table: `doc_dome_erds`

Document Entity Relationship Diagrams.

| Field | Description |
|-------|-------------|
| `slug` | URL-friendly identifier |
| `title` | ERD name |
| `scope` | full, module, subset |
| `description` | What this ERD covers |
| `mermaid` | Mermaid ERD syntax |
| `dbml` | DBML syntax |
| `plantuml` | PlantUML syntax |
| `entities` | JSON: List of tables/entities |
| `relationships` | JSON: Relationship definitions |
| `notes` | Additional notes |

### Entities JSON Structure

```json
[
  {
    "table": "sales_invoice_heads",
    "alias": "Invoice Header",
    "connection": "mysql",
    "key_columns": ["id", "invoice_number", "user_id"]
  }
]
```

### Relationships JSON Structure

```json
[
  {
    "from_table": "sales_invoice_heads",
    "from_column": "id",
    "to_table": "sales_invoice_details",
    "to_column": "invoice_head_id",
    "type": "one_to_many",
    "description": "Invoice has many detail lines"
  }
]
```

### Relationship Types

| Type | Symbol (Mermaid) | Description |
|------|------------------|-------------|
| `one_to_one` | `\|\|--\|\|` | 1:1 relationship |
| `one_to_many` | `\|\|--o{` | 1:N relationship |
| `many_to_one` | `}o--\|\|` | N:1 relationship |
| `many_to_many` | `}o--o{` | M:N relationship |

### Helper Methods (DocDomeErd Model)

```php
// Generate Mermaid from relationships
$erd = DocDomeErd::where('slug', 'full-database-erd')->first();
echo $erd->generateMermaid();

// Generate DBML
echo $erd->generateDbml();

// Add relationship programmatically
$erd->addRelationship(
    'users', 'id',
    'posts', 'user_id',
    'one_to_many',
    'User has many posts'
)->save();

// Add entity
$erd->addEntity(
    'posts',
    'Blog Posts',
    'mysql',
    ['id', 'user_id', 'title']
)->save();
```

---

## Table: `doc_dome_tables`

Document database tables and their structure.

| Field | Description |
|-------|-------------|
| `table_name` | Actual table name in database |
| `display_name` | Human-readable name |
| `connection` | Database connection (mysql, sqlsrv_tgu, mysql_hr) |
| `purpose` | Why this table exists |
| `fields` | **JSON**: Structured field-level documentation |
| `columns_doc` | Markdown: Column explanations (legacy) |
| `relations_doc` | Markdown: Relationships with other tables |
| `indexes_doc` | Markdown: Index information |
| `notes` | Additional notes, gotchas, edge cases |

### Fields JSON Structure

Each field in the `fields` array should have:

```json
{
  "name": "column_name",
  "type": "string(100) or bigint or boolean etc",
  "nullable": true,
  "default": "default_value or null",
  "description": "What this column stores",
  "purpose": "Why this column exists / business reason",
  "relation": {
    "type": "belongs_to|has_many|lookup|calculated|foreign_key",
    "table": "related_table_name (connection)",
    "column": "related_column_name",
    "description": "How the relationship works"
  },
  "validation": "Laravel validation rules",
  "notes": "Edge cases, gotchas, important info"
}
```

### Relation Types

| Type | Description |
|------|-------------|
| `belongs_to` | This column references another table's primary key |
| `has_many` | Another table references this column |
| `lookup` | Value validated against external table (not FK) |
| `calculated` | Value computed from other table(s) |
| `foreign_key` | Database-level foreign key constraint |

### Helper Methods (DocDomeTable Model)

```php
// Auto-detect columns from actual database
$fields = DocDomeTable::detectColumnsFromTable('sales_invoice_heads', 'mysql');

// Get specific field documentation
$doc = DocDomeTable::where('table_name', 'sales_invoice_heads')->first();
$field = $doc->getField('invoice_number');

// Update field documentation
$doc->setField('invoice_number', [
    'description' => 'Updated description',
    'notes' => 'New note added',
])->save();

// Get all fields with relations
$relatedFields = $doc->getFieldsWithRelations();

// Generate markdown from fields
$markdown = $doc->generateFieldsMarkdown();
```

---

## Table: `doc_dome_workflows`

Document business processes and system workflows.

| Field | Description |
|-------|-------------|
| `slug` | URL-friendly identifier |
| `title` | Workflow name |
| `summary` | Brief description |
| `trigger` | What triggers this workflow |
| `steps` | Step-by-step process (Markdown) |
| `validations` | Validation rules applied |
| `error_handling` | How errors are handled |
| `related_code` | File paths, classes involved |
| `notes` | Edge cases, gotchas |

---

## Table: `doc_dome_forms`

Document forms and UI components.

| Field | Description |
|-------|-------------|
| `slug` | URL-friendly identifier |
| `title` | Form name |
| `resource_class` | Filament Resource class path |
| `purpose` | What this form does |
| `fields_doc` | Field explanations (Markdown) |
| `validations` | Validation rules |
| `actions_doc` | Available actions/buttons |
| `dependencies` | Related models, services |
| `notes` | Additional notes |

---

## Table: `doc_dome_concepts`

Document architecture decisions, patterns, and analysis.

| Field | Description |
|-------|-------------|
| `slug` | URL-friendly identifier |
| `title` | Concept name |
| `category` | architecture, pattern, decision, analysis, finding, rule |
| `summary` | Brief description |
| `context` | Background/problem statement |
| `solution` | How it's solved |
| `implementation` | Code/config details |
| `tradeoffs` | Pros/cons, alternatives considered |
| `references` | Related docs, external links |
| `notes` | Additional notes |

---

## Usage Guidelines

### When to Document

1. **New Table Created** → Add entry to `doc_dome_tables`
2. **New Workflow Implemented** → Add entry to `doc_dome_workflows`
3. **New Form/Resource Created** → Add entry to `doc_dome_forms`
4. **Architecture Decision Made** → Add entry to `doc_dome_concepts`
5. **Bug Found & Fixed** → Document in relevant table's `notes`
6. **Analysis Done by AI** → Save findings in `doc_dome_concepts`

### Content Format

- Use **Markdown** for all text fields
- Include **code examples** where relevant
- Add **timestamps** in notes for historical context
- Use **metadata JSON** for structured data that doesn't fit other fields

### Metadata Examples

```json
// For tables
{
    "row_count_estimate": 50000,
    "related_models": ["SalesInvoiceHead", "SalesInvoiceDetail"],
    "tags": ["staging", "import"]
}

// For workflows
{
    "estimated_duration": "5-10 minutes",
    "frequency": "daily",
    "tags": ["sync", "validation"]
}

// For concepts
{
    "status": "implemented",
    "priority": "high",
    "related_issues": ["#123", "#456"]
}
```

---

## AI Instructions

When analyzing or documenting this application:

1. **Check existing docs first** - Query `doc_dome_*` tables before analysis
2. **Update, don't duplicate** - If doc exists, update it instead of creating new
3. **Be specific** - Include file paths, class names, line numbers
4. **Add context** - Explain the "why" not just the "what"
5. **Use categories** - Properly categorize concepts for easy retrieval

---

## Related Documentation Files

| File | Description |
|------|-------------|
| [DATABASE_TABLES.md](DATABASE_TABLES.md) | Database table reference & statistics |
| [FINANCE_UI_DOCUMENTATION.md](FINANCE_UI_DOCUMENTATION.md) | Finance module UI (AR Dashboard, Customer List, Payment History) |
| [CHAT_SYSTEM_DOCUMENTATION.md](CHAT_SYSTEM_DOCUMENTATION.md) | Chat system documentation |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Application architecture overview |
| [so_sync_documentation.md](so_sync_documentation.md) | SO Sync process documentation |
