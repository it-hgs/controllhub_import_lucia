# SKU History Module Documentation

## Overview
SKU History module provides comprehensive tracking and reporting of SKU movements from BKB (Bukti Keluar Barang) through the complete hierarchy: Picking List → Dispatch → Invoice → SKU details, including pricing and margin analysis.

## Module Location
- **Resource**: `app/Filament/Resources/SkuHistories/SkuHistoryResource.php`
- **Model**: `app/Models/Sqlserver/SkuHistory.php`
- **Table**: `app/Filament/Resources/SkuHistories/Tables/SkuHistoriesTable.php`
- **Infolist**: `app/Filament/Resources/SkuHistories/Schemas/SkuHistoryInfolist.php`
- **Exporter**: `app/Filament/Exports/SkuHistoryExporter.php`
- **Pages**: `app/Filament/Resources/SkuHistories/Pages/`

## Database Structure

### Primary Table
- **Table**: `TGU_tr_inv_out_h` (SQL Server connection: `sqlsrv_tgu`)
- **Primary Key**: `inv_out_code` (string)

### Related Tables
1. **tgu_pickinglist_rack_h** (Picking List)
   - Join: `BKB_code` = `pl_rack_code`
   
2. **TGU_dispatch_h** (Dispatch)
   - Join: `pl_dispaching_h` = `Dpcth_code_h`
   
3. **tgu_tr_invoice_h_import** (Invoice Header)
   - Join: `Dpcth_SO` = `invoice_number`
   
4. **tgu_tr_invoice_d_import** (Invoice Detail)
   - Join: `invoice_number` = `invoice_number`
   
5. **tgu_ms_product_Business** (Product Master)
   - Join: `distributor_stock_keeping_unit` = `SKU_Business`

## Data Hierarchy

```
TGU_tr_inv_out_h (BKB)
  ├── tgu_pickinglist_rack_h (Picking List)
  │     └── TGU_dispatch_h (Dispatch)
  │           └── tgu_tr_invoice_h_import (Invoice Header)
  │                 └── tgu_tr_invoice_d_import (Invoice Detail)
  │                       └── tgu_ms_product_Business (Product/SKU Master)
```

## Features

### 1. Table View (List)
Displays basic SKU history records with following columns:
- **Inv Out Date**: Transaction date (formatted: d-m-Y)
- **Inv Out Code**: Unique invoice out identifier
- **BKB Code**: Bukti Keluar Barang code
- **Dispatch Code**: Dispatch document code
- **SO Number**: Sales Order number

**Query Structure**:
```php
->leftJoin('tgu_pickinglist_rack_h as pl', 'TGU_tr_inv_out_h.BKB_code', '=', 'pl.pl_rack_code')
->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
->select('TGU_tr_inv_out_h.*', 'pl.pl_dispaching_h', 'dsp.Dpcth_code_h', 'dsp.Dpcth_SO')
->where('TGU_tr_inv_out_h.inv_out_date', '>=', '2025-01-01')
->distinct()
```

**Filters**:
- Date range filter (`date_from` and `date_until`)
- Default: Shows records from 2025-01-01 onwards

### 2. Detail View (Infolist)
Displays complete hierarchy with all related data in a visual table format:

**Sections**:
1. **Basic Info**: Inv Out Code, BKB Code, Date
2. **Summary Totals**: Aggregate data showing:
   - Total Net Value (selling value)
   - Total Harga Beli (cost)
   - Overall Margin percentage
   - Total SKU count
3. **Hierarchy Table**: Complete breakdown with 12 columns:
   - **Inv Out Code**: BKB identifier
   - **Dispatch**: Dispatch document code
   - **Invoice**: Invoice number
   - **SO Number**: Sales Order number (new in v1.1)
   - **Business & SKU**: Business unit and SKU code
   - **Description**: Product description
   - **Qty**: Quantity in pieces
   - **Harga Jual**: Unit selling price
   - **Harga Beli**: Unit purchase price
   - **Total Jual**: Total selling value
   - **Total Beli**: Total purchase cost
   - **Margin %**: Profit margin percentage (color-coded)
4. **Invoice Subtotals**: After each invoice group, shows:
   - SUBTOTAL row with invoice-level aggregates
   - SKU count per invoice
   - Total values and margin per invoice
5. **Action Buttons**:
   - **Export CSV**: Download as CSV with invoice subtotals
   - **Print**: Open dedicated print page in new tab

**Pricing Analysis**:
- **Unit Price (Invoice)**: `invd.unit_price` - Selling price per unit
- **Harga Beli/Pcs (Master)**: `prod.SKU_Hargabeli_pcs` - Purchase price per unit
- **Net Value**: `invd.net_value` - Total selling value
- **Total Harga Beli**: `SKU_Hargabeli_pcs × unit_quantity` - Total purchase cost
- **Margin %**: `100 - ((Total Harga Beli / Net Value) × 100)` - Profit margin percentage

**Color-Coded Margins**:
- **Red** (< 0%): Loss
- **Orange** (0-10%): Low margin
- **Yellow** (10-20%): Medium margin
- **Green** (≥ 20%): Good margin

**Business Filter**: 
- Joins to `tgu_ms_product_Business` now include `WHERE prod.Business = inv.client` to prevent duplicate SKU rows
- This ensures each SKU appears once per business unit

### 3. CSV Export Feature

**Implementation**: Filament v3 Export Action with custom Exporter

#### 3.1 Bulk Export (Table Action)
Exports all selected records with invoice grouping and subtotals.

**Export Columns**:
1. Date (`rec_dateupdate`)
2. Inv Out Code
3. BKB Code
4. Dispatch Code (`Dpcth_code_h`)
5. Invoice Number
6. SO Number (Sales Order) - **new in v1.1**
7. SKU (`distributor_stock_keeping_unit`)
8. Description (`SKU_description`)
9. Qty (`unit_quantity`)
10. Unit
11. Unit Price (Invoice) - formatted with 2 decimals
12. Harga Beli/Pcs (Master) - formatted with 2 decimals
13. Net Value (Total Jual) - formatted with 2 decimals
14. Total Harga Beli - formatted with 2 decimals
15. Margin % - formatted with 2 decimals and % symbol

**Invoice Subtotals**: 
- Groups data by invoice number
- After each invoice group, inserts a SUBTOTAL row showing:
  - Label: "SUBTOTAL - {invoice_number}"
  - Total Net Value (sum of all SKUs in that invoice)
  - Total Harga Beli (sum)
  - Margin % (calculated from totals)
  - SKU count
- Last invoice subtotal handled properly at end of export

#### 3.2 Single Record Export (Detail View)
Exports one BKB record with all its hierarchy, including invoice subtotals.

**Features**:
- Same columns as bulk export
- Includes SO Number in headers and data rows
- Adds SUBTOTAL rows after each invoice group
- Subtotal rows show invoice-level aggregates

**Export Query Structure**:
```php
->from('TGU_tr_inv_out_h as bkb')
->leftJoin('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
->leftJoin('tgu_tr_invoice_h_import as inv', 'dsp.Dpcth_SO', '=', 'inv.invoice_number')
->leftJoin('tgu_tr_invoice_d_import as invd', 'inv.invoice_number', '=', 'invd.invoice_number')
->leftJoin('tgu_ms_product_Business as prod', function($join) {
    $join->on('invd.distributor_stock_keeping_unit', '=', 'prod.SKU_Business')
         ->whereColumn('inv.client', '=', 'prod.Business'); // Business filter
})
->select([
    'bkb.inv_out_code',
    'bkb.BKB_code',
    'bkb.rec_dateupdate',
    'dsp.Dpcth_code_h',
    'inv.invoice_number',
    'inv.sales_order_number', // SO Number - new
    DB::raw('invd.distributor_stock_keeping_unit as distributor_stock_keeping_unit'),
    DB::raw('prod.SKU_description as SKU_description'),
    DB::raw('invd.unit_quantity as unit_quantity'),
    'invd.unit',
    DB::raw('invd.unit_price as unit_price_invoice'),
    'invd.net_value',
    DB::raw('prod.SKU_Hargabeli_pcs as harga_beli_pcs'),
    DB::raw('(prod.SKU_Hargabeli_pcs * invd.unit_quantity) as total_harga_beli'),
    DB::raw('CASE 
        WHEN invd.net_value > 0 AND prod.SKU_Hargabeli_pcs > 0 
        THEN 100 - ((prod.SKU_Hargabeli_pcs * invd.unit_quantity) / invd.net_value * 100)
        ELSE NULL 
    END as margin')
])
->where('bkb.inv_out_date', '>=', '2025-01-01')
->distinct()
```

**Key Features**:
- Background job processing via queue
- Progress tracking (not implemented yet)
- File naming: `sku_history_detail_YmdHis.csv`
- Success/failure notification
- Duplicate prevention via `->distinct()`
- Order by: `inv_out_date DESC, inv_out_code ASC`
- **Business unit filtering** to prevent SKU duplicates

**Technical Notes**:
1. **Query Order Reset**: Export query resets any previous ORDER BY clauses to prevent SQL errors
   ```php
   $query->getQuery()->orders = null;
   ```

2. **Column Aliasing**: All joined columns must use explicit aliases matching ExportColumn names:
   - `distributor_stock_keeping_unit` (not `sku`)
   - `SKU_description` (not `description`)
   - `unit_quantity` (not `qty`)
   - `sales_order_number` for SO Number

3. **Data Type Handling**: No CAST required for SQL Server - direct field access works

4. **Business Filter**: CRITICAL - ProductBusiness join MUST include Business filter:
   ```php
   ->whereColumn('inv.client', '=', 'prod.Business')
   ```
   Without this, each SKU will appear multiple times (once per business unit in master data).

### 4. Print Feature

**Implementation**: Standalone blade page with dedicated route

**Route**: `/admin/sku-histories/{inv_out_code}/print`

**File**: `resources/views/filament/resources/sku-histories/print.blade.php`

**Features**:
- **A4 Landscape** page setup with 8mm margins
- **Auto-print** on page load (`window.print()`)
- **No Filament dependencies** - pure HTML/CSS
- **Compact font sizing** (8.5-9px) for data density
- **Complete data display**: All hierarchy rows expanded (no collapsing)
- **Header section**: Inv Out Code, BKB Code, dates
- **Summary box**: Total Net Value, Total Harga Beli, Margin %, SKU Count
- **Full data table** (12 columns):
  - Inv Out Code, Dispatch, Invoice, SO Number
  - Business & SKU, Description, Qty
  - Harga Jual, Harga Beli, Total Jual, Total Beli, Margin %
- **Invoice subtotals**: SUBTOTAL rows after each invoice group
- **Color-coded margins**: Same as infolist (red/orange/yellow/green)
- **Print controls**: 
  - "Cetak" button (hidden on print)
  - "Kembali" button (hidden on print)

**Access**: 
- Button in detail view infolist (ViewSkuHistory page)
- Opens in new browser tab
- Uses `->openUrlInNewTab()` Filament action method

**Data Source**: Calls `SkuHistoryInfolist::getHierarchyData($record)` to get same data as infolist

**Print Styling**:
```css
@page {
    size: A4 landscape;
    margin: 8mm;
}
@media print {
    .no-print { display: none; }
}
```

## Common Issues and Solutions

### 1. Empty Export Columns
**Problem**: Invoice, SKU, or pricing columns showing empty in CSV export

**Solution**: 
- Ensure all column aliases in query SELECT match ExportColumn names exactly
- Use `DB::raw()` for complex aliases
- Verify all joins are using correct table aliases

### 2. Duplicate ORDER BY Error
**Problem**: SQL Server error "A column has been specified more than once in the order by list"

**Solution**: 
- Reset query orders before adding new sorting: `$query->getQuery()->orders = null;`
- Ensure table query and export query use different sorting mechanisms
- Use `->defaultSort()` for table, direct `->orderBy()` for export

### 3. Duplicate Rows in Export
**Problem**: Same record appearing multiple times

**Solution**: Add `->distinct()` to both table and export queries

### 4. Table Showing No Data
**Problem**: After implementing export, table becomes empty

**Solution**: 
- Ensure table query includes necessary joins for displayed columns
- Don't remove WHERE clauses from table query
- Keep `defaultSort()` for proper table ordering

### 5. Duplicate SKU Rows (CRITICAL)
**Problem**: Each SKU appears multiple times with same data in detail view or export

**Root Cause**: `tgu_ms_product_Business` table contains same SKU multiple times for different business units (e.g., SKU "ABC123" exists for Business "TGU01", "TGU02", etc.). Without filtering, left join returns all matching rows.

**Solution**: ALWAYS filter ProductBusiness join by Business column:
```php
->leftJoin('tgu_ms_product_Business as prod', function($join) {
    $join->on('invd.distributor_stock_keeping_unit', '=', 'prod.SKU_Business')
         ->whereColumn('inv.client', '=', 'prod.Business');
})
```

**Files Affected**:
- `SkuHistoryInfolist.php` (detail view query)
- `SkuHistoriesTable.php` (bulk export query)
- `ViewSkuHistory.php` (single record export - already filtered via infolist)

**Pattern**: This issue can affect ANY query joining to ProductBusiness table. Always verify Business filter is present.

### 6. Print Page Shows Notifications Instead of Data
**Problem**: Using `window.print()` on Filament page shows Livewire notification toasts instead of actual data

**Solution**: Create standalone blade view without Filament/Livewire components:
- Dedicated route: `/admin/sku-histories/{inv_out_code}/print`
- Pure HTML/CSS page with inline styles
- Open in new tab via `->openUrlInNewTab()`
- Don't use `@media print` CSS on Filament pages

## Performance Considerations

1. **Distinct Clause**: Required but may impact performance on large datasets
2. **Date Filter**: Default filter (>= 2025-01-01) limits result set
3. **Left Joins**: Multiple left joins may be slow - consider indexing on join columns
4. **Export Chunking**: Filament handles chunking automatically (default: 100 rows per chunk)

## Future Enhancements

1. **Progress Tracking**: Implement real-time export progress indicator
2. **Advanced Filters**: Add filters for Invoice Number, SKU, Dispatch Code
3. **Date Range Selection**: Allow user-defined date ranges for export
4. **Excel Export**: Add XLSX format option
5. **Scheduled Exports**: Automate periodic exports via scheduled jobs
6. **Email Delivery**: Send export file via email upon completion

## Related Documentation
- [Database Tables](DATABASE_TABLES.md)
- [Warehouse Module Planning](WAREHOUSE_MODULE_PLANNING.md)
- [Architecture](ARCHITECTURE.md)

## Change Log

### 2026-02-12
- **Invoice Subtotals**: Added per-invoice aggregate rows in infolist hierarchy table
- **Invoice Subtotals in Exports**: Implemented grouped subtotals in both bulk and single record CSV exports
- **SO Number Column**: Added Sales Order number to infolist table (12th column) and all CSV exports
- **Print Feature**: Created dedicated print page (`print.blade.php`) with:
  - Standalone route: `/admin/sku-histories/{inv_out_code}/print`
  - A4 landscape layout with auto-print
  - Full hierarchy with invoice subtotals
  - Color-coded margins and summary box
- **Business Filter Fix**: Added `whereColumn` filter on ProductBusiness join to prevent duplicate SKU rows
- **Files Modified**:
  - `SkuHistoryInfolist.php` - Added invoice_totals, sales_order_number, Business filter
  - `hierarchy-table.blade.php` - Added SO Number column, subtotal rows
  - `SkuHistoriesTable.php` - Added grouped subtotals to bulk export, Business filter
  - `ViewSkuHistory.php` - Added SO Number to single export, print button
  - `print.blade.php` (NEW) - Standalone print page
  - `routes/web.php` - Added print route

### 2026-02-01
- Implemented Filament v3 Export System
- Fixed duplicate ORDER BY SQL errors
- Corrected column aliasing for proper data export
- Added DISTINCT clause for duplicate prevention
- Updated table query to include necessary joins
- Documentation created

---
**Last Updated**: February 12, 2026
**Version**: 1.1
**Module Status**: Active - Production Ready
