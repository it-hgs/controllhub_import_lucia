# DOME Documentation System Rules

## Naming Convention

All documentation tables follow the pattern: `dome_doc_*`

**Namespace:** `dome_` = Application namespace (DOME application)  
**Category:** `doc_` = Documentation category  
**Entity:** `*` = Specific entity (tables, erds, workflows, etc.)

| Table | Model | Purpose |
|-------|-------|---------||
| `dome_doc_tables` | `DomeDocTable` | Database table documentation |
| `dome_doc_workflows` | `DomeDocWorkflow` | Workflow & process documentation |
| `dome_doc_forms` | `DomeDocForm` | Form & UI documentation |
| `dome_doc_concepts` | `DomeDocConcept` | Architecture & design concepts |
| `dome_doc_erds` | `DomeDocErd` | Entity Relationship Diagrams |

### Future Categories

| Pattern | Purpose |
|---------|--------|
| `dome_doc_*` | Documentation & metadata |
| `dome_log_*` | Logging tables (future) |
| `dome_sys_*` | System tables (future) |
| `dome_cache_*` | Cache tables (future) |

---

## Purpose

This documentation system is designed to:

1. **Store Context** - Save analysis, findings, and decisions for future reference
2. **AI-Readable** - Structured data that AI can read and understand
3. **Developer-Friendly** - Human-readable markdown content
4. **Searchable** - Easy to query and find relevant documentation

---

## 🚀 Development Workflow (MANDATORY)

### Feature Development Process

**IMPORTANT:** Before writing any code (migration/UI), ALWAYS follow this sequence:

```
Planning → Documentation → Todo List → Implementation → Sync Docs
```

### Step 1: Planning & Analysis

**Before coding, create planning documentation:**

| Document Type | Location | Content |
|---------------|----------|---------|
| **Feature Planning** | `docs/[FEATURE_NAME]_PLANNING.md` | Goals, requirements, use cases |
| **Architecture Analysis** | `docs/[FEATURE_NAME]_ARCHITECTURE.md` | Database design, flow diagram |
| **UI/UX Design** | `docs/[FEATURE_NAME]_UI_DESIGN.md` | Wireframes, user journey |

**Example Planning Document Structure:**

```markdown
# [Feature Name] Planning

## Business Requirements
- Who needs this?
- Why do they need it?
- What problem does it solve?

## Technical Requirements
- Database tables needed
- External APIs/integrations
- Performance requirements

## User Stories
- As a [role], I want to [action] so that [benefit]

## Success Criteria
- How do we know it's done?
- What metrics to track?

## Risks & Dependencies
- What could go wrong?
- What other features does this depend on?
```

### Step 2: Documentation First

**Create documentation BEFORE coding:**

1. **Database Documentation** - Add to `DomeDocTable`:
   ```php
   DomeDocTable::create([
       'table_name' => 'new_feature_table',
       'display_name' => 'Feature Table',
       'purpose' => 'Stores feature data for X purpose',
       'fields' => [...], // Document all fields upfront
   ]);
   ```

2. **Workflow Documentation** - Add to `DomeDocWorkflow`:
   ```php
   DomeDocWorkflow::create([
       'slug' => 'new-feature-workflow',
       'title' => 'Feature Name Workflow',
       'steps' => '...', // Document the process flow
   ]);
   ```

3. **Concept Documentation** - Add to `DomeDocConcept`:
   ```php
   DomeDocConcept::create([
       'slug' => 'feature-business-rule',
       'title' => 'Business Rule for Feature',
       'context' => '...',
       'solution' => '...',
   ]);
   ```

### Step 3: Create Todo List

**Use GitHub Issues or documentation todo list:**

```markdown
## Feature Implementation Checklist

### Phase 1: Database
- [ ] Create migration for `new_feature_table`
- [ ] Create migration for relationships
- [ ] Create Model with relationships
- [ ] Document fields in seeder
- [ ] Run `dome:sync-docs`

### Phase 2: Backend Logic
- [ ] Create Service class
- [ ] Create validation rules
- [ ] Write unit tests
- [ ] Create Filament Resource

### Phase 3: UI/UX
- [ ] Create list page
- [ ] Create form page
- [ ] Create detail page
- [ ] Add filters & search
- [ ] Add bulk actions

### Phase 4: Testing & Documentation
- [ ] Manual testing
- [ ] Update USER_MANUAL.md
- [ ] Run `dome:sync-docs`
- [ ] Code review
```

### Step 4: Implementation

**Now you can code, following this order:**

1. **Database Layer**
   ```bash
   php artisan make:migration create_feature_table
   php artisan migrate
   php artisan make:model Feature
   ```

2. **Business Logic**
   ```bash
   php artisan make:service FeatureService
   # Write service methods
   # Write tests
   ```

3. **UI Layer**
   ```bash
   php artisan make:filament-resource Feature
   # Customize forms/tables
   ```

4. **Documentation Sync**
   ```bash
   php artisan dome:sync-docs
   ```

### Step 5: Post-Implementation

**After feature is done:**

1. Update planning document with "as-built" notes
2. Add to USER_MANUAL.md if user-facing
3. Run `dome:sync-docs`
4. Commit with descriptive message

### ❌ DON'T DO THIS

```
❌ Open editor → Write migration → Write code → Stuck → Ask "what was I building?"
❌ Build UI first without planning database
❌ Code without documenting purpose
❌ Skip documentation sync
```

### ✅ DO THIS

```
✅ Write planning doc → Document purpose → Create checklist → Code confidently
✅ Design database on paper first
✅ Document business rules upfront
✅ Sync docs after changes
```

### Benefits of Planning First

| Benefit | Explanation |
|---------|-------------|
| **Clarity** | Know exactly what to build |
| **No rework** | Catch issues before coding |
| **AI Context** | AI can help better with documented plans |
| **Team Alignment** | Everyone knows the plan |
| **Future Reference** | Remember why decisions were made |

---

## Table: `dome_doc_erds`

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

### Helper Methods (DomeDocErd Model)

```php
// Generate Mermaid from relationships
$erd = DomeDocErd::where('slug', 'full-database-erd')->first();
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

## Table: `dome_doc_tables`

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

### Helper Methods (DomeDocTable Model)

```php
// Auto-detect columns from actual database
$fields = DomeDocTable::detectColumnsFromTable('sales_invoice_heads', 'mysql');

// Get specific field documentation
$doc = DomeDocTable::where('table_name', 'sales_invoice_heads')->first();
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

## Table: `dome_doc_workflows`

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

## Table: `dome_doc_forms`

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

## Table: `dome_doc_concepts`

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

1. **New Table Created** → Add entry to `dome_doc_tables`
2. **New Workflow Implemented** → Add entry to `dome_doc_workflows`
3. **New Form/Resource Created** → Add entry to `dome_doc_forms`
4. **Architecture Decision Made** → Add entry to `dome_doc_concepts`
5. **Bug Found & Fixed** → Document in relevant table's `notes`
6. **Analysis Done by AI** → Save findings in `dome_doc_concepts`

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

1. **Check existing docs first** - Query `dome_doc_*` tables before analysis
2. **Update, don't duplicate** - If doc exists, update it instead of creating new
3. **Be specific** - Include file paths, class names, line numbers
4. **Add context** - Explain the "why" not just the "what"
5. **Use categories** - Properly categorize concepts for easy retrieval

---

## 🔄 Documentation Sync (IMPORTANT)

### Why Sync?

Documentation is stored in database (`dome_doc_*` tables), but AI can only read files in workspace. The sync command exports documentation to markdown files.

### When to Sync

**MANDATORY:** Run sync in these situations:

| Situation | Action |
|-----------|--------|
| After updating table documentation | `php artisan dome:sync-docs --type=tables` |
| After updating ERD | `php artisan dome:sync-docs --type=erds` |
| After updating workflows | `php artisan dome:sync-docs --type=workflows` |
| After updating concepts | `php artisan dome:sync-docs --type=concepts` |
| After running `dome:scan-tables` | `php artisan dome:sync-docs` |
| After running seeder | `php artisan dome:sync-docs` |
| Before committing documentation changes | `php artisan dome:sync-docs` |

### Sync Commands

```bash
# Sync all documentation (recommended)
php artisan dome:sync-docs

# Sync specific type
php artisan dome:sync-docs --type=tables
php artisan dome:sync-docs --type=erds
php artisan dome:sync-docs --type=workflows
php artisan dome:sync-docs --type=concepts

# Sync tables for specific connection
php artisan dome:sync-docs --type=tables --connection=mysql
php artisan dome:sync-docs --type=tables --connection=sqlsrv_tgu
```

### Generated Files

| File | Content |
|------|---------|
| `docs/DOC_INDEX.md` | Main index for AI (start here) |
| `docs/DATABASE_TABLES.md` | Overview all tables |
| `docs/DATABASE_TABLES_mysql.md` | DOME tables with fields |
| `docs/DATABASE_TABLES_sqlsrv_tgu.md` | SQL Server tables with fields |
| `docs/ERD_DIAGRAMS.md` | All ERD diagrams |
| `docs/WORKFLOWS.md` | All workflows |
| `docs/BUSINESS_CONCEPTS.md` | All business concepts |

### For AI Assistants

When starting a session, read `docs/DOC_INDEX.md` for documentation overview:

```
# Key files to read:
docs/DOC_INDEX.md              # Start here
docs/DATABASE_TABLES.md        # Table overview
docs/DATABASE_TABLES_mysql.md  # DOME table details
docs/ERD_DIAGRAMS.md           # Relationships
```

---

## Related Documentation Files

| File | Description |
|------|-------------|
| [DATABASE_TABLES.md](DATABASE_TABLES.md) | Database table reference & statistics |
| [FINANCE_UI_DOCUMENTATION.md](FINANCE_UI_DOCUMENTATION.md) | Finance module UI (AR Dashboard, Customer List, Payment History) |
| [CHAT_SYSTEM_DOCUMENTATION.md](CHAT_SYSTEM_DOCUMENTATION.md) | Chat system documentation |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Application architecture overview |
| [so_sync_documentation.md](so_sync_documentation.md) | SO Sync process documentation |
