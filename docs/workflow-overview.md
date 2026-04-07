# DOME Workflow Overview

## Apa itu DOME?

**DOME** (Data Operations & Management Enterprise) adalah sistem untuk sync data Sales Invoice, Sales Order, dan Customer dari sistem vendor (Excel/CSV) ke SQL Server RCM.

## Tech Stack

| Component | Technology |
|-----------|------------|
| Framework | Laravel 12 |
| Admin Panel | Filament 5 |
| Authorization | Filament Shield + Spatie Permission |
| Audit Log | Spatie Activity Log |
| Database | MySQL (staging) + SQL Server (RCM) |

## Arsitektur Overview

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                              DOME ARCHITECTURE                              │
└─────────────────────────────────────────────────────────────────────────────┘

    ┌─────────────┐    ┌─────────────┐    ┌─────────────┐
    │    CSV      │    │    CSV      │    │    CSV      │
    │  Invoice    │    │    SO       │    │  Customer   │
    └──────┬──────┘    └──────┬──────┘    └──────┬──────┘
           │                  │                  │
           ▼                  ▼                  ▼
    ┌─────────────────────────────────────────────────────┐
    │                    FILAMENT 5                       │
    │                 (Import Actions)                    │
    │   SalesInvoice   │  VendorSO     │  Customer        │
    │   HeadImporter   │  HImporter    │  ImportImporter  │
    └─────────────────────────────────────────────────────┘
           │                  │                  │
           ▼                  ▼                  ▼
    ┌─────────────────────────────────────────────────────┐
    │                  MySQL (Staging)                    │
    │                                                     │
    │  sales_invoice_  │  vendor_sales_ │  customer_      │
    │  heads           │  order_h       │  imports        │
    │  sales_invoice_  │  vendor_sales_ │                 │
    │  details         │  order_d       │                 │
    └─────────────────────────────────────────────────────┘
           │                  │                  │
           │                  │                  │
    ┌──────▼──────┐    ┌──────▼──────┐    ┌──────▼──────┐
    │  Validate   │    │  Validate   │    │  Validate   │
    │  - Retailer │    │  - SKU      │    │  - Exists   │
    │  - Terms    │    │  - Stock    │    │  in RCM     │
    │  - Unique   │    │  - Credit   │    │  - Changes  │
    │  - SKU      │    │  - MinOrder │    │             │
    └──────┬──────┘    └──────┬──────┘    └──────┬──────┘
           │                  │                  │
           │          ┌───────┴───────┐          │
           │          │               │          │
           │     ALL VALID       SOME INVALID    │
           │          │               │          │
           │          ▼               ▼          │
           │    ┌──────────┐   ┌──────────┐      │
           │    │  APPROVE │   │  FAILED  │      │
           │    │          │   │  (fix &  │      │
           │    │          │   │  retry)  │      │
           │    └────┬─────┘   └──────────┘      │
           │         │                           │
           ▼         ▼                           ▼
    ┌─────────────────────────────────────────────────────┐
    │                    SYNC SERVICES                    │
    │                                                     │
    │  SalesInvoice   │  SoSyncService │  Customer        │
    │  SyncService    │                │  SyncService     │
    └─────────────────────────────────────────────────────┘
           │                  │                  │
           ▼                  ▼                  ▼
    ┌─────────────────────────────────────────────────────┐
    │               SQL SERVER RCM (TGU)                  │
    │                                                     │
    │  tgu_invoice_   │  TGU_tr_       │  tgu_ms_         │
    │  import_h/d     │  ordertake_*   │  retailer        │
    └─────────────────────────────────────────────────────┘
```

## Workflow Summary

| Flow | Staging Table | Destination | Approval | Stock Check |
|------|---------------|-------------|----------|-------------|
| **Invoice** | `sales_invoice_heads/details` | `tgu_invoice_import_*` | ❌ | ❌ |
| **Sales Order** | `vendor_sales_order_h/d` | `TGU_tr_ordertake_*` | ✅ (di RCM) | ✅ |
| **Customer** | `customer_imports` | `tgu_ms_retailer` | ✅ (di DOME) | ❌ |

---

## 1. Invoice Import Flow

**Karakteristik:**
- Direct sync (tanpa approval)
- Insert-only ke RCM
- Soft delete + auto-restore

**Flow:**
```
CSV → sales_invoice_heads → validate → sync → tgu_invoice_import_h/d
```

**Validation:**
| Check | Description |
|-------|-------------|
| Integrity | Header punya detail |
| Retailer | Code ada di RCM |
| Terms | Cash toko = terms 0 |
| Unique | Belum di RCM |
| SKU | SKU ada di master |

**Dokumentasi lengkap:** [invoice_import.md](invoice_import.md)

---

## 2. Sales Order Flow

**Karakteristik:**
- Validasi stock dari SQL Server
- Credit limit check
- Minimum order Rp 55.000
- **ALL-OR-NOTHING** sync
- Approval di RCM

**Flow:**
```
CSV → vendor_sales_order_h/d → validate (stock, credit) → sync → TGU_tr_ordertake_*
```

**Validation:**
| Check | Blocking? |
|-------|-----------|
| SKU Valid | ✅ |
| Stock Available | ✅ |
| Min Order 55.000 | ✅ |
| Duplicate SO | ✅ |
| Credit Limit | ⚠️ Approval |
| Gantungan (AR) | ⚠️ Warning |

**ALL-OR-NOTHING:**
Jika 1 SO dalam batch gagal validasi, SEMUA SO tidak dikirim.

**Dokumentasi lengkap:** [so_import.md](so_import.md)

---

## 3. Customer Import Flow

**Karakteristik:**
- Approval di DOME
- Change detection (bandingkan dengan RCM)
- Sync ke RCM retailer master

**Flow:**
```
CSV → customer_imports → validate → approve → sync → tgu_ms_retailer
```

**Status Workflow:**
```
pending → validated → approved → synced
                   → rejected
```

**Dokumentasi lengkap:** [customer_import.md](customer_import.md)

---

## Key Business Rules

### 1. Database Connections

| Connection | Usage | Rules |
|------------|-------|-------|
| `mysql` | Default | Local staging |
| `sqlsrv_tgu` | RCM | READ master, WRITE sync only |
| `mysql_hr` | HR | READ only |

### 2. Insert-Only Policy

Data di RCM **tidak boleh di-UPDATE**. Hanya INSERT untuk sync baru.

```php
// ❌ NEVER DO THIS
SqlServerModel::where('id', $id)->update([...]);

// ✅ CORRECT - Insert only
SqlServerModel::create([...]);
```

### 3. Soft Delete + Auto-Restore

Re-import CSV dengan key yang sama akan restore dan update record yang di-soft delete.

```php
$record = Model::withTrashed()
    ->where('key', $value)
    ->first();

if ($record && $record->trashed()) {
    $record->restore();
}
```

### 4. Activity Logging

Semua perubahan di-log via Spatie Activity Log:

```php
activity()
    ->performedOn($model)
    ->causedBy(auth()->user())
    ->withProperties(['old' => $old, 'new' => $new])
    ->log('updated');
```

---

## Area Mapping

| Code | Area | Location |
|------|------|----------|
| `TGU0008` | Sunter | Jakarta Utara |
| `TGU0011` | Jonggol | Bogor Timur |
| `TGU0012` | Cengkareng | Jakarta Barat |
| `TGU0013` | Permata | Tangerang |

---

## Key Services

| Service | Purpose | Methods |
|---------|---------|---------|
| `SalesInvoiceSyncService` | Sync invoice ke RCM | sendOne, sendMany, validateAndFlag |
| `SoSyncService` | Sync SO ke RCM | syncToRcmWithDetails, validateBeforeSync |
| `CustomerImportService` | Process customer import | parseAndStage, approveAndSync |
| `CustomerSyncService` | Sync customer ke master | syncToSqlServer |

---

## Key Importers

| Importer | Model | CSV Columns |
|----------|-------|-------------|
| `SalesInvoiceHeadImporter` | SalesInvoiceHead | invoice_number, retailer_code, net_value, ... |
| `SalesInvoiceDetailImporter` | SalesInvoiceDetail | invoice_number, sku, quantity, ... |
| `VendorSalesOrderHImporter` | VendorSalesOrderH | sales_order_number, retailer_code, ... |
| `VendorSalesOrderDImporter` | VendorSalesOrderD | sku, quantity, price, ... |
| `CustomerImportImporter` | CustomerImport | retailer_code, business_name, address, ... |

---

## Quick Commands

```bash
# Development
composer dev              # Start dev server

# Database
php artisan migrate       # Run migrations
php artisan migrate:fresh # Fresh migration (⚠️ destructive)

# Testing
php artisan test          # Run all tests

# Cache
php artisan cache:clear   # Clear cache
php artisan config:clear  # Clear config cache
```

---

## Directory Structure

```
app/
├── Filament/
│   ├── Imports/          # CSV importers
│   ├── Resources/        # CRUD resources
│   ├── Pages/            # Custom pages
│   └── Widgets/          # Dashboard widgets
├── Models/
│   ├── SqlServer/        # SQL Server models
│   └── *.php             # MySQL models
├── Services/             # Business logic
└── Jobs/                 # Queue jobs

docs/
├── customer_import.md    # Customer flow docs
├── invoice_import.md     # Invoice flow docs
├── so_import.md          # SO flow docs
├── database-schema.md    # Database docs
└── workflow-overview.md  # This file
```

---

## Related Documentation

### Detailed Workflows
- [Customer Import](customer_import.md)
- [Invoice Import](invoice_import.md)
- [SO Import](so_import.md)

### Technical References
- [Panel Structure](panel-structure.md)
- [Database Schema](database-schema.md)

### AI Instructions (di .github/instructions/)
- `workflow-index.instructions.md` - Quick pointer
- `workflow-customer.instructions.md` - Customer flow reference
- `workflow-invoice.instructions.md` - Invoice flow reference
- `workflow-so.instructions.md` - SO flow reference
- `services.instructions.md` - Service guidelines
- `importers.instructions.md` - Importer guidelines
- `sqlserver.instructions.md` - SQL Server model guidelines

---

**Author:** Hagi Ihsan - [GitHub](https://github.com/hagiik)  
**AI Documentation:** April 2026
