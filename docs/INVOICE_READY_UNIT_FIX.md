# Invoice Ready Unit Field Fix Documentation

## Overview
Fixed hardcoded 'CTN' unit in InvoiceReadyGeneratorService to use actual unit from vendor sales order data, ensuring accurate unit of measure in invoice_ready_d records and downstream invoice sync.

## Issue Description

### Problem
The `InvoiceReadyGeneratorService` was hardcoding the `unit` field as 'CTN' (carton) for all invoice ready detail records, regardless of the actual unit specified in the vendor sales order.

**Location**: `app/Services/InvoiceReadyGeneratorService.php` (Line ~231)

**Original Code**:
```php
'unit' => 'CTN', // Hardcoded
```

**Impact**:
- All records in `invoice_ready_d` had 'CTN' as unit
- When synced to RCM via `InvoiceReadyRcmSyncService`, invoices showed incorrect unit
- Expected unit was 'PCS' (pieces) from vendor SO data
- Caused data inconsistency between vendor SO and final invoice

### Root Cause
When generating invoice_ready_d records from vendor_sales_order_d, the service was not pulling the `unit` field from the source data, instead using a hardcoded value.

## Solution Implemented

### Code Change
**File**: `app/Services/InvoiceReadyGeneratorService.php`

**Line ~231** - Changed from:
```php
'unit' => 'CTN',
```

To:
```php
'unit' => $detail->unit ?? 'PCS',
```

**Explanation**:
- Now reads `unit` from vendor SO detail record (`$detail->unit`)
- Falls back to 'PCS' if unit is null/empty
- Maintains data integrity from source to destination

### Data Flow

#### Before Fix
```
vendor_sales_order_d (unit: 'PCS')
    ↓
InvoiceReadyGeneratorService (hardcoded 'CTN')
    ↓
invoice_ready_d (unit: 'CTN') ❌
    ↓
InvoiceReadyRcmSyncService
    ↓
tgu_tr_invoice_d_import (unit: 'CTN') ❌
```

#### After Fix
```
vendor_sales_order_d (unit: 'PCS')
    ↓
InvoiceReadyGeneratorService (reads $detail->unit)
    ↓
invoice_ready_d (unit: 'PCS') ✅
    ↓
InvoiceReadyRcmSyncService
    ↓
tgu_tr_invoice_d_import (unit: 'PCS') ✅
```

## Affected Components

### 1. InvoiceReadyGeneratorService
**Purpose**: Creates invoice_ready_d records from vendor_sales_order_d

**Method**: `generateInvoiceReadyDetails()`

**Fixed Field**: `unit` column

**Related Fields** (already correct):
- `distributor_stock_keeping_unit` → SKU from vendor SO
- `unit_quantity` → Quantity from vendor SO
- `unit_price` → Price from vendor SO
- `net_value` → Net value from vendor SO

### 2. InvoiceReadyRcmSyncService
**Purpose**: Syncs invoice_ready_d to RCM database (tgu_tr_invoice_d_import)

**Data Source**: Reads `unit` from invoice_ready_d

**Behavior**: 
- Now correctly receives 'PCS' instead of 'CTN'
- No code changes needed in this service
- Automatically benefits from upstream fix

### 3. Compare CSV Import (Reference)
**Purpose**: Imports vendor invoice data via CSV

**Unit Field**: Uses `$compareDetail->unit_of_measure` (correct)

**Note**: This flow was already correct and used as reference for the fix

## Database Impact

### Table: invoice_ready_d
**Column**: `unit` (varchar)

**Before Fix**: All records had 'CTN'

**After Fix**: Records have actual unit from vendor SO:
- 'PCS' (pieces) - most common
- 'CTN' (carton) - if vendor SO specifies CTN
- 'BOX' - if vendor SO specifies BOX
- etc.

### Existing Data
**Status**: Records created before fix still have 'CTN'

**Options**:
1. **Leave as-is**: Historical data remains unchanged
2. **Manual Update**: SQL update query to correct existing records
3. **Regenerate**: Delete and regenerate invoice_ready records

**Recommended**: Option 1 (leave as-is) unless data accuracy is critical

**Update Query** (if needed):
```sql
UPDATE invoice_ready_d
SET unit = 'PCS'
WHERE unit = 'CTN'
  AND inv_ready_number IN (
    SELECT inv_ready_number 
    FROM invoice_ready_h 
    WHERE so_date >= '2026-02-12'
  );
```

## Testing Verification

### Test Cases
1. ✅ Generate new invoice_ready from vendor SO with unit='PCS'
   - Expected: invoice_ready_d.unit = 'PCS'
   
2. ✅ Sync invoice_ready to RCM via InvoiceReadyRcmSyncService
   - Expected: tgu_tr_invoice_d_import.unit = 'PCS'
   
3. ✅ Null unit handling
   - Vendor SO with unit=null → Falls back to 'PCS'
   
4. ✅ Different units (CTN, BOX, etc.)
   - Vendor SO with unit='CTN' → invoice_ready_d.unit = 'CTN'

### Related Services Using Unit Field

1. **InvoiceRcmSyncService** (Staging Flow)
   - Uses `$compareDetail->unit_of_measure` ✅ (correct)
   
2. **InvoiceReadyRcmSyncService** (Ready/Vendor SO Flow)
   - Uses `$detail->unit` from invoice_ready_d ✅ (now correct)
   
3. **VendorSalesOrderResource**
   - Displays unit from vendor_sales_order_d ✅ (correct)

## Common Issues and Solutions

### Issue 1: Existing Records Still Show CTN
**Problem**: Old invoice_ready_d records still have 'CTN'

**Solution**: 
- New records will be correct automatically
- Old records can be updated via SQL if needed
- Consider regenerating critical invoices

### Issue 2: Unit Mismatch After Sync
**Problem**: RCM invoices show different unit than vendor SO

**Root Cause**: Using old invoice_ready records created before fix

**Solution**: 
- Regenerate invoice_ready from vendor SO
- Or manually update invoice_ready_d.unit
- Then re-sync to RCM

### Issue 3: Null Units in Vendor SO
**Problem**: Some vendor SOs don't have unit specified

**Behavior**: Falls back to 'PCS' (default)

**Solution**: 
- Verify vendor SO imports include unit field
- Update vendor_sales_order_d.unit if needed
- Default 'PCS' is safe assumption for most products

## Related Code Locations

### InvoiceReadyGeneratorService.php
```php
// Line ~210-250 - Generate invoice detail records
foreach ($vendorSoDetails as $detail) {
    InvoiceReadyD::create([
        'inv_ready_number' => $invoiceReadyNumber,
        'distributor_stock_keeping_unit' => $detail->sku,
        'unit_quantity' => $detail->qty,
        'unit' => $detail->unit ?? 'PCS', // FIXED - was 'CTN'
        'unit_price' => $detail->harga,
        'net_value' => $detail->net_value,
        // ... other fields
    ]);
}
```

### InvoiceReadyRcmSyncService.php
```php
// Line ~150-180 - Sync to RCM
foreach ($invoiceReadyDetails as $detail) {
    DB::connection('sqlsrv_tgu')
        ->table('tgu_tr_invoice_d_import')
        ->insert([
            'invoice_number' => $rcmInvoiceNumber,
            'distributor_stock_keeping_unit' => $detail->distributor_stock_keeping_unit,
            'unit_quantity' => $detail->unit_quantity,
            'unit' => $detail->unit, // Now receives correct unit
            'unit_price' => $detail->unit_price,
            // ... other fields
        ]);
}
```

## Best Practices

### 1. Always Use Source Data
When copying data between tables, always use source field value:
```php
// ✅ Good - uses source data
'unit' => $detail->unit ?? 'PCS'

// ❌ Bad - hardcoded value
'unit' => 'CTN'
```

### 2. Provide Fallback Defaults
Use null coalescing for safety:
```php
'unit' => $detail->unit ?? 'PCS' // Default to PCS if null
```

### 3. Verify Data Flow
When debugging data inconsistencies:
1. Check source table (vendor_sales_order_d)
2. Check intermediate table (invoice_ready_d)
3. Check destination table (tgu_tr_invoice_d_import)
4. Verify each service/transformation layer

### 4. Document Unit Standards
Establish standard unit codes:
- **PCS** - Pieces (individual items)
- **CTN** - Carton (box/package)
- **BOX** - Box
- **DOZ** - Dozen
- **PAK** - Pack

## Related Documentation
- [Invoice Ready Generator Service](INVOICE_READY_GENERATOR.md) (if exists)
- [Invoice RCM Sync Service](INVOICE_SYNC_SERVICE_PLAN.md)
- [Vendor SO Validation](VENDOR_SO_VALIDATION_SYSTEM.md)

## Change Log

### 2026-02-12
- **Unit Hardcode Fix**: Changed from 'CTN' to `$detail->unit ?? 'PCS'` in InvoiceReadyGeneratorService
- **File Modified**: `app/Services/InvoiceReadyGeneratorService.php` (Line ~231)
- **Impact**: New invoice_ready_d records now use correct unit from vendor SO
- **Backward Compatibility**: Existing records unchanged, fallback to 'PCS' for null values
- **Documentation Created**

---
**Last Updated**: February 12, 2026
**Version**: 1.0
**Issue Status**: Fixed
**Deployment Date**: February 12, 2026
