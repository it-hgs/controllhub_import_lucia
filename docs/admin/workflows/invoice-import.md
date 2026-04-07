# Sales Invoice Import Flow Documentation

## Overview

Fitur **Sales Invoice Import** memungkinkan import data invoice jadi dari sistem vendor (CSV) ke database staging (`sales_invoice_heads`, `sales_invoice_details`), lalu setelah validasi akan di-sync ke SQL Server RCM.

**Karakteristik:**
- ✅ **Format Validation FIRST** - Cek format CSV sebelum import
- ✅ Direct sync (tanpa approval)
- ✅ Insert-only ke RCM (tidak update)
- ✅ Soft delete + auto-restore jika re-import
- ✅ Validation flags per record

## Step-by-Step User Guide

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                      TAHAPAN IMPORT SALES INVOICE                           │
└─────────────────────────────────────────────────────────────────────────────┘

STEP 0: VALIDASI FORMAT CSV (Otomatis)
        │
        ├── Sistem baca header CSV sebelum import
        ├── Validasi kolom yang diharapkan
        │
        ├── ❌ Format SALAH → Import DITOLAK
        │     "⛔ Format CSV Tidak Sesuai - Import Dibatalkan"
        │
        └── ✅ Format OK → Lanjut ke STEP 1

STEP 1: Import CSV
        │
        ├── Import Header CSV → Upload header file
        └── Import Detail CSV → Upload detail file

STEP 2: Validasi Data
        │
        └── Cek validasi otomatis:
            ├── Integrity (header punya detail)
            ├── Retailer valid di RCM
            ├── Terms sesuai tipe toko
            └── Invoice belum ada di RCM

STEP 3: Review Hasil
        │
        ├── Lihat flag validasi: is_retailer_valid, is_terms_valid, dll
        └── Fix issues jika ada

STEP 4: Sync ke RCM
        │
        └── Kirim invoice yang valid ke SQL Server
```

## Flow Diagram (Technical)

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                         SALES INVOICE IMPORT FLOW                           │
└─────────────────────────────────────────────────────────────────────────────┘

    ┌─────────────┐   Filament Import   ┌────────────────────────┐
    │  CSV Header │ ──────────────────▶ │  sales_invoice_heads   │
    └─────────────┘                     │  upload_status: pending│
                                        └───────────┬────────────┘
    ┌─────────────┐   Filament Import              │
    │  CSV Detail │ ──────────────────▶ ┌──────────▼─────────────┐
    └─────────────┘                     │ sales_invoice_details  │
                                        └───────────┬────────────┘
                                                    │
                              ┌──────────────────────┼───────────────────────┐
                              ▼                      ▼                       ▼
                   ┌────────────────────┐ ┌────────────────────┐ ┌────────────────┐
                   │   Check Integrity  │ │   Check Retailer   │ │  Check Terms   │
                   │ (Header has Detail)│ │ (code di RCM)      │ │ (Cash=terms 0) │
                   └──────────┬─────────┘ └──────────┬─────────┘ └──────────┬─────┘
                              │                      │                      │
                   ┌──────────▼─────────┐ ┌──────────▼─────────┐ ┌──────────▼─────┐
                   │   Check Unique     │ │   Check SKU        │ │ Update Flags   │
                   │ (Not in RCM yet)   │ │ (SKU di master)    │ │ is_*_valid     │
                   └──────────┬─────────┘ └──────────┬─────────┘ └──────────┬─────┘
                              │                      │                      │
                              └──────────────────────┼──────────────────────┘
                                                     ▼
                                    ┌────────────────────────────┐
                                    │   ALL FLAGS = TRUE?        │
                                    └─────────────┬──────────────┘
                                           │
                             ┌─────────────┴─────────────┐
                             ▼                           ▼
                   ┌──────────────────┐       ┌──────────────────┐
                   │    SYNC TO RCM   │       │      FAILED      │
                   │   sendOne() /    │       │  Check flags &   │
                   │   sendMany()     │       │  fix issues      │
                   └────────┬─────────┘       └──────────────────┘
                            │
              ┌─────────────┴─────────────┐
              ▼                           ▼
    ┌──────────────────┐       ┌──────────────────┐
    │ tgu_invoice_     │       │ upload_status:   │
    │ import_h / _d    │       │   'sent'         │
    │ (SQL Server)     │       │ uploaded_at: now │
    └──────────────────┘       └──────────────────┘
```

## Database Tables

### 1. `sales_invoice_heads` (MySQL - Staging)

**Purpose:** Staging invoice header dari CSV sebelum sync ke RCM.

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `user_id` | FK → users | Owner import |
| `import_batch` | varchar(50) | Batch ID: `{SITE}-{YYYYMMDD}-{HHMMSS}` |
| **Invoice Info** | | |
| `site_code` | varchar(50) | Area code (TGU0008, TGU0011, etc.) |
| `invoice_number` | varchar(100) | **Unique** per user |
| `sales_order_number` | varchar(100) | Referensi SO |
| `type` | varchar(50) | Tipe invoice |
| `van_eod_number` | varchar(100) | Van EOD number |
| `cashbill_number` | varchar(100) | Cash bill number |
| **Customer Info** | | |
| `retailer_code` | varchar(100) | Kode customer |
| `retailer_name` | varchar(255) | Nama customer |
| `sales_representative_code` | varchar(100) | Kode salesman |
| `billing_retailer_code` | varchar(100) | Billing customer code |
| `billing_retailer_name` | varchar(255) | Billing customer name |
| **Dates** | | |
| `invoice_date` | date | Tanggal invoice |
| `sales_order_date` | date | Tanggal SO |
| `delivered_date` | date | Tanggal delivery |
| `proof_of_delivery_date` | date | Tanggal POD |
| **Values** | | |
| `terms` | varchar(100) | Terms pembayaran |
| `invoice_discount` | decimal(18,2) | Diskon invoice |
| `invoice_discrepancy` | decimal(18,2) | Discrepancy |
| `promotional_discount` | decimal(18,2) | Diskon promo |
| `line_count` | int | Jumlah baris detail |
| `net_value` | decimal(18,2) | Total net value |
| **Text Fields** | | |
| `remarks` | text | Catatan 1 |
| `remarks2` | text | Catatan 2 |
| `customer_purchase_order_number` | varchar(100) | Customer PO |
| **Validation Flags** | | |
| `is_retailer_valid` | boolean | Retailer ada di RCM |
| `is_terms_valid` | boolean | Terms sesuai tipe toko |
| `is_invoice_unique` | boolean | Belum ada di RCM |
| **Sync Status** | | |
| `upload_status` | varchar(20) | `pending` / `sent` / `failed` |
| `uploaded_at` | timestamp | Waktu sync |
| `upload_message` | text | Error message jika gagal |
| **Validation Info** | | |
| `sync_validation_status` | varchar(30) | `NOT_VALIDATED` / `MATCHED` / `MISMATCH` |
| `sync_validation_message` | text | Detail validasi |
| `validated_at` | timestamp | Waktu validasi |
| **Timestamps** | | |
| `last_updated_at` | timestamptz | Source timestamp |
| `created_at` | timestamp | Created |
| `updated_at` | timestamp | Updated |
| `deleted_at` | timestamp | Soft delete |

### 2. `sales_invoice_details` (MySQL - Staging)

**Purpose:** Staging invoice detail/line items.

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `user_id` | FK → users | Owner import |
| `import_batch` | varchar(50) | Batch ID |
| `invoice_number` | varchar(100) | FK ke header (composite) |
| `site_code` | varchar(50) | Area code |
| `type` | varchar(50) | Tipe |
| `line_number` | int | Nomor baris |
| **Product Info** | | |
| `distributor_stock_keeping_unit` | varchar(100) | SKU code |
| `unit_quantity` | decimal(18,2) | Qty dalam unit |
| `unit` | varchar(50) | Satuan |
| `eaches_quantity` | decimal(18,2) | Qty dalam eaches |
| `unit_price` | decimal(18,2) | Harga per unit |
| **Values** | | |
| `gross_value` | decimal(18,2) | Gross amount |
| `discount_percentage` | varchar(50) | Diskon (format: `0+2+0.5`) |
| `net_value` | decimal(18,2) | Net amount |
| **Validation** | | |
| `is_sku_valid` | boolean | SKU ada di master |
| `is_unique` | boolean | Unique check |
| **Timestamps** | | |
| `last_updated_at` | timestamptz | Source timestamp |
| `deleted_at` | timestamp | Soft delete |

### 3. SQL Server Destination Tables

| Table | Purpose |
|-------|---------|
| `tgu_invoice_import_h` | Invoice headers di RCM |
| `tgu_invoice_import_d` | Invoice details di RCM |
| `TGU_tr_inv_draft_main` | Draft tracking |

## CSV Format

### Header CSV (`dome477_salesinvoices_*_h.csv`)

```csv
site_code,invoice_number,sales_order_number,type,van_eod_number,cashbill_number,retailer_code,retailer_name,sales_representative_code,invoice_date,sales_order_date,delivered_date,proof_of_delivery_date,terms,remarks,billing_retailer_code,billing_retailer_name,invoice_discount,invoice_discrepancy,promotional_discount,line_count,net_value,remarks2,customer_purchase_order_number,last_updated_at
```

### Detail CSV (`dome477_salesinvoice_items_*_d.csv`)

```csv
site_code,invoice_number,type,line_number,distributor_stock_keeping_unit,unit_quantity,unit,eaches_quantity,unit_price,gross_value,discount_percentage,net_value,last_updated_at
```

### Column Mapping

Import mendukung berbagai alias nama kolom:
- `invoice_number`, `no_invoice`, `inv_no`
- `retailer_code`, `customer_code`, `outlet_code`
- `distributor_stock_keeping_unit`, `sku`, `sku_code`

## Validation Rules

### 1. CSV Import Validation

| Field | Rules |
|-------|-------|
| `site_code` | required, max:50 |
| `invoice_number` | required, max:100 |
| `retailer_code` | max:100 |
| `invoice_date` | date format |
| `net_value` | numeric |

### 2. Business Validation (`validateAndFlag`)

| Check | Flag | Logic |
|-------|------|-------|
| **Integrity** | - | Header harus punya detail (same user_id) |
| **Retailer** | `is_retailer_valid` | `retailer_code` ada di `tgu_ms_retailer` |
| **Terms** | `is_terms_valid` | Cash toko → terms=0, Credit → bebas |
| **Unique** | `is_invoice_unique` | Belum ada di `tgu_invoice_import_h` atau `TGU_tr_inv_draft_main` |
| **SKU** | `is_sku_valid` (detail) | SKU ada di `tgu_ms_product_Business` |

### 3. ALL FLAGS = TRUE untuk sync

Invoice hanya bisa di-sync jika semua flag valid:
- `is_retailer_valid = true`
- `is_terms_valid = true`
- `is_invoice_unique = true`
- Semua detail `is_sku_valid = true`

## Key Files

### Models

| File | Description |
|------|-------------|
| `app/Models/SalesInvoiceHead.php` | Model staging header |
| `app/Models/SalesInvoiceDetail.php` | Model staging detail |
| `app/Models/SqlServer/SqlServerSalesInvoiceHead.php` | Model RCM header |
| `app/Models/SqlServer/SqlServerSalesInvoiceDetail.php` | Model RCM detail |

### Services

| File | Description |
|------|-------------|
| `app/Services/SalesInvoiceSyncService.php` | Sync logic ke RCM |
| `app/Services/InvoiceRcmSyncService.php` | Alternative sync service |

### Importers

| File | Description |
|------|-------------|
| `app/Filament/Imports/SalesInvoiceHeadImporter.php` | CSV importer header |
| `app/Filament/Imports/SalesInvoiceDetailImporter.php` | CSV importer detail |

### Filament Resources

| File | Description |
|------|-------------|
| `app/Filament/Resources/CekremaksResource.php` | Compare CSV vs RCM |

## Service Methods

### `SalesInvoiceSyncService`

```php
// Sync single invoice
public function sendOne(
    SalesInvoiceHead $head,
    ?string $forcedSiteCode = null,
    ?string $forcedClient = null,
    bool $skipValidation = false
): array

// Sync multiple invoices
public function sendMany(
    Collection $heads,
    ?string $forcedSiteCode = null,
    ?string $forcedClient = null
): array

// Send all pending invoices
public function sendAllPending(): array

// Validate and update flags
public function validateAndFlag(Collection $heads): void

// Generate invoice import code
public function generateOrGetInvImpCode(string $invoiceNumber): string
// Returns: INV-YYYYMM-NNNNN

// Generate draft main code
public function generateTrInvDraftMainCode(string $areacode): string
// Returns: DPC-{area}-YYYYMM-NNNN

// Parse discount percentage
public function parseDiscountPercentage(string $state): float
// "0+2+0.5" → 2.5
```

## Upload Status Flow

```
┌──────────────┐     validateAndFlag()     ┌──────────────┐
│   PENDING    │ ──────────────────────────▶│   PENDING    │
│  (imported)  │        update flags        │ (validated)  │
└──────────────┘                            └──────┬───────┘
                                                   │
                                      ┌────────────┴────────────┐
                                      │                         │
                               all flags valid            some flags invalid
                                      │                         │
                                      ▼                         ▼
                           ┌──────────────────┐     ┌───────────────────┐
                           │  sendOne() /     │     │    FAILED         │
                           │  sendMany()      │     │ upload_message    │
                           └────────┬─────────┘     │ contains error    │
                                    │               └───────────────────┘
                                    │
                      ┌─────────────┴─────────────┐
                      │                           │
               sync berhasil                sync gagal
                      │                           │
                      ▼                           ▼
           ┌──────────────────┐       ┌───────────────────┐
           │      SENT        │       │      FAILED       │
           │ uploaded_at: now │       │ upload_message:   │
           │                  │       │ "Error detail..." │
           └──────────────────┘       └───────────────────┘
```

## Sync Rules

### Pre-Sync Checks

1. **Validate flags** - Semua flag harus true
2. **Re-check unique** - Di dalam transaction (race condition protection)
3. **Generate codes** - `invimp_code`, `Tr_Inv_draft_main_Code`

### Sync Process

```php
DB::connection('sqlsrv_tgu')->transaction(function() {
    // 1. Re-check unique (race condition)
    $exists = SqlServerSalesInvoiceHead::where('invoice_number', $no)->exists();
    if ($exists) throw new Exception('Duplicate');
    
    // 2. Insert header
    SqlServerSalesInvoiceHead::create([...]);
    
    // 3. Insert details
    foreach ($details as $detail) {
        SqlServerSalesInvoiceDetail::create([...]);
    }
    
    // 4. Insert draft main
    TrInvDraftMain::create([...]);
});

// 5. Update status
$head->update([
    'upload_status' => 'sent',
    'uploaded_at' => now(),
]);
```

### Post-Sync

- Update `upload_status = 'sent'`
- Update `uploaded_at = now()`
- Activity log via Spatie

## Error Handling

| Error | Cause | Solution |
|-------|-------|----------|
| Retailer tidak valid | `retailer_code` tidak ada di RCM | Cek master retailer di RCM |
| Terms tidak valid | Cash toko tapi terms > 0 | Set terms = 0 untuk cash |
| Invoice duplikat | Invoice sudah pernah di-sync | Data protected, tidak bisa re-sync |
| SKU tidak valid | SKU tidak ada di `ProductBusiness` | Cek master SKU di RCM |
| Race condition | Multiple user sync bersamaan | Auto-handled dengan re-check dalam transaction |

## Soft Delete & Auto-Restore

Jika user meng-import ulang CSV dengan `invoice_number` yang sama:
1. Record yang di-soft delete akan di-restore
2. Data diupdate dengan nilai baru
3. Cocok untuk koreksi data

```php
// Di Importer
protected function resolveRecord(): ?SalesInvoiceHead
{
    return SalesInvoiceHead::withTrashed()
        ->where('invoice_number', $this->data['invoice_number'])
        ->where('user_id', $this->options['user_id'])
        ->first();
}

// Auto restore jika trashed
if ($record && $record->trashed()) {
    $record->restore();
}
```

## Prunable

Record dengan `upload_status = 'sent'` lebih dari 1 bulan akan auto-prune:

```php
// Di Model
public function prunable(): Builder
{
    return static::where('upload_status', 'sent')
        ->where('uploaded_at', '<', now()->subMonth());
}
```

## Related Documentation

- [Workflow Index](../.github/instructions/workflow-index.instructions.md)
- [Workflow Invoice](../.github/instructions/workflow-invoice.instructions.md)
- [Services Guide](../.github/instructions/services.instructions.md)
- [Database Schema](database-schema.md)

---

**Author:** AI Documentation  
**Last Updated:** April 2026
