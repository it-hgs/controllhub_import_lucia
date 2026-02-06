# Invoice RCM Sync Service - Implementation Plan

## 📋 Overview
Service untuk melakukan sinkronisasi data invoice dari tabel lokal (`so_invoice_h`, `so_invoice_d`) ke tabel RCM import (`tgu_tr_invoice_h_import`, `tgu_tr_invoice_d_import`) di SQL Server.

## 🎯 Objectives
1. Transfer invoice data yang sudah APPROVED ke sistem RCM
2. Maintain data integrity dengan transaction handling
3. Track sync status dan error handling
4. Support retry mechanism untuk failed syncs
5. Provide logging untuk audit trail

---

## 🏗️ Service Architecture

### **Service Name:** `SoInvoiceRcmSyncService`
**Location:** `app/Services/SoInvoiceRcmSyncService.php`

### **Core Methods:**

#### 1. **syncInvoice(SoInvoiceH $invoice): array**
Main method untuk sync single invoice
```php
// Input: SoInvoiceH model instance
// Output: ['success' => bool, 'message' => string, 'reference' => string|null]
// Pre-conditions:
// - Invoice harus APPROVED
// - Invoice belum SYNCED atau FAILED (retry)
```

#### 2. **syncBatch(Collection $invoices): array**
Sync multiple invoices in batch
```php
// Input: Collection of SoInvoiceH
// Output: [
//   'total' => int,
//   'success' => int,
//   'failed' => int,
//   'results' => array
// ]
```

#### 3. **retrySyncFailed(int $maxAttempts = 3): array**
Retry semua invoice dengan status FAILED
```php
// Auto-find invoices where sync_status = 'FAILED' AND sync_attempts < $maxAttempts
// Output: batch sync results
```

---

## 📊 Field Mapping Strategy

### **Header Mapping (so_invoice_h → tgu_tr_invoice_h_import)**

| Target Field | Source | Transformation | Notes |
|--------------|--------|----------------|-------|
| `rec_comcode` | `rec_areacode` | `getCabangDesc($areacode)` | Lookup ms_cabang.cab_desc |
| `rec_branchcode` | `rec_areacode` | Direct | Same as area code |
| `rec_invoiceno` | - | `generateInvimpCode()` | INV-{YYYYMM}-{seq} auto-increment, reset monthly |
| `rec_invoicedate` | `invoice_date` | `format('Y-m-d')` | Date only |
| `rec_sonumber` | `so_number` | Direct | SO number from header |
| `rec_retailercode` | `retailer_code` | Direct | Customer code |
| `rec_businessname` | `business_name` | Direct | Customer name |
| `rec_ordertype` | `payment_method` | `'0' => 'CASH', '1' => 'CREDIT'` | Map to text |
| `rec_totalamount` | `total_amount` | Direct (decimal) | Subtotal sebelum tax |
| `rec_ppn` | `tax_amount` | Direct (decimal) | Tax 11% |
| `rec_grandtotal` | `grand_total` | Direct (decimal) | Final total |
| `rec_srcode` | `sr_code` | Direct | Sales rep code |
| `rec_srname` | `sr_name` | Direct | Sales rep name |
| `rec_cat1` | `cat1` | Direct or 'N/A' | Category 1 |
| `rec_cat2` | `cat2` | Direct or 'N/A' | Category 2 |
| `rec_unitbisnis` | `preferred_unit_bisnis` | Direct | Unit bisnis |
| `rec_status` | - | 'PENDING' | Fixed value |
| `rec_syncdate` | - | `now()` | Timestamp sync |
| `rec_createdby` | - | `auth()->user()->name` | User yang trigger |

### **Detail Mapping (so_invoice_d → tgu_tr_invoice_d_import)**

| Target Field | Source | Transformation | Notes |
|--------------|--------|----------------|-------|
| `rec_invoiceno` | `header.invoice_number` | Direct | FK reference |
| `rec_lineno` | `line_number` | Direct | Line sequence |
| `rec_sku` | `sku` | Direct | Product code |
| `rec_productbusinessgroup` | `product_business_group` | Direct | Product category |
| `rec_description` | `description` | Direct | Product name |
| `rec_quantity` | `quantity` | Direct (decimal) | Order quantity |
| `rec_uom` | `uom` | Direct or 'PCS' | Unit of measure |
| `rec_unitprice` | `unit_price` | Direct (decimal) | Price per unit |
| `rec_discount` | `discount` | Direct (decimal) | Discount amount |
| `rec_linetotal` | `line_total` | Direct (decimal) | Total per line |

---

## 🔄 Sync Flow

### **Process Flow:**
```
1. Validate Invoice
   ├─ Check approval_status = 'APPROVED'
   ├─ Check sync_status NOT IN ('SYNCED')
   └─ Check required fields not null

2. Prepare Data
   ├─ Generate invimp_code (INV-YYYYMM-XXXXX)
   ├─ Map header fields
   ├─ Lookup ms_cabang for rec_comcode
   ├─ Transform payment_method
   └─ Map all detail lines

3. BegLock untuk avoid duplicate invimp_code
   ├─ Insert to tgu_tr_invoice_h_import (dengan invimp_code)
   ├─ Insert multiple to tgu_tr_invoice_d_import
   └─ Update so_invoice_h sync fields + store invimp_code

4. Handle Result
   ├─ Success: Update status to 'SYNCED', store invimp_code di external_reference
   ├─ Success: Update status to 'SYNCED'
   └─ Failure: Update status to 'FAILED', increment attempts
```

### **State Machine:**

```
NOT_SYNCED ──[syncInvoice]──> SYNCED (success)
     │                            │
     │                            └─> external_reference stored
     │
     └───[syncInvoice]──> FAILED (error)
              │                    │
              │                    ├─> sync_message with error
              │                    └─> sync_attempts incremented
              │
              └─[retrySyncFailed]──> retry until max attempts
```

---

## 🛡️ Error Handling

### **Validation Errors:**
- Invoice not approved → Skip with warning
- Concurrent invimp_code generation → Use database lock for sequence
- Missing required fields → Log error, mark as FAILED
- Duplicate invoice_number → Check if already synced

### **Database Errors:**
- Connection timeout → Retry with exponential backoff
- Constraint violation → Log and mark FAILED
- Transaction rollback → Revert local status update

### **Retry Logic:**
```php
Max Attempts: 3
Backoff Strategy: Exponential (1min, 5min, 15min)
Auto-retry trigger: Scheduled job every hour
Manual retry: Available via Filament action
```

---

## 📝 Logging Strategy

### **Log Levels:**
```php
INFO:  Sync started, completed successfully
WARNING: Validation issues, skipped invoices
ERROR: Database errors, sync failures
CRITICAL: Transaction rollback, data inconsistency
```

### **Log Format:**
```
[INVOICE_SYNC] Action: {action} | Invoice: {invoice_number} | Status: {result} | Time: {duration}ms
```

### **Audit Trail:**
```sql
-- Track dalam so_invoice_h:
- sync_status: Current state
- sync_attempts: Retry count
- synced_at: Success timestamp
- sync_message: Error details
- external_reference: RCM invoice number
```

---

## 🔧 Helper Methods

### **Private Methods:**

#### `getCabangDesc(string $areaCode): ?string`
```php
// Query ms_cabang dari SQL Server connection
// Return cab_desc where cab_code = $areaCode
// Cache result to minimize queries
```

#### `generateInvimpCode(): string`
```php
// Generate nomor invoice untuk RCM dengan format: INV-YYYYMM-XXXXX
// Query last invoice number dari tgu_tr_invoice_h_import untuk bulan berjalan
// Auto-increment sequence number
// Reset ke 00001 setiap awal bulan
// Example: INV-202512-00001, INV-202512-00002, ..., INV-202601-00001
```

#### `validateInvoice(SoInvoiceH $invoice): bool`
```php
// Check all pre-conditions
// Return true if ready to sync
```

#### `prepareHeaderData(SoInvoiceH $invoice): array`
```php
// Build array untuk insert ke tgu_tr_invoice_h_import
// Apply all transformations
```

#### `prepareDetailData(SoInvoiceD $detail, string $invoiceNumber): array`
```php
// Build array untuk insert ke tgu_tr_invoice_d_import
// Map single detail line
```

#### `updateSyncStatus(SoInvoiceH $invoice, bool $success, ?string $message = null): void`
```php
// Update invoice sync fields based on result
// Increment sync_attempts on failure
```

---

## 📦 Integration Points

### **1. Filament Table Action**
```php
// Add action to SoInvoicesTable:
Action::make('sync')
    ->label('Sync to RCM')
    ->icon('heroicon-o-arrow-path')
    ->visible(fn ($record) => $record->sync_status !== 'SYNCED')
    ->action(fn ($record) => app(SoInvoiceRcmSyncService::class)->syncInvoice($record))
```

### **2. Background Job**
```php
// Job: SyncInvoiceToRcmJob
// Dispatch after invoice approval
// Process dalam queue untuk avoid timeout
```

### **3. Scheduled Command**
```php
// Command: invoice:retry-failed
// Run hourly via scheduler
// Auto-retry failed syncs
```

---

## 🧪 Testing Plan

### **Unit Tests:**
- ✅ Field mapping accuracy
- ✅ getCabangDesc() lookup
- ✅ Validation logic
- ✅ Error handling

### **Integration Tests:**
- ✅ Full sync flow with test data
- ✅ Transaction rollback on error
- ✅ Retry mechanism
- ✅ Batch sync

### **Manual Tests:**
- ✅ Sync approved invoice
- ✅ Verify data in RCM tables
- ✅ Test retry failed invoice
- ✅ Check audit logs

---

## 📈 Performance Considerations

### **Optimization:**
1. **Batch Processing:** Use DB::table()->insert() untuk bulk inserts
2. **Caching:** Cache ms_cabang lookups (1 hour TTL)
3. **Queue:** Process sync dalam background job
4. **Chunking:** Batch sync max 100 invoices per run

### **Monitoring:**
- Track average sync time
- Monitor failed sync rate
- Alert on sync_attempts > 2
- Daily report sync statistics

---

## 🚀 Deployment Steps

1. **Create Service:** Implement SoInvoiceRcmSyncService
2. **Create Job:** SyncInvoiceToRcmJob
3. **Create Command:** RetryFailedSyncsCommand
4. **Update Resource:** Add sync action to table
5. **Add Tests:** Unit + Integration tests
6. **Documentation:** Update user manual
7. **Deploy:** Migrate, test, monitor

---

## 📚 Dependencies

- **Models:** SoInvoiceH, SoInvoiceD
- **Connections:** MySQL (local), SQL Server (RCM)
- **Tables:** 
  - Local: `so_invoice_h`, `so_invoice_d`
  - Remote: `tgu_tr_invoice_h_import`, `tgu_tr_invoice_d_import`, `ms_cabang`
- **Services:** None (standalone)
- **Jobs:** Queue system (database/redis)

---

## ⚠️ Important Notes

1. **Transaction Safety:** Always wrap in DB transaction
2. **Idempotency:** Check duplicate before insert
3. **Data Validation:** Validate before sync, not during
4. **Error Recovery:** Never leave partial sync
5. **Audit Trail:** Log everything for debugging
6. **User Feedback:** Clear messages in UI

---

## 🔗 Related Documentation

- [INVOICE_DATA_MAPPING_EXAMPLE.md](./INVOICE_DATA_MAPPING_EXAMPLE.md) - Field mapping details
- [INVOICE_FIELD_MAPPING_ANALYSIS.md](./INVOICE_FIELD_MAPPING_ANALYSIS.md) - Field analysis
- [DATABASE_TABLES.md](./DATABASE_TABLES.md) - Table structures
- [DEVELOPER_GUIDE.md](./DEVELOPER_GUIDE.md) - Development standards

---

**Status:** 📝 Planning Complete - Ready for Implementation
**Next Step:** Implement SoInvoiceRcmSyncService based on this plan
