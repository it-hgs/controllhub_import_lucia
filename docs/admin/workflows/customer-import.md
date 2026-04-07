# Customer Import Flow Documentation

## Overview

Fitur **Customer Import** memungkinkan import data customer/retailer dari CSV ke database staging (`customer_imports`), lalu setelah approval akan di-sync ke SQL Server RCM (`tgu_ms_retailer`).

**Karakteristik:**
- ✅ **Format Validation FIRST** - Cek format CSV sebelum import
- ✅ Approval required sebelum sync
- ✅ Deteksi perubahan vs data existing di RCM
- ✅ Audit trail lengkap

## Step-by-Step User Guide

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                       TAHAPAN IMPORT CUSTOMER                               │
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
        └── Upload file customer CSV

STEP 2: Validasi Data (Otomatis)
        │
        ├── Validasi format data
        ├── Bandingkan dengan data RCM existing
        └── Deteksi perubahan

STEP 3: Review & Approval
        │
        ├── Admin review data yang berubah
        ├── Approve → Lanjut sync
        └── Reject → Batalkan dengan reason

STEP 4: Sync ke RCM
        │
        └── CustomerSyncService → tgu_ms_retailer (SQL Server)
```

## Flow Diagram (Technical)

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                           CUSTOMER IMPORT FLOW                              │
└─────────────────────────────────────────────────────────────────────────────┘

    ┌─────────┐    Filament Import    ┌──────────────────┐
    │   CSV   │ ──────────────────────▶│  customer_imports│  (MySQL Staging)
    └─────────┘                        │  status: pending │
                                       └────────┬─────────┘
                                                │
                              ┌─────────────────┼─────────────────┐
                              ▼                 ▼                 ▼
                     ┌──────────────┐  ┌──────────────┐  ┌──────────────┐
                     │   VALIDATE   │  │   COMPARE    │  │   DETECT     │
                     │   CSV Data   │  │   with RCM   │  │   Changes    │
                     └──────┬───────┘  └──────┬───────┘  └──────┬───────┘
                            │                 │                 │
                            └─────────────────┼─────────────────┘
                                              ▼
                                    ┌──────────────────┐
                                    │ status: validated│
                                    │ retailer_exists  │
                                    │ changes_detected │
                                    └────────┬─────────┘
                                             │
                           ┌─────────────────┴─────────────────┐
                           ▼                                   ▼
                  ┌─────────────────┐                 ┌─────────────────┐
                  │     APPROVE     │                 │     REJECT      │
                  │  (Admin Action) │                 │ (dengan reason) │
                  └────────┬────────┘                 └────────┬────────┘
                           │                                   │
                           ▼                                   ▼
              ┌────────────────────────┐           ┌─────────────────────┐
              │  CustomerSyncService   │           │ status: rejected    │
              │  syncToSqlServer()     │           │ rejection_reason    │
              └───────────┬────────────┘           └─────────────────────┘
                          │
              ┌───────────┴───────────┐
              ▼                       ▼
    ┌──────────────────┐    ┌──────────────────┐
    │ tgu_ms_retailer  │    │customer_sync_logs│
    │   (SQL Server)   │    │    (MySQL)       │
    │   INSERT/UPDATE  │    │   Audit Trail    │
    └──────────────────┘    └──────────────────┘
              │
              ▼
    ┌──────────────────┐
    │  status: synced  │
    │  synced_at       │
    │  synced_by       │
    └──────────────────┘
```

## Database Tables

### 1. `customer_imports` (MySQL - Staging Table)

**Purpose:** Temporary staging untuk data import sebelum di-sync ke RCM.

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `import_batch_id` | varchar(100) | Batch ID (e.g., `CSV-20260407-143000-ABCD`) |
| `source` | varchar(50) | Source: `lucia`, `manual`, `csv`, `external` |
| **Basic Info** | | |
| `retailer_code` | varchar(100) | **Matching key** dengan `tgu_ms_retailer.code` |
| `business_name` | varchar(255) | Nama toko/bisnis |
| `sales_attribute` | varchar(100) | `Cash` atau `Credit` |
| `latitude` | decimal(10,8) | GPS latitude |
| `longitude` | decimal(11,8) | GPS longitude |
| `credit_limit` | decimal(18,2) | Limit kredit |
| `telephone` | varchar(50) | No. telepon |
| `mobile` | varchar(50) | No. HP |
| `email` | varchar(255) | Email |
| `fax` | varchar(50) | No. fax |
| `contact_person` | varchar(255) | Nama kontak |
| **Primary Address** | | |
| `address_line1` | varchar(255) | Alamat baris 1 |
| `address_line2` | varchar(255) | Alamat baris 2 |
| `address_line3` | varchar(255) | Alamat baris 3 |
| `city` | varchar(100) | Kota |
| `postcode` | varchar(20) | Kode pos |
| `state` | varchar(100) | Provinsi |
| `district` | varchar(100) | Kabupaten |
| `sub_district` | varchar(100) | Kecamatan |
| `village` | varchar(100) | Kelurahan |
| `country` | varchar(100) | Negara (default: Indonesia) |
| **Secondary Address (Address 2)** | | |
| `retailer_address_address_line1_2` | varchar(255) | Alamat alternatif |
| `retailer_address_city_2` | varchar(100) | Kota alternatif |
| ... | | (dan field address_2 lainnya) |
| **Tax Information** | | |
| `company_tax_identifier` | varchar(100) | NPWP Perusahaan |
| `retailer_tax_identifier` | varchar(100) | NPWP Toko |
| `tax_registration_date` | date | Tanggal registrasi pajak |
| `tax_name` | varchar(255) | Nama pajak |
| `customer_tax_name` | varchar(255) | Nama pajak customer |
| `customer_tax_address_line1` | varchar(255) | Alamat pajak |
| ... | | (dan field tax lainnya) |
| **Additional Info** | | |
| `Branch` | varchar(100) | Kode cabang |
| `special_retail` | boolean | Special retail flag |
| `sales_area` | varchar(100) | Area sales |
| `status` | varchar(50) | Status di sistem sumber |
| **Matching & Comparison** | | |
| `retailer_exists` | boolean | `true` jika retailer_code ada di RCM |
| `changes_detected` | json | Array field yang berubah |
| `original_values` | json | Nilai original dari RCM |
| `changes_count` | int | Jumlah field yang berubah |
| **Workflow Status** | | |
| `import_status` | enum | `pending`, `validated`, `approved`, `rejected`, `synced` |
| `validation_errors` | json | Error validasi |
| `approved_by` | foreignId | User yang approve |
| `approved_at` | timestamp | Waktu approve |
| `rejection_reason` | text | Alasan reject |
| `synced_at` | timestamp | Waktu sync ke RCM |
| `synced_by` | foreignId | User yang sync |

### 2. `customers` (MySQL - Master Local)

**Purpose:** Master customer lokal (optional, belum digunakan penuh).

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `retailer_code` | varchar(100) | Unique, matching key |
| `name` | varchar(255) | Nama customer |
| `address` | text | Alamat |
| `city` | varchar(100) | Kota |
| `province` | varchar(100) | Provinsi |
| `postal_code` | varchar(10) | Kode pos |
| `phone` | varchar(50) | Telepon |
| `mobile` | varchar(50) | HP |
| `email` | varchar(255) | Email |
| `pic_name` | varchar(255) | Contact person |
| `latitude` | decimal(10,8) | GPS |
| `longitude` | decimal(11,8) | GPS |
| `credit_limit` | decimal(18,2) | Limit kredit |
| `store_type` | varchar(50) | `cash` atau `credit` |
| `customer_type` | varchar(50) | `retail`, `wholesale`, `distributor` |
| `tax_id` | varchar(50) | NPWP |
| `is_active` | boolean | Status aktif |
| `source` | varchar(50) | Sumber data |
| `synced_at` | timestamp | Waktu sync |
| `sync_status` | varchar(50) | Status sync |

### 3. `customer_sync_logs` (MySQL - Audit Trail)

**Purpose:** Log semua perubahan data customer.

| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `customer_id` | foreignId | Reference ke customers |
| `import_id` | foreignId | Reference ke customer_imports |
| `action` | enum | `created`, `updated`, `verified`, `archived` |
| `source` | varchar(50) | Sumber perubahan |
| `field_name` | varchar(100) | Nama field yang berubah |
| `old_value` | text | Nilai lama |
| `new_value` | text | Nilai baru |
| `changed_by` | foreignId | User yang melakukan |
| `ip_address` | varchar(45) | IP address |
| `user_agent` | text | Browser info |
| `notes` | text | Catatan |
| `created_at` | timestamp | Waktu log |

### 4. `tgu_ms_retailer` (SQL Server RCM - Target)

**Purpose:** Master retailer di sistem RCM (read/write via sync).

> ⚠️ **Tabel ini berada di SQL Server RCM, bukan MySQL lokal.**

| Key Column | Description |
|------------|-------------|
| `code` | **Matching key** dengan `customer_imports.retailer_code` |
| `business_name` | Nama toko |
| `sales_attribute` | Cash/Credit |
| `latitude`, `longitude` | GPS |
| ... | (dan field lainnya yang di-sync) |

## Key Files

### Models

| File | Description |
|------|-------------|
| `app/Models/CustomerImport.php` | Model staging import |
| `app/Models/Customer.php` | Model master customer lokal |
| `app/Models/CustomerSyncLog.php` | Model audit log |
| `app/Models/SqlServer/Retailer.php` | Model tgu_ms_retailer (SQL Server) |

### Services

| File | Description |
|------|-------------|
| `app/Services/CustomerImportService.php` | Business logic: parse CSV, validate, approve, sync |
| `app/Services/CustomerSyncService.php` | Sync ke master customers + create audit logs |

### Filament Resources

| File | Description |
|------|-------------|
| `app/Filament/Resources/CustomerImports/CustomerImportResource.php` | Resource definition |
| `app/Filament/Imports/CustomerImportImporter.php` | CSV importer (Filament Import Action) |
| `app/Filament/Resources/CustomerImports/Tables/CustomerImportsTable.php` | Table columns, filters, actions |
| `app/Filament/Resources/CustomerImports/Pages/ListCustomerImports.php` | List page |
| `app/Filament/Resources/CustomerImports/Pages/UploadCustomerImport.php` | Manual upload page |
| `app/Filament/Resources/CustomerImports/Pages/ViewCustomerImport.php` | Detail view |

## Import Status Flow

```
pending ──▶ validated ──┬──▶ approved ──▶ synced
                        │
                        └──▶ rejected
```

| Status | Description | Next Actions |
|--------|-------------|--------------|
| `pending` | Baru import, belum divalidasi | Validate |
| `validated` | Sudah dicek ke RCM, siap approve | Approve / Reject |
| `approved` | Disetujui, siap sync | Sync to RCM |
| `synced` | Sudah tersinkron ke RCM | - |
| `rejected` | Ditolak dengan alasan | - |

## CSV Format

### Required Columns

| Column | Description | Example |
|--------|-------------|---------|
| `retailer_code` atau `code` | Kode retailer (matching key) | `991393` |
| `business_name` atau `sign_name` | Nama toko | `ERNA PGF-F` |

### Optional Columns

| Column | Description |
|--------|-------------|
| `sales_attribute` | Cash / Credit |
| `telephone`, `mobile`, `email`, `fax` | Kontak |
| `contact_person` | PIC |
| `address_line1`, `address_line2`, `address_line3` | Alamat |
| `city`, `state`, `district`, `sub_district`, `village`, `postcode` | Wilayah |
| `latitude`, `longitude` | Koordinat GPS |
| `credit_limit` | Limit kredit |
| `company_tax_identifier`, `retailer_tax_identifier` | NPWP |
| `Branch` | Kode cabang |
| `special_retail` | Flag special |

### Column Mapping (Aliases)

Importer mendukung berbagai nama kolom:

```php
// retailer_code bisa:
'code', 'retailer_code', 'retailercode', 'kode_retailer', 'customer_code', 'outlet_code', 'toko_id'

// business_name bisa:
'business_name', 'nama_toko', 'store_name', 'outlet_name', 'sign_name'

// latitude bisa:
'latitude', 'lat', 'koordinat_lat'
```

## Actions di UI

### Header Actions (List Page)

| Action | Description |
|--------|-------------|
| **Import CSV** | Buka modal Filament Import |
| **Upload Page** | Halaman upload manual dengan preview |

### Record Actions (Per Row)

| Action | Visible When | Description |
|--------|--------------|-------------|
| **View** | Always | Lihat detail |
| **Approve** | `pending` / `validated` | Approve & sync ke RCM |
| **Reject** | `pending` / `validated` | Tolak dengan alasan |

### Bulk Actions

| Action | Description |
|--------|-------------|
| **Approve Selected** | Bulk approve & sync |
| **Reject Selected** | Bulk reject dengan alasan |
| **Delete** | Hapus records |

## Validation Rules

### On Import (CSV)

```php
'retailer_code' => ['required', 'string', 'max:50']
'business_name' => ['required', 'string', 'max:255']
'latitude' => ['nullable', 'numeric', 'between:-90,90']
'longitude' => ['nullable', 'numeric', 'between:-180,180']
'credit_limit' => ['nullable', 'numeric', 'min:0']
'email' => ['nullable', 'email', 'max:255']
```

### On Approve (Business Rules)

| Rule | Error Message |
|------|---------------|
| Retailer sudah ada di RCM | "Retailer sudah ada" |
| Nama kosong | "Nama tidak boleh kosong" |
| Sales attribute invalid | "Attribute tidak valid (Cash/Credit)" |

## Code Examples

### Import CSV (Manual)

```php
$service = app(CustomerImportService::class);

$result = $service->parseAndStage(
    filePath: '/path/to/customers.csv',
    source: 'csv',
    userId: auth()->id()
);

// Result: ['batch_id' => 'CSV-20260407-...', 'total' => 100, 'new' => 30, 'updates' => 70]
```

### Validate Batch

```php
$service = app(CustomerImportService::class);

$result = $service->validateBatch($batchId);

// Result: ['valid' => 95, 'invalid' => 5, 'errors' => [...]]
```

### Approve Single

```php
$service = app(CustomerImportService::class);

$service->approveAndSync($importId, auth()->id());
```

### Bulk Approve

```php
$service = app(CustomerImportService::class);

$result = $service->bulkApproveAndSync($importIds, auth()->id());

// Result: ['success' => 90, 'failed' => 10, 'errors' => [...]]
```

### Reject

```php
$service = app(CustomerImportService::class);

$service->rejectImport($importId, auth()->id(), 'Data tidak valid');
```

## Change Detection

Saat import, sistem akan:

1. Cek apakah `retailer_code` ada di `tgu_ms_retailer`
2. Jika ada, compare semua field dan simpan perubahan di `changes_detected`
3. Simpan nilai original di `original_values`

```php
// changes_detected example:
[
    'business_name' => ['old' => 'TOKO ABC', 'new' => 'TOKO ABC JAYA'],
    'mobile' => ['old' => null, 'new' => '081234567890'],
]

// original_values example:
{
    "business_name": "TOKO ABC",
    "mobile": null,
    "address_line1": "Jl. Raya No. 1"
}
```

## Related Documentation

- [Workflow Index](.github/instructions/workflow-index.instructions.md)
- [Workflow Customer](.github/instructions/workflow-customer.instructions.md)
- [Services Guide](.github/instructions/services.instructions.md)
- [SQL Server Models](.github/instructions/sqlserver.instructions.md)

---

**Author:** AI Documentation  
**Last Updated:** April 2026
