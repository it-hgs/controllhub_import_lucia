# Invoice Management System Documentation

## Overview

Sistem Invoice Management mengelola invoice yang di-generate dari Sales Order (SO) dan mengirimkannya ke RCM import tables setelah melalui proses approval.

---

## Architecture

### Database Structure

#### Local MySQL Tables

**1. so_invoice_h (Header)**
- Menyimpan data header invoice
- Fields: 35 kolom termasuk invoice_number, retailer info, amounts, approval status, sync status
- Primary Key: id
- Key Fields:
  - `invoice_number`: Format INV-{AREACODE}-YYMMDD-XXXX
  - `approval_status`: PENDING | APPROVED | REJECTED
  - `sync_status`: NOT_SYNCED | SYNCED | FAILED
  - `external_reference`: INV-YYYYMM-XXXXX (RCM invoice code)

**2. so_invoice_d (Detail)**
- Menyimpan data detail invoice (line items)
- Fields: 17 kolom termasuk SKU, quantity, price, amounts
- Relationship: belongsTo SoInvoiceH

#### Remote SQL Server Tables (RCM)

**1. tgu_tr_invoice_h_import**
- Tabel import header invoice di RCM
- 52 kolom dengan key fields:
  - `invimp_code`: Generated code INV-YYYYMM-XXXXX
  - `invoice_number`: Original invoice number
  - `rec_comcode`: Cabang description
  - `rec_areacode`: Area code
  - `site_code`: City from ms_cabang

**2. tgu_tr_invoice_d_import**
- Tabel import detail invoice di RCM
- 31 kolom dengan key fields:
  - `invimp_code`: Link ke header
  - `invimp_no`: Line number (INT)
  - `invoice_number`: Original invoice number

---

## Workflow

### 1. Invoice Generation
```
SO Head (APPROVED) 
    → Generate Invoice Job
        → Create so_invoice_h (status: PENDING)
        → Create so_invoice_d (per product)
```

### 2. Approval Workflow
```
PENDING → [User Action] → APPROVED or REJECTED
```

**Actions Available:**
- **Approve**: Set approval_status = APPROVED, ready untuk sync
- **Reject**: Set approval_status = REJECTED dengan rejection_reason

### 3. Sync to RCM
```
APPROVED Invoice
    → Sync Action
        → Generate invimp_code (INV-YYYYMM-XXXXX)
        → Map fields (Header + Detail)
        → Insert to RCM tables
        → Update sync_status = SYNCED
```

---

## Field Mapping

### Header Mapping (Local → RCM)

| Local Field | RCM Field | Notes |
|------------|-----------|-------|
| invoice_number | invoice_number | Original invoice number |
| rec_areacode | rec_areacode | Area code (TGU0008, etc) |
| - | rec_comcode | From ms_cabang.cab_desc by areacode |
| - | site_code | From ms_cabang.cab_add_city by areacode |
| - | invimp_code | Generated: INV-YYYYMM-XXXXX |
| so_number | sales_order_number | SO reference |
| - | type | Fixed: 'CS' |
| retailer_code | retailer_code | Toko code |
| retailer_name | retailer_name | Toko name |
| retailer_code | billing_retailer_code | Same as retailer_code |
| retailer_name | billing_retailer_name | Same as retailer_name |
| sr_code | sales_representative_code | Sales rep code |
| invoice_date | invoice_date | Format: Y-m-d |
| so_date | sales_order_date | Format: Y-m-d |
| payment_method (0/1) | terms | 0 = CASH (0), 1 = CREDIT (12) |
| grand_total | net_value | Including PPN |
| total_items | line_count | Number of line items |
| - | last_updated_at | now() |
| rec_areacode | branch_code | Same as rec_areacode |
| - | status | Fixed: 'NONE' |
| - | movloc_code | Fixed: 'NONE' |
| preferred_unit_bisnis | client | Heinz, Kraft, etc |
| - | client_status | Fixed: '01' |
| - | Dispatch_to | Fixed: 'NONE' |
| - | Kulier | Fixed: 'NONE' |
| - | rec_status | Fixed: '1' |
| - | rec_usercreated | Current user |
| - | rec_userupdate | Current user |
| - | rec_datecreated | now() |
| - | rec_dateupdate | now() |

### Detail Mapping (Local → RCM)

| Local Field | RCM Field | Type | Notes |
|------------|-----------|------|-------|
| - | rec_comcode | string | From header via ms_cabang.cab_desc |
| header.rec_areacode | rec_areacode | string | From header |
| - | invimp_code | string | Generated code |
| line_number | invimp_no | **INT** | Cast to integer |
| - | site_code | string | From ms_cabang.cab_add_city |
| header.invoice_number | invoice_number | string | From header |
| - | type | string | Fixed: 'SD' |
| line_number | line_number | **INT** | Cast to integer |
| sku | distributor_stock_keeping_unit | string | Product code |
| quantity | unit_quantity | **INT** | Cast to integer |
| uom | unit | string | PCS, CTN, etc |
| unit_price | unit_price | float | Price per unit |
| line_total | gross_value | float | Line total |
| line_total | net_value | float | Same as gross_value |
| - | last_updated_at | datetime | now() |

---

## Invoice Number Formats

### Local Invoice Number
```
Format: INV-{AREACODE}-YYMMDD-XXXX
Example: INV-TGU0008-260203-0001

- AREACODE: Area code (TGU0008)
- YYMMDD: Date (260203 = 2026-02-03)
- XXXX: Sequential number per area per day
```

### RCM Import Code (invimp_code)
```
Format: INV-YYYYMM-XXXXX
Example: INV-202602-00001

- YYYYMM: Year-Month (202602 = February 2026)
- XXXXX: Sequential number (reset monthly)
- Uses database lock to prevent race conditions
```

---

## Service Layer

### SoInvoiceRcmSyncService

**Location:** `app/Services/SoInvoiceRcmSyncService.php`

#### Main Methods

**1. syncInvoice(SoInvoiceH $invoice): array**
```php
// Sync single invoice to RCM
// Returns: ['success' => bool, 'message' => string, 'reference' => string]
```

**2. syncBatch(Collection $invoices): array**
```php
// Sync multiple invoices
// Returns: ['total' => int, 'success' => int, 'failed' => int, 'results' => array]
```

**3. generateInvimpCode(): string**
```php
// Generate INV-YYYYMM-XXXXX with monthly reset
// Uses transaction lock to prevent duplicates
```

**4. getCabangDesc(string $areaCode): ?string**
```php
// Get cab_desc from ms_cabang
// Cached for 1 hour
```

**5. getSiteCode(string $areaCode): ?string**
```php
// Get cab_add_city from ms_cabang
// Cached for 1 hour
```

---

## Background Job

### SyncInvoiceToRcmJob

**Location:** `app/Jobs/SyncInvoiceToRcmJob.php`

**Configuration:**
- Queue: `invoice-sync`
- Tries: 3
- Backoff: [60, 300, 900] seconds (1min, 5min, 15min)
- Timeout: 5 minutes

**Usage:**
```php
SyncInvoiceToRcmJob::dispatch($invoice)
    ->onQueue('invoice-sync');
```

---

## UI Components

### Invoice Table

**Location:** `app/Filament/Resources/SoInvoices/Tables/SoInvoicesTable.php`

#### Columns (19)
- invoice_number
- order_code_h
- so_number
- retailer_code
- rec_areacode
- invoice_status
- approval_status (badge)
- sync_status (badge)
- grand_total (with sum)
- total_items
- total_quantity
- invoice_date
- so_date
- approved_by
- approved_at
- external_reference
- sync_attempts
- last_sync_at
- created_at

#### Filters (5)
1. Invoice Status
2. Approval Status (PENDING, APPROVED, REJECTED)
3. Sync Status (NOT_SYNCED, SYNCED, FAILED)
4. Area Code
5. Created Date Range

#### Actions

**Record Actions (Per Invoice):**

1. **View** 
   - Icon: eye
   - Displays full invoice details

2. **Approve** ✅
   - Visible: approval_status = PENDING
   - Action: Set status to APPROVED
   - Shows: Invoice details confirmation

3. **Reject** ❌
   - Visible: approval_status = PENDING
   - Requires: rejection_reason (textarea)
   - Action: Set status to REJECTED

4. **Kirim** ✈️
   - Visible: approval_status = APPROVED AND sync_status ≠ SYNCED
   - Shows: Area, Retailer, Total confirmation
   - Action: Sync to RCM
   - Validates: Area code not empty

5. **Lihat RCM Ref** 🔗
   - Visible: sync_status = SYNCED AND has external_reference
   - Shows: Modal with RCM details

**Bulk Actions:**

1. **Approve Terpilih** ✅
   - Approve multiple PENDING invoices
   - Shows: Count to approve

2. **Reject Terpilih** ❌
   - Reject multiple PENDING invoices
   - Requires: rejection_reason

3. **Kirim Terpilih ke RCM** ✈️
   - Sync multiple APPROVED invoices
   - Shows: Count per area
   - Validates: All have area code
   - Filters: Only APPROVED & NOT_SYNCED

**Header Actions:**

1. **Kirim Semua ke RCM** ✈️
   - Sync all APPROVED & NOT_SYNCED invoices
   - Shows: Total count and breakdown per area
   - Validates: All have area code

---

## Sync Process Details

### 1. Pre-Sync Validation

```php
// Check approval status
if ($invoice->approval_status !== 'APPROVED') {
    return ['success' => false, 'message' => 'Invoice not approved'];
}

// Check if already synced
if ($invoice->sync_status === 'SYNCED') {
    return ['success' => false, 'message' => 'Already synced'];
}

// Validate area code
if (empty($invoice->rec_areacode)) {
    return ['success' => false, 'message' => 'Area code empty'];
}
```

### 2. Code Generation

```php
DB::transaction(function() {
    // Lock table for reading
    $lastInvoice = DB::connection('sqlsrv_tgu')
        ->table('tgu_tr_invoice_h_import')
        ->where('invimp_code', 'LIKE', 'INV-202602-%')
        ->orderByDesc('invimp_code')
        ->lockForUpdate()
        ->value('invimp_code');
    
    // Extract and increment
    $sequence = $lastInvoice ? substr($lastInvoice, -5) + 1 : 1;
    
    // Format: INV-202602-00001
    return "INV-202602-" . str_pad($sequence, 5, '0', STR_PAD_LEFT);
});
```

### 3. Data Mapping

```php
// Prepare header
$headerData = $this->prepareHeaderData($invoice, $invimpCode);

// Prepare details (with casting)
$detailsData = $invoice->details->map(function($detail) use ($invimpCode) {
    return $this->prepareDetailData($detail, $invimpCode);
});
```

### 4. Insert to RCM

```php
DB::connection('sqlsrv_tgu')->transaction(function() use ($headerData, $detailsData) {
    // Insert header
    DB::connection('sqlsrv_tgu')
        ->table('tgu_tr_invoice_h_import')
        ->insert($headerData);
    
    // Insert details (batch)
    DB::connection('sqlsrv_tgu')
        ->table('tgu_tr_invoice_d_import')
        ->insert($detailsData->toArray());
});
```

### 5. Update Status

```php
$invoice->update([
    'sync_status' => 'SYNCED',
    'external_reference' => $invimpCode,
    'last_sync_at' => now(),
    'sync_attempts' => $invoice->sync_attempts + 1,
    'sync_message' => 'Sync successful'
]);
```

---

## Error Handling

### Common Errors

**1. Column Not Found**
```
Error: Invalid column name 'rec_invoiceno'
Solution: Verify column names match table structure
```

**2. Type Conversion**
```
Error: Conversion failed when converting nvarchar '3.000' to int
Solution: Cast to integer: (int) $value
```

**3. Missing Required Fields**
```
Error: Cannot insert NULL into column 'rec_comcode'
Solution: Ensure all required fields have values
```

### Retry Logic

- **Automatic Retry**: Job retries 3 times with backoff
- **Manual Retry**: Use "Kirim" button again after fixing issues
- **Failed Status**: Invoice marked as FAILED after max attempts
- **Retry Counter**: sync_attempts tracks number of attempts

---

## Monitoring & Logs

### Log Entries

All sync operations logged with tag `[INVOICE_SYNC]`:

```
[INVOICE_SYNC] Generated invimp_code
[INVOICE_SYNC] Starting sync
[INVOICE_SYNC] Completed successfully
[INVOICE_SYNC] Failed {error}
[INVOICE_SYNC] Status updated
```

### Key Metrics

```php
// Duration tracking
$startTime = microtime(true);
// ... sync process ...
$duration = (microtime(true) - $startTime) * 1000;

Log::info("[INVOICE_SYNC] Completed", [
    'invoice_number' => $invoice->invoice_number,
    'invimp_code' => $invimpCode,
    'duration_ms' => $duration
]);
```

---

## Data Type Casting

### Important Casts

**Detail Fields (INT):**
```php
'invimp_no' => (int) $detail->line_number,
'line_number' => (int) $detail->line_number,
'unit_quantity' => (int) $detail->quantity,
```

**Detail Fields (FLOAT):**
```php
'unit_price' => (float) $detail->unit_price,
'gross_value' => (float) $detail->line_total,
'net_value' => (float) $detail->line_total,
```

---

## Security

### Access Control
- Only authenticated users can access Invoice Management
- Approval actions record user ID and timestamp
- All sync operations logged with user context

### Data Validation
- Area code required before sync
- Invoice must be APPROVED
- Duplicate sync prevention via status check
- Transaction locks prevent race conditions

---

## Performance Optimization

### Caching
```php
// Cabang data cached for 1 hour
Cache::remember("cabang_desc_{$areaCode}", 3600, function() {
    return DB::connection('sqlsrv_tgu')
        ->table('ms_cabang')
        ->where('cab_code', $areaCode)
        ->value('cab_desc');
});
```

### Batch Processing
- Detail inserts use batch insert for performance
- Bulk actions process multiple invoices efficiently
- Queue jobs prevent UI blocking

---

## Troubleshooting

### Invoice Not Syncing

**Check 1: Approval Status**
```sql
SELECT invoice_number, approval_status, sync_status 
FROM so_invoice_h 
WHERE invoice_number = 'INV-XXX';
```

**Check 2: Error Logs**
```bash
tail -f storage/logs/laravel.log | grep "INVOICE_SYNC"
```

**Check 3: RCM Connection**
```php
DB::connection('sqlsrv_tgu')->getPdo();
```

### Missing Data in RCM

**Verify Local Data:**
```sql
SELECT * FROM so_invoice_h WHERE external_reference = 'INV-202602-00001';
SELECT * FROM so_invoice_d WHERE invoice_number = 'INV-XXX';
```

**Verify RCM Data:**
```sql
SELECT * FROM tgu_tr_invoice_h_import WHERE invimp_code = 'INV-202602-00001';
SELECT * FROM tgu_tr_invoice_d_import WHERE invimp_code = 'INV-202602-00001';
```

---

## Future Enhancements

### Planned Features
1. Auto-approve rules based on criteria
2. Email notifications for approval/rejection
3. Sync scheduling (auto-sync at specific times)
4. Advanced filtering and reporting
5. Export to Excel functionality
6. Invoice comparison tool (Local vs RCM)

---

## Related Documentation

- [SO Approval Workflow](SO_APPROVAL_WORKFLOW.md)
- [Database Tables](DATABASE_TABLES.md)
- [Architecture](ARCHITECTURE.md)

---

**Last Updated:** February 3, 2026  
**Version:** 1.0  
**Author:** Development Team
