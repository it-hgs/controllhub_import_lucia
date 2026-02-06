# Vendor Sales Order CSV Import Documentation

## Overview
Vendor Sales Order CSV adalah data **awal/initial** dari vendor yang berisi informasi sales order. Data ini akan diproses menjadi **Invoice Staging (Gantungan)** yang menunggu data final dari vendor dalam bentuk **Compare CSV** (1-2 hari kemudian).

---

## Business Flow

```
┌─────────────────┐
│  Vendor CSV     │ ← Data Initial/Preliminary dari vendor
│  (H + D)        │
└────────┬────────┘
         │ Import
         ↓
┌─────────────────┐
│ Vendor SO H/D   │ ← Stored in database
└────────┬────────┘
         │ Generate Invoice
         ↓
┌─────────────────┐
│ Invoice Staging │ ← Status: GANTUNGAN (waiting)
│  (Gantungan)    │
└────────┬────────┘
         │
         │ ⏰ Tunggu 1-2 hari
         │
         ↓
┌─────────────────┐
│  Compare CSV    │ ← Data Final/Actual dari vendor (downloaded)
│  (H + D)        │
└────────┬────────┘
         │ Import
         ↓
┌─────────────────┐
│ Invoice Compare │
│     H/D         │
└────────┬────────┘
         │
         │ Run Matching
         ↓
┌─────────────────┐
│  Reconciliation │ ← Bandingkan Staging vs Compare
│   - Matched     │   - Quantity berubah?
│   - Discrepancy │   - Harga berubah?
│   - Not Found   │   - Item hilang/tambah?
└─────────────────┘
         │
         ↓
┌─────────────────┐
│   Decision      │
│ Approve/Adjust  │ ← Update Invoice Staging
│   /Reject       │   Send to RCM if OK
└─────────────────┘
```

---

## Vendor Header (H) CSV Structure

### File Format
- **Format**: CSV (Semicolon Separated Values)
- **Encoding**: UTF-8
- **Delimiter**: **Semicolon (;)** ← Different from Compare (comma)
- **Date Format**: DD/MM/YYYY HH.MM

### CSV Columns (19 fields)

| Column Name | Type | Required | Mapped To (Vendor SO H) | Description | Example |
|------------|------|----------|------------------------|-------------|---------|
| `site_code` | String(50) | Yes | `site_code` | Kode site/lokasi | SUNTER |
| `sales_order_number` | String(100) | Yes | `sales_order_number` | Nomor SO (Primary Key) | SO/STR/20/241114-HH |
| `type` | String(10) | No | `type` | Tipe order (1=Regular) | 1 |
| `auxiliary_number` | String(100) | No | `auxiliary_number` | Nomor auxiliary | 476STR-06ORD-13033 |
| `company_code` | String(50) | Yes | `company_code` | Kode perusahaan | TGU-STR |
| `customer_purchase_order_number` | String(100) | No | `customer_purchase_order_number` | Nomor PO customer | - |
| `van_eod_number` | String(100) | No | `van_eod_number` | Nomor EOD van | - |
| `cashbill_number` | String(100) | No | `cashbill_number` | Nomor cashbill | - |
| `retailer_code` | String(50) | Yes | `retailer_code` | Kode retailer | STR-06000156 |
| `sales_representative_code` | String(50) | No | `sales_representative_code` | Kode sales rep | STR-06 |
| `date` | Date | Yes | `date` | Tanggal SO | 05/01/2026 |
| `terms` | String(50) | No | `terms` | Terms pembayaran (hari) | 12 |
| `remarks` | Text | No | `remarks` | Catatan | - |
| `billing_retailer_code` | String(50) | No | `billing_retailer_code` | Kode billing retailer | STR-06000156 |
| `invoice_discount` | Decimal | No | `invoice_discount` | Diskon invoice level | 0 |
| `line_count` | Integer | No | `line_count` | Jumlah item | 10 |
| `net_value` | Decimal | Yes | `net_value` | Total nilai bersih | 348670 |
| `status` | String(20) | No | `status` | Status SO (Closed/Open) | Closed |
| `last_updated_at` | DateTime | No | `last_updated_at` | Timestamp update | 07/01/2026 20.35 |

### Sample Data (Header)
```csv
site_code;sales_order_number;type;auxiliary_number;company_code;customer_purchase_order_number;van_eod_number;cashbill_number;retailer_code;sales_representative_code;date;terms;remarks;billing_retailer_code;invoice_discount;line_count;net_value;status;last_updated_at
SUNTER;SO/STR/20/241114-HH;1;476STR-06ORD-13033;TGU-STR;;;;STR-06000156;STR-06;05/01/2026;12;;STR-06000156;0;10;348670;Closed;07/01/2026 20.35
```

---

## Vendor Detail (D) CSV Structure

### File Format
- **Format**: CSV (Semicolon Separated Values)
- **Encoding**: UTF-8
- **Delimiter**: **Semicolon (;)**
- **Special Notes**: 
  - Some headers have trailing spaces (` unit_price `, ` gross_value `)
  - Empty values represented as ` - ` (space-dash-space)
  - Quantity 0 means item was removed/cancelled

### CSV Columns (13 fields)

| Column Name | Type | Required | Mapped To (Vendor SO D) | Description | Example |
|------------|------|----------|------------------------|-------------|---------|
| `site_code` | String(50) | Yes | `site_code` | Kode site/lokasi | SUNTER |
| `sales_order_number` | String(100) | Yes | `sales_order_number` | Nomor SO (Foreign Key) | SO/STR/20/241114-HH |
| `type` | String(10) | No | `type` | Tipe line (SD=Sales Detail) | SD |
| `line_number` | Integer | Yes | `line_number` | Nomor urut item | 1 |
| `stock_keeping_unit` | String(50) | Yes | `stock_keeping_unit` | Kode SKU | 100234 |
| `unit_quantity` | Integer | Yes | `unit_quantity` | Jumlah dalam unit | 10 |
| `unit` | String(20) | Yes | `unit` | Satuan (PC/CTN/BOX) | PC |
| `eaches_quantity` | Integer | No | `eaches_quantity` | Jumlah dalam eaches | 10 |
| ` unit_price ` | Decimal | Yes | `unit_price` | Harga per unit (ada spasi!) | 6.790 |
| ` gross_value ` | Decimal | Yes | `gross_value` | Nilai kotor (ada spasi!) | 67.900 |
| `discount_percentage` | String(20) | No | `discount_percentage` | Format diskon | - |
| ` line_net_value ` | Decimal | Yes | `line_net_value` | Nilai bersih (ada spasi!) | 75.369 |
| `last_updated_at` | DateTime | No | `last_updated_at` | Timestamp update | 07/01/2026 20.35 |

### Important Notes on Data Quality

#### 1. Cancelled/Removed Items
Items with `unit_quantity = 0` and values as ` - `:
```csv
SUNTER;SO/STR/20/241114-HH;SD;4;150349;0;PC;0;11.991; -   ;; -   ;06/01/2026 01.19
```
- This means item was ordered initially but cancelled later
- Gross value and line net value are ` - ` (not 0)
- Should be handled specially in comparison

#### 2. Header Spaces
Some column headers have **trailing spaces**:
- ` unit_price ` (space before and after)
- ` gross_value `
- ` line_net_value `

⚠️ **Important**: Importer must trim() headers before mapping!

#### 3. Empty Value Representation
- Empty numeric: ` - ` (space-dash-space)
- Empty string: `` (empty)
- Need to parse as `0` or `NULL` depending on context

### Sample Data (Detail)
```csv
site_code;sales_order_number;type;line_number;stock_keeping_unit;unit_quantity;unit;eaches_quantity; unit_price ; gross_value ;discount_percentage; line_net_value ;last_updated_at
SUNTER;SO/STR/20/241114-HH;SD;1;100234;10;PC;10;6.790;67.900;;75.369;07/01/2026 20.35
SUNTER;SO/STR/20/241114-HH;SD;4;150349;0;PC;0;11.991; -   ;; -   ;06/01/2026 01.19
SUNTER;SO/STR/20/241114-HH;SD;10;150343;6;PC;6;11.991;71.946;;79.860;07/01/2026 20.35
```

---

## Vendor vs Compare CSV Differences

| Aspect | Vendor CSV | Compare CSV |
|--------|-----------|-------------|
| **Timing** | Initial/Preliminary | Final/Actual (1-2 days later) |
| **Delimiter** | Semicolon (;) | Comma (,) |
| **Primary Key** | `sales_order_number` | `invoice_number` |
| **Matching Key** | `sales_order_number` | `sales_order_number` |
| **Retailer Info** | `retailer_code` only | `retailer_code` + `retailer_name` |
| **Empty Values** | ` - ` (space-dash-space) | Empty string |
| **Header Spaces** | Yes (some columns) | No |
| **Cancelled Items** | Qty=0, value= ` - ` | Usually not included |
| **Invoice Number** | ❌ Not exist yet | ✅ Generated by vendor |
| **Status** | Closed/Open | Not included |
| **Purpose** | Create staging/gantungan | Validate & reconcile |

---

## Database Flow

### 1. Vendor CSV → Vendor SO Tables
```
vendor_sales_order_h (19 fields)
├── sales_order_number (PK)
├── retailer_code
├── net_value
└── status

vendor_sales_order_d (13 fields)
├── vendor_sales_order_h_id (FK)
├── stock_keeping_unit
├── unit_quantity
└── line_net_value
```

### 2. Vendor SO → Invoice Staging (Gantungan)
When user clicks "Generate Invoice":
```
invoice_staging_h
├── vendor_so_code (from sales_order_number)
├── sales_order_number (from sales_order_number)
├── retailer_code (from retailer_code)
├── net_value (from net_value)
├── status = 'draft' or 'ready'
└── Waiting for Compare CSV...

invoice_staging_d
├── invoice_staging_h_id (FK)
├── distributor_stock_keeping_unit (from stock_keeping_unit)
├── unit_quantity (from unit_quantity)
└── net_value (from line_net_value)
```

### 3. Compare CSV → Invoice Compare Tables
After 1-2 days, download Compare CSV:
```
invoice_compare_h
├── invoice_number (PK, NEW!)
├── sales_order_number (Matching Key)
├── retailer_code
├── net_value
└── is_matched = false (initially)

invoice_compare_d
├── invoice_compare_h_id (FK)
├── distributor_stock_keeping_unit
├── quantity (from unit_quantity)
└── net_value
```

### 4. Reconciliation (Matching)
Match by `sales_order_number`:
```sql
SELECT * FROM invoice_staging_h 
WHERE sales_order_number = 'SO/STR/20/241114-HH'

-- vs

SELECT * FROM invoice_compare_h
WHERE sales_order_number = 'SO/STR/20/241114-HH'
```

Compare fields:
- **Header**: retailer_code, net_value, subtotal, tax, terms, sales_representative_code
- **Detail**: SKU, quantity, net_value

Set flags:
- `is_matched = true` if found
- `has_discrepancy = true` if differences detected
- `discrepancy_notes` = "Qty: Staging=10, Compare=8 | Net Value: Staging=Rp 75.369, Compare=Rp 72.000"

---

## Common Discrepancy Scenarios

### Scenario 1: Quantity Changed
**Vendor CSV (Initial)**:
```
SKU 100234: Qty=10, Net=75.369
```

**Compare CSV (Final)**:
```
SKU 100234: Qty=8, Net=60.295
```

**Result**: ⚠️ Discrepancy
- Customer ordered 10, but only 8 delivered
- Need to adjust Invoice Staging before sending to RCM

---

### Scenario 2: Item Cancelled
**Vendor CSV (Initial)**:
```
SKU 150349: Qty=10, Net=119.910
```

**Compare CSV (Final)**:
```
SKU 150349: NOT FOUND (removed from CSV)
```

**Result**: ⚠️ Discrepancy
- Item was cancelled by vendor
- Should remove from Invoice Staging

---

### Scenario 3: Price Changed
**Vendor CSV (Initial)**:
```
SKU 150374: Qty=10, Unit Price=5.856, Net=65.000
```

**Compare CSV (Final)**:
```
SKU 150374: Qty=10, Unit Price=5.855, Net=64.900
```

**Result**: ⚠️ Discrepancy (if > tolerance)
- Small price difference (maybe discount adjusted)
- Tolerance ±1 Rupiah

---

### Scenario 4: Perfect Match
**Vendor CSV (Initial)**:
```
SKU 190067: Qty=10, Net=75.911
```

**Compare CSV (Final)**:
```
SKU 190067: Qty=10, Net=75.911
```

**Result**: ✅ Matched
- No changes, ready to send to RCM

---

## Import Process

### Current Implementation
**Location**: `app/Filament/Imports/VendorSalesOrderHImporter.php` and `VendorSalesOrderDImporter.php`

**Features**:
- Filament Import action with UI
- Supports semicolon (;) delimiter
- CSV header normalization (trim, lowercase)
- Data validation
- Batch processing with queue
- Auto-detect and map columns

**Usage**:
1. Go to **Vendor SO Head** menu
2. Click **Import** button (Excel icon)
3. Upload `Vendor H.csv`
4. Click **Import** button (Excel icon) for Detail
5. Upload `Vendor D.csv`
6. Wait for processing
7. View imported data in table

---

## Data Validation Rules

### Header Validation
- `sales_order_number`: Required, unique
- `site_code`: Required
- `company_code`: Required
- `retailer_code`: Required
- `net_value`: Required, numeric
- `date`: Required, valid date format

### Detail Validation
- `sales_order_number`: Required, must exist in header
- `line_number`: Required, unique per SO
- `stock_keeping_unit`: Required
- `unit_quantity`: Required, integer
- `unit_price`: Required, numeric
- `line_net_value`: Required, numeric

### Special Cases
- Empty values (` - `): Convert to `0` or `NULL`
- Quantity = 0: Allow (cancelled item)
- Header spaces: Trim before mapping
- Semicolon delimiter: Configure CSV parser

---

## Technical Implementation

### Importer Configuration
```php
// VendorSalesOrderHImporter.php
public static function getCsvDelimiters(): array
{
    return [',', ';', "\t"]; // Support semicolon
}

public static function getColumns(): array
{
    return [
        ImportColumn::make('sales_order_number')
            ->requiredMapping()
            ->guess(['sales_order_number', 'so_number'])
            ->rules(['required', 'string', 'max:100']),
        // ... other columns
    ];
}
```

### Value Parsing
```php
// Handle empty values " - "
protected static function parseNumericValue(?string $value): float
{
    if (!$value || trim($value) === '-') {
        return 0;
    }
    return (float) str_replace(',', '', $value);
}
```

---

## Best Practices

### Before Import
1. **Check Delimiter**: Ensure file uses semicolon (;)
2. **Validate Headers**: Check for trailing spaces
3. **Clean Data**: Remove any BOM or special characters
4. **Backup**: Keep original CSV for reference

### After Import
1. **Verify Count**: Check if all rows imported
2. **Check Status**: Review any failed rows
3. **Generate Invoice**: Create Invoice Staging
4. **Wait for Compare**: 1-2 days for final data

### Reconciliation Best Practices
1. **Import Compare**: After 1-2 days
2. **Run Matching**: Immediately after Compare import
3. **Review Discrepancies**: Check all yellow badges
4. **Adjust Staging**: Update quantity/price if needed
5. **Approve & Send**: Send to RCM only if matched

---

## Troubleshooting

### Issue: Import Failed with "Invalid Delimiter"
**Solution**: Ensure CSV uses semicolon (;) not comma (,)

### Issue: Numbers Not Parsed Correctly
**Solution**: Check for spaces in values (` 6.790 ` → trim)

### Issue: Empty Values Not Handled
**Solution**: Check if ` - ` is being parsed as NULL/0

### Issue: Line Count Mismatch
**Solution**: 
- Check if cancelled items (qty=0) should be counted
- Verify line_number sequence

### Issue: Discrepancy Not Detected
**Solution**:
- Ensure sales_order_number matches exactly
- Check tolerance settings (±1 for numeric)
- Verify field names in reconciliation service

---

## API Reference

### Models
- `VendorSalesOrderH`: Vendor SO Header model
- `VendorSalesOrderD`: Vendor SO Detail model
- `InvoiceStagingH`: Staging/Gantungan Header
- `InvoiceStagingD`: Staging/Gantungan Detail
- `InvoiceCompareH`: Compare Header (final data)
- `InvoiceCompareD`: Compare Detail (final data)

### Services
- `VendorSalesOrderHImporter`: Import Vendor H CSV
- `VendorSalesOrderDImporter`: Import Vendor D CSV
- `InvoiceCompareImporterService`: Import Compare H/D CSV
- `InvoiceReconciliationService`: Matching & comparison logic

### Resources (Filament)
- `VendorSalesOrderHResource`: Vendor SO Head management
- `InvoiceStagingHResource`: Staging/Gantungan management
- `InvoiceCompareHResource`: Compare data management

---

## Workflow Summary

```
Day 0: Vendor Order Created
├── Vendor CSV exported
├── Import to Vendor SO H/D
└── Generate Invoice Staging (GANTUNGAN)
    └── Status: Waiting for final data

Day 1-2: Vendor Processing
├── Adjustments made (qty, price)
├── Items cancelled/added
└── Final invoice generated

Day 2: Compare CSV Available
├── Download Compare CSV
├── Import to Invoice Compare H/D
└── Run Matching
    ├── Matched ✅ → Ready to send RCM
    ├── Discrepancy ⚠️ → Review & adjust
    └── Not Found ❌ → Investigate

Day 3: Send to RCM
├── Review all matched invoices
├── Adjust staging if needed
├── Send to RCM system
└── Mark as 'sent'
```

---

## Version History
- **v1.0** (2026-02-06): Initial vendor CSV documentation
  - Business flow explained
  - CSV structure documented
  - Vendor vs Compare comparison
  - Reconciliation scenarios
  - Implementation guidelines
