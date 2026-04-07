# Sales Order Import Flow Documentation

## Overview

Fitur **Sales Order (SO) Import** memungkinkan import data Sales Order dari sistem vendor (CSV) ke database staging, dengan validasi stock, credit limit, dan approval sebelum di-sync ke SQL Server RCM ordertake.

**Karakteristik:**
- ✅ **Format Validation FIRST** - Cek format CSV sebelum import
- ✅ Validasi Stock dari SQL Server
- ✅ Credit Limit Check
- ✅ Minimum Order Rp 55.000
- ⚠️ **ALL-OR-NOTHING** - Jika 1 SO gagal, SEMUA tidak dikirim
- ✅ Approval flow di RCM (bukan di DOME)

---

## Import Flow Options

### Option A: MySQL Staging (Default - Filament Import)

```
CSV → MySQL (vendor_sales_order_h/d) → validasi → RCM (TGU_tr_ordertake_*)
```

- ✅ Filament Import UI
- ✅ Standard flow

### Option B: SQL Server Direct (Lucia Draft) ⭐ NEW

```
CSV → SQL Server (dome_lucia_import_draft_h/d) → validasi → RCM (TGU_tr_ordertake_*)
```

- ✅ Langsung ke SQL Server
- ✅ Metadata tracking (timestamp, filename, folder)
- ✅ Single source of truth
- **Import Service:** `LuciaDraftImportService`
- **Validation Service:** `LuciaDraftValidationService`

#### Validasi Lucia Draft

| Validasi | Deskripsi | Blocking? |
|----------|-----------|-----------|
| **Retailer Valid** | Cek kode toko di `tgu_ms_retailer` | ✅ Ya |
| **SKU Valid** | Cek SKU di `tgu_ms_product_Business` | ✅ Ya |
| **Stock Tersedia** | Cek stok di `temp_stock_sku` | ⚠️ Warning |
| **SO Duplikat** | Cek duplikat di `TGU_tr_ordertake_sales_h` dan draft lain | ✅ Ya |
| **Gantungan AR** | Cek invoice belum bayar di `tgu_tr_invoice_h_import` | ⚠️ Warning |
| **Min Order** | Net value >= Rp 55.000 | ✅ Ya |

**Usage:**
```php
use App\Services\LuciaDraftValidationService;

$service = new LuciaDraftValidationService();

// Validate single draft
$result = $service->validateSingle($draft);
// Returns: ['success' => bool, 'errors' => array, 'warnings' => array]

// Validate by batch
$result = $service->validateByBatch('LUC-20260407123456-1');

// Get validation summary
$summary = $service->getValidationSummary('LUC-20260407123456-1');
```

---

## Step-by-Step User Guide

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                      TAHAPAN IMPORT SALES ORDER                             │
└─────────────────────────────────────────────────────────────────────────────┘

STEP 0: VALIDASI FORMAT CSV (Otomatis)
        │
        ├── Sistem baca header CSV sebelum import
        ├── Header: 19 kolom wajib
        ├── Detail: 13 kolom wajib  
        │
        ├── ❌ Format SALAH → Import DITOLAK
        │     "⛔ Format CSV Tidak Sesuai - Import Dibatalkan"
        │
        └── ✅ Format OK → Lanjut ke STEP 1

STEP 1: Import CSV
        │
        ├── Tombol: "Import Header + Detail CSV" 🟢 (Recommended)
        │   └── Upload kedua file sekaligus
        │
        └── Atau manual:
            ├── "Import Header CSV" 🔵 → Upload header dulu
            └── "Import Detail CSV" 🔵 → Upload detail kemudian

STEP 2: Set Area Gudang
        │
        └── Tombol: "Set Area" ⚪
            └── Pilih: TGU0012/TGU0011/TGU0013/TGU0008

STEP 3: Validasi Lengkap ⭐ (WAJIB!)
        │
        └── Tombol: "Validasi Lengkap" 🔵
            ├── Cek Toko valid
            ├── Cek SKU valid
            ├── Cek Stock tersedia
            ├── Cek SO duplikat
            ├── Cek Nilai >= 55rb
            ├── Cek Credit limit
            ├── Cek Gantungan AR
            └── Cek SKU deprecated

STEP 4: Review Hasil Validasi
        │
        ├── Tab "Aman Dikirim" 🟢 → SO siap generate
        ├── Tab "Ada Masalah" 🟡 → Perlu fix (Ganti SKU, dll)
        └── Tab "Tidak Dikirim" 🔴 → Error blocking

STEP 5: Generate Invoice
        │
        └── Tombol: "Generate Ready (Draft Siap Kirim)" 🟡
            └── Buat draft invoice untuk SO yang AMAN

STEP 6: Kirim ke RCM
        │
        └── Di halaman Invoice Ready → Sync ke SQL Server
```

## Flow Diagram (Technical)

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                          SALES ORDER IMPORT FLOW                            │
└─────────────────────────────────────────────────────────────────────────────┘

    ┌─────────────┐   VendorSalesOrderHImporter   ┌───────────────────────────┐
    │ CSV Header  │ ────────────────────────────▶ │   vendor_sales_order_h    │
    │  (H file)   │                               │   sync_status: PENDING    │
    └─────────────┘                               └────────────┬──────────────┘
                                                               │
    ┌─────────────┐   VendorSalesOrderDImporter               │
    │ CSV Detail  │ ────────────────────────────▶ ┌────────────▼──────────────┐
    │  (D file)   │                               │   vendor_sales_order_d    │
    └─────────────┘                               └────────────┬──────────────┘
                                                               │
                           ┌───────────────────────────────────┘
                           │
           ┌───────────────┼───────────────┬───────────────┬───────────────┐
           ▼               ▼               ▼               ▼               ▼
    ┌────────────┐  ┌────────────┐  ┌────────────┐  ┌────────────┐  ┌────────────┐
    │  CHECK     │  │  CHECK     │  │  CHECK     │  │  CHECK     │  │  CHECK     │
    │  SKU       │  │  STOCK     │  │  MIN ORDER │  │  DUPLICATE │  │  CREDIT    │
    │  Valid     │  │  Available │  │  >= 55.000 │  │  SO Number │  │  LIMIT     │
    └─────┬──────┘  └─────┬──────┘  └─────┬──────┘  └─────┬──────┘  └─────┬──────┘
          │               │               │               │               │
          └───────────────┴───────────────┴───────────────┴───────────────┘
                                          │
                    ┌─────────────────────┴─────────────────────┐
                    │           ALL-OR-NOTHING LOGIC            │
                    │                                           │
                    │  IF ANY validation fails:                 │
                    │  → Mark ALL as 'failed'                   │
                    │  → STOP - nothing sent to SQL Server      │
                    │                                           │
                    │  IF ALL validations pass:                 │
                    │  → Sync ALL to RCM ordertake              │
                    └─────────────────────┬─────────────────────┘
                                          │
                                          ▼
                          ┌───────────────────────────────┐
                          │       SYNC TO RCM             │
                          │                               │
                          │  TGU_tr_ordertake_sales_h    │
                          │  TGU_tr_ordertake_sales_d    │
                          │  TGU_tr_ordertake_prod_d     │
                          └───────────────────────────────┘
                                          │
                                          ▼
                          ┌───────────────────────────────┐
                          │   APPROVAL DI RCM             │
                          │   (bukan di DOME)             │
                          └───────────────────────────────┘
```

## Database Tables

### 1. `vendor_sales_order_h` (MySQL - Staging Header)

**Purpose:** Staging SO header dari CSV vendor.

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `user_id` | FK → users | Owner import |
| `import_batch` | varchar(50) | Batch ID |
| **SO Info** | | |
| `site_code` | varchar(50) | Site code dari vendor |
| `sales_order_number` | varchar(100) | **SO Number** (unique per user) |
| `type` | varchar(50) | Tipe SO |
| `auxiliary_number` | varchar(100) | Auxiliary reference |
| `customer_purchase_order_number` | varchar(100) | Customer PO |
| `van_eod_number` | varchar(100) | Van EOD |
| `cashbill_number` | varchar(100) | Cashbill |
| **Customer Info** | | |
| `retailer_code` | varchar(50) | Kode customer |
| `retailer_name` | varchar(255) | Nama customer |
| `sales_representative_code` | varchar(100) | Salesman code |
| `billing_retailer_code` | varchar(100) | Billing code |
| **Values** | | |
| `order_date` | date | Tanggal order |
| `terms` | int | Payment terms (0=Cash) |
| `invoice_discount` | decimal(18,2) | Diskon |
| `line_count` | int | Jumlah baris |
| `net_value` | decimal(18,2) | Total SO value |
| `remarks` | text | Catatan |
| **Validation Flags** | | |
| `is_retailer_valid` | boolean | Retailer ada di RCM |
| `is_sku_valid` | boolean | Semua SKU valid |
| `is_stock_valid` | boolean | Stock mencukupi |
| **Credit & AR** | | |
| `has_gantungan` | boolean | Ada outstanding AR |
| `gantungan_amount` | decimal(18,2) | Jumlah AR |
| **Status Workflow** | | |
| `invoice_status` | enum | `PENDING` / `GENERATED` / `FAILED` |
| `approval_status` | enum | `PENDING` / `APPROVED` / `REJECTED` |
| `sync_status` | enum | `PENDING` / `SYNCED` / `FAILED` |
| `synced_at` | timestamp | Waktu sync |
| **Timestamps** | | |
| `last_updated_at` | timestamptz | Source timestamp |
| `created_at`, `updated_at`, `deleted_at` | timestamp | Laravel timestamps |

### 2. `vendor_sales_order_d` (MySQL - Staging Detail)

**Purpose:** Staging SO detail/line items.

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `vendor_sales_order_h_id` | FK | Referensi ke header |
| `line_number` | int | Nomor baris |
| **Product Info** | | |
| `stock_keeping_unit` | varchar(50) | SKU code |
| `product_name` | varchar(255) | Nama produk |
| `unit` | varchar(50) | Satuan |
| **Quantities** | | |
| `unit_quantity` | decimal(15,3) | Qty dalam unit |
| `eaches_quantity` | decimal(15,3) | Qty dalam eaches |
| **Values** | | |
| `unit_price` | decimal(18,3) | Harga per unit |
| `gross_value` | decimal(18,3) | Gross amount |
| `discount_percentage` | varchar(50) | Diskon |
| `line_net_value` | decimal(18,3) | Net amount baris |
| **Validation Flags** | | |
| `is_sku_valid` | boolean | SKU ada di master |
| `is_stock_available` | boolean | Stock cukup untuk baris ini |
| `available_stock` | decimal(15,3) | Stock tersedia |
| **Deprecated SKU** | | |
| `is_deprecated_sku` | boolean | SKU deprecated/discontinued |
| `replacement_sku` | varchar(50) | SKU pengganti |
| **Timestamps** | | |
| `last_updated_at` | timestamptz | Source timestamp |

### 3. `vendor_sales_order_d_rejected` (MySQL - Rejected SKUs)

**Purpose:** Log SKU yang ditolak saat validasi.

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `stock_keeping_unit` | varchar(50) | SKU yang ditolak |
| `rejection_type` | varchar(50) | `invalid_sku`, `no_stock`, `deprecated` |
| `rejection_reason` | text | Detail alasan |
| `retailer_code` | varchar(100) | Retailer terkait |
| `original_quantity` | decimal(15,3) | Qty awal |
| `import_batch` | varchar(50) | Batch import |
| `user_id` | FK | User yang import |

### 4. `so_heads` (MySQL - Legacy Staging)

**Purpose:** Staging SO format lama (direct Excel import).

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `user_id` | FK | User |
| `import_batch` | varchar(50) | Batch |
| `so_date` | date | Tanggal SO |
| `so_number` | varchar(100) | **Indexed** |
| `retailer_code` | varchar(100) | Customer |
| `business_name` | varchar(255) | Nama toko |
| `sr_code`, `sr_name` | varchar | Salesman |
| `principal_stock_keeping_unit` | varchar(100) | SKU |
| `description` | text | Deskripsi produk |
| `order_quantity` | int | Qty |
| `order_amt` | decimal(18,3) | Amount |
| `is_retailer_valid`, `is_sku_valid` | boolean | Flags |
| `available_stock` | int | Stock dari temp_stock_sku |
| `preferred_unit_bisnis` | varchar(50) | Unit bisnis |
| `payment_method` | varchar(20) | Cash/Credit |
| `rec_areacode`, `rec_comcode` | varchar(50) | Area info |
| `approval_status` | varchar(30) | Status approval |
| `upload_status` | varchar(20) | Status sync |

**Unique:** `so_number + user_id + principal_stock_keeping_unit`

### 5. SQL Server Draft Tables (NEW - Lucia Direct Import)

> **Flow Baru:** CSV → SQL Server Draft → Validasi → RCM
> **Naming:** `dome_{source}_{purpose}_{type}` → `dome_lucia_import_draft_h/d`

| Table | Purpose | Key Columns |
|-------|---------|-------------|
| `dome_lucia_import_draft_h` | **Draft Header dari Lucia** | `sales_order_number`, `retailer_code`, `import_metadata` |
| `dome_lucia_import_draft_d` | **Draft Detail dari Lucia** | `stock_keeping_unit`, `unit_quantity`, `import_metadata` |

**Import Metadata Columns:**

| Column | Type | Description |
|--------|------|-------------|
| `import_timestamp` | datetime2 | Waktu import (jam:menit:detik) |
| `import_filename` | nvarchar(500) | Nama file Excel/CSV |
| `import_folder` | nvarchar(500) | Folder asal file |
| `import_user_id` | int | User ID yang import |
| `import_user_name` | nvarchar(200) | Nama user |
| `import_batch` | nvarchar(100) | Batch ID (LUC-YmdHis-UserId) |
| `import_row_number` | int | Nomor baris di CSV |
| `import_file_size` | bigint | Ukuran file (bytes) |
| `import_file_modified_at` | datetime2 | Last modified date file |
| `import_source_system` | nvarchar(100) | Sumber: `LUCIA` |
| `import_metadata` | nvarchar(max) | JSON metadata tambahan |

**Service:** `LuciaDraftImportService::importHeader()` / `importDetail()` / `importBoth()`

### 6. SQL Server RCM Destination Tables

| Table | Purpose | Structure |
|-------|---------|-----------|
| `TGU_tr_ordertake_sales_h` | **1 record per SO Number** | `order_code_h`, `so_number`, `so_date`, `import_batch` |
| `TGU_tr_ordertake_sales_d` | **1 record per Retailer + Unit Bisnis** | `order_code_d`, `order_outlet_code`, `order_business_unit` |
| `TGU_tr_ordertake_prod_d` | **1 record per SKU** | `order_prod_code`, `order_qty_pcs`, `order_price` |

### Code Generation

```
TGU_tr_ordertake_sales_h.order_code_h:
  Format: {area}-TOr-{YYYYMM}-{XXXX}
  Example: TGU0008-TOr-202604-0001

TGU_tr_ordertake_sales_d.order_code_d:
  Format: TransOrder-{area}-{YYMMDD}-{head}-{seq}
  Example: TransOrder-TGU0008-260407-0001-001

TGU_tr_ordertake_prod_d:
  Uses order_code_h + order_code_d as FK
```

## CSV Format

> ⚠️ **Format Validation Active**: Import akan menolak file jika format berubah.
> Konfigurasi: `config/csv_formats.php`

### Header CSV (`dome747_salesorders_*.csv`)

**Total: 19 kolom** | Format Version: 1.0.0 | Last Verified: 2026-04-07

```csv
site_code,sales_order_number,type,auxiliary_number,company_code,customer_purchase_order_number,van_eod_number,cashbill_number,retailer_code,sales_representative_code,date,terms,remarks,billing_retailer_code,invoice_discount,line_count,net_value,status,last_updated_at
```

| Column | Sample Value | Description |
|--------|--------------|-------------|
| `site_code` | `GT_JAKARTA_BARAT` | Site/lokasi vendor |
| `sales_order_number` | `SO-005567-HH` | Nomor SO unik |
| `type` | `SO` | Tipe order |
| `auxiliary_number` | | Reference tambahan |
| `company_code` | `DOME` | Kode perusahaan |
| `customer_purchase_order_number` | | PO dari customer |
| `van_eod_number` | | Nomor van EOD |
| `cashbill_number` | | Nomor nota tunai |
| `retailer_code` | `LOLY0001` | **Kode retailer** (validasi) |
| `sales_representative_code` | `SR001` | Kode salesman |
| `date` | `07/04/2026` | Tanggal order (DD/MM/YYYY) |
| `terms` | `0` | Payment terms (0=Cash) |
| `remarks` | | Catatan |
| `billing_retailer_code` | `LOLY0001` | Kode billing |
| `invoice_discount` | `0` | Diskon header |
| `line_count` | `3` | Jumlah baris |
| `net_value` | `348,670` | Total nilai (comma=thousand) |
| `status` | `Confirmed` | Status vendor |
| `last_updated_at` | `07/04/2026 17.53` | Timestamp update |

### Detail CSV (`dome747_salesorder_items_*.csv`)

**Total: 13 kolom** | Format Version: 1.0.0 | Last Verified: 2026-04-07

```csv
site_code,sales_order_number,type,line_number,stock_keeping_unit,unit_quantity,unit,eaches_quantity,unit_price,gross_value,discount_percentage,line_net_value,last_updated_at
```

| Column | Sample Value | Description |
|--------|--------------|-------------|
| `site_code` | `GT_JAKARTA_BARAT` | Site/lokasi |
| `sales_order_number` | `SO-005567-HH` | **FK ke header** |
| `type` | `SO` | Tipe order |
| `line_number` | `1` | Nomor baris |
| `stock_keeping_unit` | `100220` | **Kode SKU** (validasi) |
| `unit_quantity` | `2` | Qty dalam unit |
| `unit` | `SLOF` | Satuan (SLOF, CTN, dll) |
| `eaches_quantity` | `20` | Qty dalam pcs |
| `unit_price` | `6,790` | Harga per unit |
| `gross_value` | `13,580` | Nilai gross |
| `discount_percentage` | `0` | Diskon line % |
| `line_net_value` | `13,580` | Nilai netto baris |
| `last_updated_at` | `07/04/2026 17.53` | Timestamp |

### Format Validation

Jika format vendor berubah, sistem akan menolak import dengan pesan:

```
⚠️ Format CSV Berubah - Import Dibatalkan

Error: Kolom yang hilang: xxx, yyy
Expected: site_code, sales_order_number, type...
Received: new_column, different_column...

Format: Vendor Sales Order Header v1.0.0
Last verified: 2026-04-07
```

**Untuk update format:**
1. Edit `config/csv_formats.php`
2. Update `required_columns` array
3. Update `version` dan `last_verified`
4. Test import dengan sample file

### Legacy Format (SoHead direct)

```csv
so_date,so_number,retailer_code,business_name,cat1,cat2,route,name,sr_code,sr_name,product_business_group,principal_stock_keeping_unit,description,order_quantity,order_amt
```

### Numeric Parsing

```
Comma = thousand separator (bukan decimal)
6,790 → 6790 (bukan 6.790)
```

## Validation Rules

### 1. SKU Valid

```php
$valid = ProductBusiness::where('SKU_Business', $sku)->exists();
```

| Check | Blocking? |
|-------|-----------|
| SKU ada di `tgu_ms_product_Business` | ✅ YES |

### 2. Stock Check

```php
$stock = DB::connection('sqlsrv_tgu')
    ->table('temp_stock_sku WITH (NOLOCK)')
    ->where('prod_code', $sku)
    ->value('stock_akhir');

$isAvailable = $stock >= $orderQty;
```

| Check | Blocking? |
|-------|-----------|
| `stock_akhir >= unit_quantity` | ✅ YES |

### 3. Minimum Order

```php
$totalSo = $soHead->details->sum('line_net_value');
$isValid = $totalSo >= 55000;
```

| Check | Blocking? |
|-------|-----------|
| Total SO >= Rp 55.000 | ✅ YES |

### 4. Duplicate SO

```php
$exists = OrdertakeSalesH::where('so_number', $soNumber)->exists();
```

| Check | Blocking? |
|-------|-----------|
| SO belum ada di `TGU_tr_ordertake_sales_h` | ✅ YES |

### 5. Credit Limit

```php
$creditInfo = $this->getRetailerCreditInfo($retailerCode);
// Returns: credit_limit, used_credit, available_limit

$isWithinLimit = $soValue <= $creditInfo['available_limit'];
```

| Check | Blocking? |
|-------|-----------|
| SO value <= available credit | ⚠️ Needs Approval |

### 6. Gantungan (AR Outstanding)

```php
$hasGantungan = InvoiceOutstanding::where('retailer_code', $code)
    ->where('amount_due', '>', 0)
    ->exists();
```

| Check | Blocking? |
|-------|-----------|
| Tidak ada invoice jatuh tempo | ⚠️ Warning |

### 7. Deprecated SKU

```php
$deprecated = SkuReplacement::where('old_sku', $sku)
    ->where('status', 'active')
    ->first();
```

| Check | Blocking? |
|-------|-----------|
| SKU tidak di-discontinue | ⚠️ Warning (editable) |

### 8. One Retailer per SO

```php
$retailerCount = $soHead->details->pluck('retailer_code')->unique()->count();
$isValid = $retailerCount === 1;
```

| Check | Blocking? |
|-------|-----------|
| 1 SO = 1 retailer_code | ✅ YES |

## ALL-OR-NOTHING Logic

```
┌─────────────────────────────────────────────────────────────────┐
│                    STEP 1: VALIDATE ALL                        │
│                                                                 │
│   foreach ($selectedSoHeads as $so) {                         │
│       $errors = $this->validateBeforeSync($so);               │
│       if (!empty($errors)) {                                  │
│           $allErrors[] = $errors;                             │
│       }                                                        │
│   }                                                            │
│                                                                 │
│   IF (count($allErrors) > 0) {                                │
│       // Mark ALL as failed                                    │
│       foreach ($selectedSoHeads as $so) {                     │
│           $so->update(['sync_status' => 'FAILED']);           │
│       }                                                        │
│       return ['success' => false, 'errors' => $allErrors];    │
│   }                                                            │
├─────────────────────────────────────────────────────────────────┤
│                    STEP 2: SYNC ALL                            │
│                                                                 │
│   DB::connection('sqlsrv_tgu')->transaction(function() {      │
│       // Create Header                                         │
│       $header = OrdertakeSalesH::create([...]);               │
│                                                                 │
│       // Create Details per Business Unit                      │
│       foreach ($groupedByUnit as $unit => $items) {           │
│           $detail = OrdertakeSalesD::create([...]);           │
│                                                                 │
│           // Create Products                                   │
│           foreach ($items as $item) {                         │
│               OrdertakeProdD::create([                        │
│                   'order_prod_code' => $item->sku,            │
│                   'order_qty_pcs' => $item->quantity,         │
│                   'order_price' => $this->getPriceFromRcm(),  │
│               ]);                                              │
│           }                                                    │
│       }                                                        │
│   });                                                          │
│                                                                 │
│   // Mark ALL as synced                                        │
│   foreach ($selectedSoHeads as $so) {                         │
│       $so->update(['sync_status' => 'SYNCED']);               │
│   }                                                            │
└─────────────────────────────────────────────────────────────────┘
```

## Key Files

### Models

| File | Description |
|------|-------------|
| `app/Models/VendorSalesOrderH.php` | Staging header (MySQL) |
| `app/Models/VendorSalesOrderD.php` | Staging detail (MySQL) |
| `app/Models/SoHead.php` | Legacy staging (direct Excel) |
| `app/Models/SoDetail.php` | Legacy detail |
| `app/Models/SqlServer/DomeLuciaImportDraftH.php` | Lucia draft header (SQL Server) ⭐ NEW |
| `app/Models/SqlServer/DomeLuciaImportDraftD.php` | Lucia draft detail (SQL Server) ⭐ NEW |
| `app/Models/SqlServer/OrdertakeSalesH.php` | RCM header |
| `app/Models/SqlServer/OrdertakeSalesD.php` | RCM detail |
| `app/Models/SqlServer/OrdertakeProdD.php` | RCM product |

### Services

| File | Description |
|------|-------------|
| `app/Services/SoSyncService.php` | Main sync service (MySQL → RCM) |
| `app/Services/VendorSoValidationService.php` | Validation logic (MySQL) |
| `app/Services/LuciaDraftImportService.php` | Lucia import service (SQL Server) ⭐ NEW |
| `app/Services/LuciaDraftValidationService.php` | Lucia validation service ⭐ NEW |
| `app/Services/StockCheckService.php` | Stock checking |

### Importers

| File | Description |
|------|-------------|
| `app/Filament/Imports/VendorSalesOrderHImporter.php` | Header importer |
| `app/Filament/Imports/VendorSalesOrderDImporter.php` | Detail importer |
| `app/Filament/Imports/SoHeadImporter.php` | Legacy importer |

## Service Methods

### `SoSyncService`

```php
// Main sync method (ALL-OR-NOTHING)
public function syncToRcmWithDetails(
    array $soHeadIds,
    string $forcedAreaCode,
    ?string $businessUnit = null
): array
// Returns: ['success' => true/false, 'synced' => [...], 'errors' => [...]]

// Validate single SO before sync
public function validateBeforeSync(
    SoHead $soHead,
    ?Collection $allRowsInSo = null
): array
// Returns: array of error messages (empty if valid)

// Legacy sync methods
public function syncMultiple(array $ids, ?string $areaCode): array
public function syncToRcm(SoHead $soHead): array

// Credit check
protected function getRetailerCreditInfo(string $retailerCode): array
// Returns: ['credit_limit' => X, 'used_credit' => Y, 'available_limit' => Z]
```

### `VendorSoValidationService`

```php
// Full validation
public function validateSo(VendorSalesOrderH $so): ValidationResult

// Stock check
public function checkStock(array $skuList): array

// SKU validation
public function validateSkus(array $skuList): array

// Credit check
public function checkCreditLimit(string $retailerCode, float $orderValue): CreditCheckResult
```

### `LuciaDraftValidationService` ⭐ NEW

Validasi untuk SO yang diimport langsung ke SQL Server.

```php
// Validate single draft
public function validateSingle(DomeLuciaImportDraftH $draft): array
// Returns: ['success' => bool, 'errors' => array, 'warnings' => array, 'updates' => array]

// Validate batch by IDs
public function validateBatch(array $ids): array

// Validate by import batch
public function validateByBatch(string $importBatch): array

// Validate by user
public function validateByUser(int $userId): array

// Get validation summary
public function getValidationSummary(string $importBatch): array
// Returns: [
//   'total' => int,
//   'validated' => int,
//   'retailer_valid' => int,
//   'sku_valid' => int,
//   'duplicates' => int,
//   'with_gantungan' => int,
//   'ready_to_sync' => int,
// ]
```

**Validasi yang dilakukan:**

| Method | Check | Table Reference |
|--------|-------|-----------------|
| `validateRetailer()` | Kode toko valid | `tgu_ms_retailer` |
| `validateDuplicateSO()` | SO tidak duplikat | `TGU_tr_ordertake_sales_h` |
| `validateGantungan()` | AR outstanding | `tgu_tr_invoice_h_import` LEFT JOIN `TGU_tr_invoice_d_driver` |
| `validateSkuAndStock()` | SKU + stok | `tgu_ms_product_Business`, `temp_stock_sku` |
| `validateMinimumOrder()` | Net value >= 55rb | - |

## Filament Actions

### Header Actions (List Page)

| Action | Description |
|--------|-------------|
| **Import Header + Detail CSV** | Upload H+D files together |
| **Import Header CSV Only** | Import header saja |
| **Validasi Lengkap** | Run full validation on all pending |
| **Generate Invoice** | Generate invoice staging from valid SOs |
| **Delete All** | Bulk delete user's data |

### Record Actions (Per Row)

| Action | Visible When | Description |
|--------|--------------|-------------|
| **View** | Always | Lihat detail SO |
| **Edit SKU** | `is_deprecated_sku = true` | Ganti SKU deprecated |
| **Validate** | `sync_status = PENDING` | Run validation |
| **Sync** | All valid | Sync ke RCM |

### Bulk Actions

| Action | Description |
|--------|-------------|
| **Validate Selected** | Bulk validate |
| **Sync Selected** | Bulk sync (ALL-OR-NOTHING) |
| **Delete** | Bulk delete |

## Status Workflow

```
                    ┌─────────────────────────────────────────┐
                    │            IMPORT                       │
                    │                                         │
                    │  sync_status: PENDING                   │
                    │  invoice_status: PENDING                │
                    │  approval_status: PENDING               │
                    └────────────────┬────────────────────────┘
                                     │
                                     ▼
                    ┌─────────────────────────────────────────┐
                    │           VALIDATE                      │
                    │                                         │
                    │  Check: SKU, Stock, MinOrder, etc.      │
                    └────────────────┬────────────────────────┘
                                     │
                    ┌────────────────┴────────────────┐
                    │                                 │
              ALL VALID                         SOME INVALID
                    │                                 │
                    ▼                                 ▼
         ┌──────────────────┐            ┌──────────────────┐
         │  Generate Invoice│            │  sync_status:    │
         │  Staging         │            │    FAILED        │
         │                  │            │                  │
         │  invoice_status: │            │  (fix errors,    │
         │    GENERATED     │            │   re-validate)   │
         └────────┬─────────┘            └──────────────────┘
                  │
                  ▼
         ┌──────────────────┐
         │   SYNC TO RCM    │
         │                  │
         │  sync_status:    │
         │    SYNCED        │
         │                  │
         │  synced_at: now  │
         └────────┬─────────┘
                  │
                  ▼
         ┌──────────────────┐
         │  APPROVAL DI RCM │
         │  (bukan DOME)    │
         │                  │
         │  approval_status:│
         │  APPROVED/       │
         │  REJECTED        │
         └──────────────────┘
```

## Dual Stock System (Legacy)

Untuk flow lama (`so_heads`), ada dual source stock:

```php
// Two business unit sources
$units = ['Heinz', 'Heinz Project'];

// Query pattern
$stock = MutasiRak::where('prod_code', $sku)
    ->where('unit_bisnis', $preferredUnit)
    ->sum('qty');
```

| Unit Bisnis | Description |
|-------------|-------------|
| `Heinz` | Main stock |
| `Heinz Project` | Project allocation |

## Error Messages

| Error | Cause | Solution |
|-------|-------|----------|
| `SKU belum divalidasi` | `is_sku_valid = false` | Cek master SKU |
| `Stok tidak mencukupi` | `available_stock < order_qty` | Kurangi qty atau tunggu stock |
| `SO sudah pernah dikirim` | SO ada di ordertake | Data protected |
| `Minimal Rp 55.000` | Total SO < 55000 | Tambah item |
| `Melebihi credit limit` | SO > available credit | Approval atau kurangi |
| `SO harus 1 retailer` | Multiple retailer per SO | Split SO |
| `Retailer tidak valid` | Code tidak ada di RCM | Cek master retailer |

## RCM Price Integration

Saat sync, harga diambil dari RCM:

```php
$price = ProductPrice::where('SKU_code', $sku)
    ->where('Branch', $areaCode)
    ->value('Price_pcs');
```

PPN 11% di-apply:
```php
$ppnValue = $lineValue * 0.11;
$totalAfterPpn = $lineValue + $ppnValue;
```

## Related Documentation

- [Workflow Index](../../../.github/instructions/workflow-index.instructions.md)
- [Workflow SO](../../../.github/instructions/workflow-so.instructions.md)
- [Services Guide](../../../.github/instructions/services.instructions.md)
- [Database Schema](../../database-schema.md) ← includes Lucia Draft tables

---

**Author:** AI Documentation  
**Last Updated:** April 2026
