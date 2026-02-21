<?php

namespace Database\Seeders;

use App\Models\DomeDocTable;
use App\Models\DomeDocWorkflow;
use App\Models\DomeDocConcept;
use App\Models\DomeDocErd;
use Illuminate\Database\Seeder;

class CustomerImportDocSeeder extends Seeder
{
    public function run(): void
    {
        $this->info('📝 Seeding Customer Import & Sync documentation...');

        // =====================================================
        // CONCEPT DOCUMENTATION
        // =====================================================

        DomeDocConcept::updateOrCreate(
            ['slug' => 'customer-import-staging'],
            [
                'title' => 'Customer Import Staging Pattern',
                'category' => 'architecture',
                'summary' => 'Import data goes to staging table first for approval before updating master data',
                'context' => <<<'MD'
## Problem

Customer data exists in multiple systems (DOME internal + Lucia). Direct import can:
- Overwrite important data without review
- No audit trail of what changed
- No way to reject bad data
- Cannot track data source

## Business Need

1. **Data Safety** - Review before overwrite
2. **Source Tracking** - Know which data came from Lucia vs internal
3. **Audit Compliance** - Track all changes
4. **Quality Control** - Approve/reject imports
MD,
                'solution' => <<<'MD'
## Solution: Staging → Approval → Master

```
Import CSV → customer_imports (staging)
           → Review & Compare
           → Approve/Reject
           → Update customers (master) + Log
```

### Key Components

1. **Staging Table** (`customer_imports`)
   - Holds imported data temporarily
   - Status: pending/approved/rejected
   - Links to existing customer if found

2. **Change Detection**
   - Compare imported vs existing field by field
   - Store differences in JSON
   - Highlight in UI

3. **Approval Workflow**
   - Single or bulk approval
   - Creates sync log entry
   - Updates master + sets source

4. **Audit Trail** (`customer_sync_logs`)
   - Every change logged
   - Who, when, what changed
   - Immutable history
MD,
                'implementation' => <<<'MD'
## Implementation Components

### Services
- `CustomerImportService` - Handles import, matching, comparison
- `CustomerSyncService` - Syncs approved data to master, creates logs

### Models
- `CustomerImport` - Staging model
- `Customer` - Master model (add source, synced_at fields)
- `CustomerSyncLog` - Audit log model

### UI Pages
- Import page: Upload CSV
- Review page: Side-by-side comparison
- History page: Timeline of changes

### Pattern Used Elsewhere
- Invoice import: `sales_invoice_heads` → validation → RCM sync
- SO import: `so_heads` → validation → ordertake sync
MD,
            ]
        );

        DomeDocConcept::updateOrCreate(
            ['slug' => 'customer-source-tracking'],
            [
                'title' => 'Customer Data Source Tracking',
                'category' => 'rule',
                'summary' => 'Track origin of customer data (internal, lucia, etc.) for quality analysis',
                'context' => <<<'MD'
## Business Requirement

Customer data can come from:
- **Internal** - Created manually in DOME
- **Lucia** - Imported from Lucia system
- **Other systems** - Future integrations

Need to track source for:
- Data quality analysis by source
- Conflict resolution (which source is authoritative?)
- Audit and compliance
MD,
                'solution' => <<<'MD'
## Solution

Add `source` field to `customers` table:

```php
$table->string('source', 50)->default('internal'); // 'internal', 'lucia', etc.
$table->timestamp('synced_at')->nullable(); // Last sync time
```

### Source Values

| Value | Description |
|-------|-------------|
| `internal` | Created manually in DOME (default) |
| `lucia` | Imported from Lucia system |
| `manual` | Bulk manual import via CSV |
| `api` | Created via API |

### Usage

- Filter customers by source
- Dashboard: breakdown by source
- Export includes source
- Conflict resolution: prefer source by priority
MD,
            ]
        );

        // =====================================================
        // WORKFLOW DOCUMENTATION
        // =====================================================

        DomeDocWorkflow::updateOrCreate(
            ['slug' => 'customer-import-sync'],
            [
                'title' => 'Customer Import & Sync Workflow',
                'summary' => 'Import customers from external systems with approval workflow',
                'trigger' => <<<'MD'
## Triggers

- User uploads CSV file in Customer Import page
- Scheduled daily sync from Lucia system (if configured)
- Manual bulk import via API
MD,
                'steps' => <<<'MD'
## Steps

### 1. Import CSV

**User Action:**
- Navigate to Customer Import page
- Select source (Lucia, Manual, etc.)
- Upload CSV file
- Click "Import"

**System Process:**
```php
CustomerImportService::importFromCsv($file, $source)
  → Validate CSV format
  → Parse rows
  → Insert to customer_imports (status = pending)
  → Generate batch_id for grouping
  → Return summary: X new, Y updates
```

### 2. Match Existing Customers

**System Process (Auto):**
```php
CustomerImportService::matchExistingCustomers($batchId)
  → For each import record:
    → Find customer by retailer_code
    → If found: store existing_customer_id
    → If not found: mark as new customer
```

### 3. Detect Changes

**System Process (Auto):**
```php
CustomerImportService::detectChanges($importId)
  → Compare import vs existing field by field
  → Store differences in changes_detected JSON:
    {
      "phone": {"old": "021-1234", "new": "021-5678"},
      "email": {"old": "old@mail.com", "new": "new@mail.com"}
    }
```

### 4. Review & Compare

**User Action:**
- Navigate to Review page for batch
- Filter: New only / Updates only / All
- View side-by-side comparison
- See highlighted changes

**UI Display:**
```
+-----------------------------------------+
| Field  | Existing     | Imported   | Δ |
+-----------------------------------------+
| Phone  | 021-1234     | 021-5678   | ✓ |
| Email  | old@mail.com | new@mail   | ✓ |
| Name   | Toko A       | Toko A     |   |
+-----------------------------------------+
```

### 5. Approve/Reject

**User Action:**
- Review changes
- Click "Approve" or "Reject"
- For reject: enter reason
- Can approve individually or bulk

**System Process (Approve):**
```php
CustomerImportService::approveImport($importId, $userId)
  → Update import: status = 'approved', approved_by, approved_at
  → Call CustomerSyncService::syncToMaster($importId)
    → If new customer: create in customers table
    → If update: update existing customer
    → Set source, synced_at
    → Create sync log entries for each field
```

**System Process (Reject):**
```php
CustomerImportService::rejectImport($importId, $userId, $reason)
  → Update import: status = 'rejected', rejection_reason
  → Keep in staging for audit (auto-delete after 90 days)
```

### 6. Sync to Master

**System Process (Internal):**
```php
CustomerSyncService::syncToMaster($importId)
  → Begin transaction
  → Get approved import record
  → If new customer:
    → Create in customers table
    → Log: action = 'created', source
  → If update:
    → Get changes from changes_detected JSON
    → Update each changed field
    → For each field: Create sync log entry
  → Update customer.source, customer.synced_at
  → Commit transaction
```

### 7. Audit Log Creation

**System Process (Auto):**
```php
CustomerSyncService::createSyncLog($customerId, $action, $changes, $userId)
  → For each changed field:
    → Insert to customer_sync_logs:
      - customer_id
      - action ('updated')
      - source (from import)
      - field_name
      - old_value
      - new_value
      - changed_by (user_id)
      - created_at
```

### 8. View History

**User Action:**
- Open customer detail
- Click "History" tab

**Display:**
```
Timeline View
+-------------------------------------------+
| 2026-02-18 10:30 - Updated by Admin      |
| Source: lucia                            |
|   • Phone: 021-1234 → 021-5678           |
|   • Email: old@mail.com → new@mail.com   |
+-------------------------------------------+
| 2026-02-15 14:20 - Verified by Manager   |
| Source: manual                           |
+-------------------------------------------+
```

## Error Handling

- **Duplicate in same batch**: Skip, show warning
- **Invalid retailer_code format**: Reject row, show error
- **Required field missing**: Reject row, show error
- **Large file (>10k rows)**: Queue import job
- **Concurrent approval**: Lock row, retry
MD,
                'validations' => <<<'MD'
## Validations

### CSV Format
- Required columns: retailer_code, name
- Optional columns: address, city, phone, mobile, email, pic_name, latitude, longitude, credit_limit, store_type
- Encoding: UTF-8
- Maximum file size: 10 MB
- Maximum rows: 10,000 (larger files queued)

### Field Validations
- retailer_code: Required, max 100 chars, alphanumeric + dash/underscore
- name: Required, max 255 chars
- phone/mobile: Max 50 chars, numeric with optional + - ( ) space
- email: Valid email format, max 255 chars
- latitude: Decimal(-90 to 90)
- longitude: Decimal(-180 to 180)
- credit_limit: Numeric, >= 0
- store_type: Enum (cash, credit)
MD,
                'error_handling' => <<<'MD'
## Error Handling

### Import Errors
- Parse error: Show line number, skip row, continue
- Duplicate retailer_code in batch: Skip, log warning
- Invalid data format: Skip row, add to error report
- Missing required fields: Skip row, add to error report

### Sync Errors
- Customer not found during update: Create as new
- Concurrent update: Lock row, retry 3x, fail gracefully
- Database error: Rollback transaction, mark import as failed
- Validation error during sync: Revert to pending, notify user

### Recovery
- Failed imports can be retried after fixing data
- Partial imports supported (resume from last success)
- Error report downloadable as CSV
MD,
                'related_code' => <<<'MD'
## Related Code

### Services
- `app/Services/CustomerImportService.php` - Import logic, matching, comparison
- `app/Services/CustomerSyncService.php` - Sync to master, audit logging

### Models
- `app/Models/CustomerImport.php` - Import staging model
- `app/Models/Customer.php` - Master customer model
- `app/Models/CustomerSyncLog.php` - Audit log model

### Jobs
- `app/Jobs/ProcessCustomerImport.php` - Queue job for large imports

### Controllers
- `app/Http/Controllers/CustomerImportController.php` - Upload, review, approve

### Filament Resources
- `app/Filament/Resources/CustomerImportResource.php`
- `app/Filament/Resources/CustomerResource.php`

### Views
- `resources/views/filament/pages/customer-import.blade.php`
- `resources/views/filament/pages/customer-import-review.blade.php`
MD,
                'notes' => <<<'MD'
## Important Notes

1. **Data Retention**: Approved imports kept permanently, rejected auto-deleted after 90 days
2. **Performance**: Batch import for >1000 rows runs as queue job
3. **Locking**: Row-level locking prevents concurrent approval
4. **Audit Trail**: Immutable - sync logs never deleted or updated
5. **Source Priority**: lucia > manual > internal, configurable
6. **Duplicate Detection**: By retailer_code only, case-insensitive
7. **Change Detection**: Field-by-field comparison, NULL vs empty string treated as different
8. **Approval Permissions**: Requires 'approve-customer-import' permission

## Mermaid Diagram
```mermaid
graph TD
    A[Upload CSV] --> B[Parse & Validate]
    B --> C[Insert to customer_imports]
    C --> D[Match Existing by retailer_code]
    D --> E{Match Found?}
    E -->|Yes| F[Store existing_customer_id]
    E -->|No| G[Mark as New]
    F --> H[Detect Changes]
    G --> I[Status = Pending]
    H --> I
    I --> J[Review UI]
    J --> K{User Decision}
    K -->|Approve| L[Sync to Master]
    K -->|Reject| M[Mark Rejected]
    K -->|Edit| N[Modify Import Data]
    N --> J
    L --> O[Update customers table]
    L --> P[Create sync_logs]
    O --> Q[Set source & synced_at]
    P --> Q
    M --> R[Store rejection_reason]
```
MD,
                'doc_updated_at' => now(),
            ]
        );

        // =====================================================
        // TABLE DOCUMENTATION
        // =====================================================

        DomeDocTable::updateOrCreate(
            ['table_name' => 'customer_imports', 'connection' => 'mysql'],
            [
                'display_name' => 'Customer Imports (Staging)',
                'purpose' => 'Staging table untuk import customer dari sistem eksternal sebelum di-approve ke master table',
                'fields' => [
                    ['name' => 'id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Primary key', 'relation' => null],
                    ['name' => 'import_batch_id', 'type' => 'varchar(100)', 'nullable' => false, 'description' => 'Batch identifier untuk group imports', 'relation' => null],
                    ['name' => 'source', 'type' => 'varchar(50)', 'nullable' => false, 'description' => 'Sumber data: lucia, manual, api, dll', 'relation' => null],
                    ['name' => 'retailer_code', 'type' => 'varchar(100)', 'nullable' => false, 'description' => 'Kode customer (untuk matching)', 'relation' => null],
                    ['name' => 'name', 'type' => 'varchar(255)', 'nullable' => true, 'description' => 'Nama customer/toko', 'relation' => null],
                    ['name' => 'address', 'type' => 'text', 'nullable' => true, 'description' => 'Alamat lengkap', 'relation' => null],
                    ['name' => 'city', 'type' => 'varchar(100)', 'nullable' => true, 'description' => 'Kota', 'relation' => null],
                    ['name' => 'phone', 'type' => 'varchar(50)', 'nullable' => true, 'description' => 'Nomor telepon', 'relation' => null],
                    ['name' => 'mobile', 'type' => 'varchar(50)', 'nullable' => true, 'description' => 'Nomor HP/mobile', 'relation' => null],
                    ['name' => 'email', 'type' => 'varchar(255)', 'nullable' => true, 'description' => 'Email address', 'relation' => null],
                    ['name' => 'pic_name', 'type' => 'varchar(255)', 'nullable' => true, 'description' => 'Nama PIC (Person In Charge)', 'relation' => null],
                    ['name' => 'latitude', 'type' => 'decimal(10,8)', 'nullable' => true, 'description' => 'GPS Latitude', 'relation' => null],
                    ['name' => 'longitude', 'type' => 'decimal(11,8)', 'nullable' => true, 'description' => 'GPS Longitude', 'relation' => null],
                    ['name' => 'credit_limit', 'type' => 'decimal(18,2)', 'nullable' => true, 'description' => 'Credit limit customer', 'relation' => null],
                    ['name' => 'store_type', 'type' => 'varchar(50)', 'nullable' => true, 'description' => 'Tipe toko: cash atau credit', 'relation' => null],
                    ['name' => 'existing_customer_id', 'type' => 'bigint', 'nullable' => true, 'description' => 'Link ke existing customer jika ditemukan', 'relation' => ['table' => 'customers', 'column' => 'id']],
                    ['name' => 'status', 'type' => 'enum(pending,approved,rejected)', 'nullable' => false, 'description' => 'Status approval', 'relation' => null],
                    ['name' => 'changes_detected', 'type' => 'json', 'nullable' => true, 'description' => 'Array fields yang berbeda dari existing', 'relation' => null],
                    ['name' => 'approved_by', 'type' => 'bigint', 'nullable' => true, 'description' => 'User ID yang approve', 'relation' => ['table' => 'users', 'column' => 'id']],
                    ['name' => 'approved_at', 'type' => 'timestamp', 'nullable' => true, 'description' => 'Waktu approval', 'relation' => null],
                    ['name' => 'rejection_reason', 'type' => 'text', 'nullable' => true, 'description' => 'Alasan reject (jika status=rejected)', 'relation' => null],
                    ['name' => 'created_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Waktu import', 'relation' => null],
                    ['name' => 'updated_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Waktu last update', 'relation' => null],
                ],
                'notes' => 'Staging table. Data akan dihapus otomatis setelah 90 hari untuk yang rejected. Approved tetap disimpan untuk audit.',
                'doc_updated_at' => now(),
            ]
        );

        DomeDocTable::updateOrCreate(
            ['table_name' => 'customer_sync_logs', 'connection' => 'mysql'],
            [
                'display_name' => 'Customer Sync Logs (Audit Trail)',
                'purpose' => 'Audit trail untuk semua perubahan data customer. Immutable log untuk compliance.',
                'fields' => [
                    ['name' => 'id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Primary key', 'relation' => null],
                    ['name' => 'customer_id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Customer yang di-update', 'relation' => ['table' => 'customers', 'column' => 'id']],
                    ['name' => 'import_id', 'type' => 'bigint', 'nullable' => true, 'description' => 'Link ke customer_imports jika dari import', 'relation' => ['table' => 'customer_imports', 'column' => 'id']],
                    ['name' => 'action', 'type' => 'enum(created,updated,verified,archived)', 'nullable' => false, 'description' => 'Tipe aksi yang dilakukan', 'relation' => null],
                    ['name' => 'source', 'type' => 'varchar(50)', 'nullable' => false, 'description' => 'Sumber perubahan: lucia, manual, internal, etc', 'relation' => null],
                    ['name' => 'field_name', 'type' => 'varchar(100)', 'nullable' => true, 'description' => 'Field yang berubah (NULL untuk create)', 'relation' => null],
                    ['name' => 'old_value', 'type' => 'text', 'nullable' => true, 'description' => 'Nilai sebelum perubahan', 'relation' => null],
                    ['name' => 'new_value', 'type' => 'text', 'nullable' => true, 'description' => 'Nilai setelah perubahan', 'relation' => null],
                    ['name' => 'changed_by', 'type' => 'bigint', 'nullable' => false, 'description' => 'User ID yang melakukan perubahan', 'relation' => ['table' => 'users', 'column' => 'id']],
                    ['name' => 'ip_address', 'type' => 'varchar(45)', 'nullable' => true, 'description' => 'IP address user', 'relation' => null],
                    ['name' => 'user_agent', 'type' => 'text', 'nullable' => true, 'description' => 'Browser/client info', 'relation' => null],
                    ['name' => 'notes', 'type' => 'text', 'nullable' => true, 'description' => 'Catatan tambahan dari user', 'relation' => null],
                    ['name' => 'created_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Waktu perubahan terjadi', 'relation' => null],
                ],
                'notes' => 'IMMUTABLE table. Tidak boleh di-update atau delete. Hanya insert. Index pada customer_id, changed_by, created_at untuk query cepat.',
                'doc_updated_at' => now(),
            ]
        );

        // Update existing customers table documentation
        $customersTable = DomeDocTable::where('table_name', 'customers')
            ->where('connection', 'mysql')
            ->first();

        if (!$customersTable) {
            // If doesn't exist, create it
            DomeDocTable::create([
                'table_name' => 'customers',
                'connection' => 'mysql',
                'display_name' => 'Customers (Master)',
                'purpose' => 'Master data customer/retailer. Updated dari multiple sources dengan tracking.',
                'fields' => [
                    ['name' => 'id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Primary key', 'relation' => null],
                    ['name' => 'retailer_code', 'type' => 'varchar(100)', 'nullable' => false, 'description' => 'Kode unik customer (unique)', 'relation' => null],
                    ['name' => 'name', 'type' => 'varchar(255)', 'nullable' => false, 'description' => 'Nama customer/toko', 'relation' => null],
                    ['name' => 'source', 'type' => 'varchar(50)', 'nullable' => false, 'description' => 'Sumber data: internal, lucia, manual, api', 'relation' => null],
                    ['name' => 'synced_at', 'type' => 'timestamp', 'nullable' => true, 'description' => 'Waktu terakhir sync dari external source', 'relation' => null],
                    ['name' => 'sync_status', 'type' => 'enum(active,pending_update,archived)', 'nullable' => false, 'description' => 'Status sync', 'relation' => null],
                    ['name' => 'last_verified_at', 'type' => 'timestamp', 'nullable' => true, 'description' => 'Waktu terakhir data diverifikasi correct', 'relation' => null],
                    ['name' => 'verified_by', 'type' => 'bigint', 'nullable' => true, 'description' => 'User yang verified', 'relation' => ['table' => 'users', 'column' => 'id']],
                ],
                'notes' => 'NEW FIELDS ADDED: source, synced_at, sync_status, last_verified_at, verified_by untuk support multi-source sync.',
                'doc_updated_at' => now(),
            ]);
        }

        // =====================================================
        // ERD DOCUMENTATION
        // =====================================================

        DomeDocErd::updateOrCreate(
            ['slug' => 'customer-import-erd'],
            [
                'title' => 'Customer Import & Sync ERD',
                'scope' => 'module',
                'description' => 'Entity relationships for customer import & sync feature',
                'entities' => [
                    ['table' => 'customer_imports', 'alias' => 'Customer Import (Staging)', 'connection' => 'mysql', 'key_columns' => ['id', 'retailer_code', 'import_batch_id']],
                    ['table' => 'customers', 'alias' => 'Customer (Master)', 'connection' => 'mysql', 'key_columns' => ['id', 'retailer_code', 'source']],
                    ['table' => 'customer_sync_logs', 'alias' => 'Customer Sync Log', 'connection' => 'mysql', 'key_columns' => ['id', 'customer_id', 'import_id']],
                    ['table' => 'users', 'alias' => 'Users', 'connection' => 'mysql', 'key_columns' => ['id', 'name', 'email']],
                ],
                'relationships' => [
                    ['from_table' => 'customer_imports', 'from_column' => 'existing_customer_id', 'to_table' => 'customers', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'Import links to existing customer if found'],
                    ['from_table' => 'customer_imports', 'from_column' => 'approved_by', 'to_table' => 'users', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'User who approved import'],
                    ['from_table' => 'customer_sync_logs', 'from_column' => 'customer_id', 'to_table' => 'customers', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'Log belongs to customer'],
                    ['from_table' => 'customer_sync_logs', 'from_column' => 'import_id', 'to_table' => 'customer_imports', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'Log can trace back to import'],
                    ['from_table' => 'customer_sync_logs', 'from_column' => 'changed_by', 'to_table' => 'users', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'User who made the change'],
                    ['from_table' => 'customers', 'from_column' => 'verified_by', 'to_table' => 'users', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'User who verified data'],
                ],
                'mermaid' => <<<'MERMAID'
erDiagram
    customer_imports }o--|| customers : "links to (if existing)"
    customer_imports }o--|| users : "approved by"
    customer_sync_logs }o--|| customers : "logs changes for"
    customer_sync_logs }o--o| customer_imports : "originated from"
    customer_sync_logs }o--|| users : "changed by"
    customers }o--o| users : "verified by"

    customer_imports {
        bigint id PK
        varchar import_batch_id
        varchar source
        varchar retailer_code
        varchar name
        bigint existing_customer_id FK
        enum status
        json changes_detected
        bigint approved_by FK
        timestamp approved_at
    }

    customers {
        bigint id PK
        varchar retailer_code UK
        varchar name
        varchar source
        timestamp synced_at
        enum sync_status
        timestamp last_verified_at
        bigint verified_by FK
    }

    customer_sync_logs {
        bigint id PK
        bigint customer_id FK
        bigint import_id FK
        enum action
        varchar source
        varchar field_name
        text old_value
        text new_value
        bigint changed_by FK
        timestamp created_at
    }

    users {
        bigint id PK
        varchar name
        varchar email UK
    }
MERMAID,
                'notes' => <<<'MD'
## Flow

1. Import → `customer_imports` (staging, status=pending)
2. System matches by `retailer_code` → sets `existing_customer_id`
3. System detects changes → stores in `changes_detected` JSON
4. User reviews → Approves → sets `approved_by` and `approved_at`
5. Sync service → Updates `customers` table → sets `source` and `synced_at`
6. For each field changed → Creates entry in `customer_sync_logs`

## Key Points

- `customer_imports` is temporary staging (auto-cleanup after 90 days for rejected)
- `customers` is master data (permanent)
- `customer_sync_logs` is immutable audit trail (never delete)
- All tables indexed on foreign keys for performance
MD,
                'doc_updated_at' => now(),
            ]
        );

        $this->info('✅ Customer Import & Sync documentation seeded!');
        $this->info('   Run: php artisan dome:sync-docs');
    }

    protected function info($message)
    {
        echo $message . PHP_EOL;
    }
}
