---
description: "Use when working with SQL Server models, RCM integration, external database queries, or tgu_* tables. Covers Retailer, SqlServerSalesInvoice, OrdertakeSales models."
applyTo: "**/SqlServer/**"
---

# SQL Server Models Guidelines

## Connection Pattern
```php
protected $connection = 'sqlsrv_tgu';
public $timestamps = false;
```

## Available Models

**Master Data (READ-ONLY):**
- `Retailer` → `tgu_ms_retailer`
- `MsGudang` → `tgu_ms_gudang`
- `ProductBusiness` → `tgu_ms_product_business`
- `ProductPrice` → `tgu_ms_product_price`

**Transaction (WRITE for sync):**
- `SqlServerSalesInvoiceHead` → `tgu_invoice_import_h`
- `SqlServerSalesInvoiceDetail` → `tgu_invoice_import_d`
- `OrdertakeSalesH` → `tgu_ordertake_sales_h`
- `OrdertakeSalesD` → `tgu_ordertake_sales_d`

**Query (READ for analytics):**
- `SkuHistory` → `tgu_sku_history_*`
- `DispatchH/D` → `tgu_dispatch_h/d`
- `InvoiceDriverH` → `tgu_invoice_driver_h`

## Table Prefixes
| Prefix | Purpose |
|--------|---------|
| `tgu_ms_*` | Master data |
| `tgu_invoice_*` | Invoice |
| `tgu_ordertake_*` | Sales Order |
| `tgu_dispatch_*` | Dispatch |
| `tgu_sku_*` | SKU history |

## Query Pattern
```php
// Explicit connection in query
Model::on('sqlsrv_tgu')->where(...)->get();
```
