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
2. **Hierarchy Table**: Complete breakdown showing:
   - Dispatch codes
   - Invoice numbers
   - SKU details (code, description, qty, unit)
   - Pricing comparison (Invoice vs Master)
   - Margin calculation

**Pricing Analysis**:
- **Unit Price (Invoice)**: `invd.unit_price` - Selling price per unit
- **Harga Beli/Pcs (Master)**: `prod.SKU_Hargabeli_pcs` - Purchase price per unit
- **Net Value**: `invd.net_value` - Total selling value
- **Total Harga Beli**: `SKU_Hargabeli_pcs × unit_quantity` - Total purchase cost
- **Margin %**: `100 - ((Total Harga Beli / Net Value) × 100)` - Profit margin percentage

### 3. CSV Export Feature

**Implementation**: Filament v3 Export Action with custom Exporter

**Export Columns**:
1. Date (`rec_dateupdate`)
2. Inv Out Code
3. BKB Code
4. Dispatch Code (`Dpcth_code_h`)
5. Invoice Number
6. SKU (`distributor_stock_keeping_unit`)
7. Description (`SKU_description`)
8. Qty (`unit_quantity`)
9. Unit
10. Unit Price (Invoice) - formatted with 2 decimals
11. Harga Beli/Pcs (Master) - formatted with 2 decimals
12. Net Value (Total Jual) - formatted with 2 decimals
13. Total Harga Beli - formatted with 2 decimals
14. Margin % - formatted with 2 decimals and % symbol

**Export Query Structure**:
```php
->from('TGU_tr_inv_out_h as bkb')
->leftJoin('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
->leftJoin('tgu_tr_invoice_h_import as inv', 'dsp.Dpcth_SO', '=', 'inv.invoice_number')
->leftJoin('tgu_tr_invoice_d_import as invd', 'inv.invoice_number', '=', 'invd.invoice_number')
->leftJoin('tgu_ms_product_Business as prod', 'invd.distributor_stock_keeping_unit', '=', 'prod.SKU_Business')
->select([
    'bkb.inv_out_code',
    'bkb.BKB_code',
    'bkb.rec_dateupdate',
    'dsp.Dpcth_code_h',
    'inv.invoice_number',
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

**Technical Notes**:
1. **Query Order Reset**: Export query resets any previous ORDER BY clauses to prevent SQL errors
   ```php
   $query->getQuery()->orders = null;
   ```

2. **Column Aliasing**: All joined columns must use explicit aliases matching ExportColumn names:
   - `distributor_stock_keeping_unit` (not `sku`)
   - `SKU_description` (not `description`)
   - `unit_quantity` (not `qty`)

3. **Data Type Handling**: No CAST required for SQL Server - direct field access works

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

### 2026-02-01
- Implemented Filament v3 Export System
- Fixed duplicate ORDER BY SQL errors
- Corrected column aliasing for proper data export
- Added DISTINCT clause for duplicate prevention
- Updated table query to include necessary joins
- Documentation created

---
**Last Updated**: February 1, 2026
**Version**: 1.0
**Module Status**: Active - Production Ready
