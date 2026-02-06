# Dokumentasi Alur Sistem Import Vendor ke RCM

## Daftar Isi
1. [Overview Sistem](#overview-sistem)
2. [Diagram Alur](#diagram-alur)
3. [Tahap 1: Import CSV Vendor](#tahap-1-import-csv-vendor)
4. [Tahap 2: Validasi Data](#tahap-2-validasi-data)
5. [Tahap 3: Generate Invoice Staging](#tahap-3-generate-invoice-staging)
6. [Tahap 4: Sync dengan Invoice Compare](#tahap-4-sync-dengan-invoice-compare)
7. [Tahap 5: Approval](#tahap-5-approval)
8. [Tahap 6: Kirim ke SQL Server RCM](#tahap-6-kirim-ke-sql-server-rcm)
9. [Tahap 7: Export CSV untuk Vendor](#tahap-7-export-csv-untuk-vendor)
10. [Status dan Field Tracking](#status-dan-field-tracking)
11. [Tabel Database](#tabel-database)
12. [Troubleshooting](#troubleshooting)

---

## Overview Sistem

Sistem ini mengelola alur data Sales Order dari **Vendor (Heinz)** sampai terkirim ke **SQL Server RCM**. 

### Komponen Utama:
- **VendorSalesOrderH/D**: Data asli dari CSV vendor
- **InvoiceStagingH/D**: Data staging/gantungan yang siap dikirim
- **InvoiceCompareH/D**: Data perbandingan dari vendor (final)
- **SQL Server RCM**: Database tujuan akhir (tgu_tr_invoice_h_import / tgu_tr_invoice_d_import)

### Koneksi Database:
| Koneksi | Tujuan |
|---------|--------|
| `mysql` (default) | Database lokal DOME |
| `sqlsrv_tgu` | SQL Server RCM untuk kirim data |

---

## Diagram Alur

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                           VENDOR (HEINZ)                                     │
│                                                                              │
│   dome476_salesorders_*.csv (H)    dome476_salesorder_items_*.csv (D)       │
└─────────────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  TAHAP 1: IMPORT CSV                                                         │
│                                                                              │
│  VendorSalesOrderHImporter.php    VendorSalesOrderDImporter.php             │
│  - Parse CSV (delimiter: ; atau ,)                                          │
│  - Parse tanggal format DD/MM/YYYY                                          │
│  - Simpan ke VendorSalesOrderH/D                                            │
└─────────────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  TAHAP 2: VALIDASI                                                           │
│                                                                              │
│  VendorSoValidationService.php                                              │
│  ✓ is_retailer_valid    - Kode toko ada di RCM                              │
│  ✓ is_sku_valid         - SKU ada di RCM                                    │
│  ✓ is_stock_sufficient  - Stock mencukupi                                   │
│  ✓ is_business_name_valid - Nama toko cocok                                 │
│  ✓ has_gantungan        - Toko punya hutang                                 │
└─────────────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  TAHAP 3: GENERATE INVOICE STAGING                                           │
│                                                                              │
│  InvoiceGeneratorService.php                                                │
│  - Generate nomor invoice (INV-YYYYMM-XXXXX)                                │
│  - Copy data vendor ke InvoiceStagingH/D                                    │
│  - Status: draft                                                            │
└─────────────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  TAHAP 4: SYNC DENGAN INVOICE COMPARE                                        │
│                                                                              │
│  Import: dome477_invoices_*.csv (H) + dome477_invoice_items_*.csv (D)       │
│  InvoiceSyncService.php                                                     │
│  - Bandingkan qty, harga, SKU                                               │
│  - Catat perubahan di sync_changes_log                                      │
│  - Update staging dengan data compare                                       │
│  - Status: ready                                                            │
└─────────────────────────────────────────────────────────────────────────────┘
                                    │
                                    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│  TAHAP 5: APPROVAL                                                           │
│                                                                              │
│  - Review perubahan di UI                                                   │
│  - Approve untuk kirim                                                      │
│  - approved_for_sending = true                                              │
│  - Status: approved                                                         │
└─────────────────────────────────────────────────────────────────────────────┘
                                    │
                    ┌───────────────┴───────────────┐
                    ▼                               ▼
┌───────────────────────────────┐   ┌───────────────────────────────────────┐
│  TAHAP 6: KIRIM KE RCM        │   │  TAHAP 7: EXPORT CSV                  │
│                               │   │                                       │
│  InvoiceRcmSyncService.php    │   │  StagingExportService.php             │
│  - Insert ke SQL Server       │   │  - Generate Export_Staging_H_*.csv    │
│  - tgu_tr_invoice_h_import    │   │  - Generate Export_Staging_D_*.csv    │
│  - tgu_tr_invoice_d_import    │   │  - Download sebagai ZIP               │
│  - Status: sent               │   │                                       │
└───────────────────────────────┘   └───────────────────────────────────────┘
```

---

## Tahap 1: Import CSV Vendor

### File CSV dari Vendor

| File | Tabel Tujuan | Keterangan |
|------|--------------|------------|
| `dome476_salesorders_*.csv` | `vendor_sales_order_h` | Header Sales Order |
| `dome476_salesorder_items_*.csv` | `vendor_sales_order_d` | Detail/Item Sales Order |

### Format CSV Header (H)

```csv
site_code;sales_order_number;type;auxiliary_number;company_code;customer_purchase_order_number;van_eod_number;cashbill_number;retailer_code;sales_representative_code;date;terms;remarks;billing_retailer_code;invoice_discount;line_count;net_value;status;last_updated_at
SUNTER;SO/STR/20/241114-HH;1;476STR-06ORD-13033;TGU-STR;;;;STR-06000156;STR-06;05/01/2026;12;;STR-06000156;0;10;348670;Closed;07/01/2026 20.35
```

### Format CSV Detail (D)

```csv
site_code;sales_order_number;type;line_number;stock_keeping_unit;unit_quantity;unit;eaches_quantity;unit_price;gross_value;discount_percentage;line_net_value;last_updated_at
SUNTER;SO/STR/20/241114-HH;SD;1;100234;10;CTN;10;6790.000;67900.000;0;75369.000;07/01/2026 20.35
```

### Importer Files

| File | Fungsi |
|------|--------|
| `app/Filament/Imports/VendorSalesOrderHImporter.php` | Import header |
| `app/Filament/Imports/VendorSalesOrderDImporter.php` | Import detail |

### Catatan Penting:
- **Delimiter**: Mendukung `;` (semicolon) dan `,` (comma)
- **Format Tanggal**: DD/MM/YYYY atau DD/MM/YYYY HH.mm
- **Pilih Area**: Wajib pilih area gudang saat import (rec_areacode)

---

## Tahap 2: Validasi Data

### Service: `VendorSoValidationService.php`

### Field Validasi di VendorSalesOrderH

| Field | Tipe | Keterangan |
|-------|------|------------|
| `is_retailer_valid` | boolean | Kode retailer ada di RCM |
| `is_sku_valid` | boolean | Semua SKU valid |
| `is_stock_valid` | boolean | Stock tersedia |
| `is_stock_sufficient` | boolean | Stock mencukupi untuk qty order |
| `is_business_name_valid` | boolean | Nama toko cocok dengan RCM |
| `has_gantungan` | boolean | Toko punya invoice belum lunas |
| `valid_sku_count` | int | Jumlah SKU valid |
| `invalid_sku_count` | int | Jumlah SKU tidak valid |
| `validation_message` | text | Pesan error validasi |
| `validated_at` | datetime | Waktu validasi |

### Validasi di Detail (VendorSalesOrderD)

| Field | Tipe | Keterangan |
|-------|------|------------|
| `is_sku_valid` | boolean | SKU ada di RCM |
| `available_stock` | decimal | Stock yang tersedia |
| `rcm_sku_name` | string | Nama produk dari RCM |

---

## Tahap 3: Generate Invoice Staging

### Service: `InvoiceGeneratorService.php`

### Proses:
1. Generate nomor invoice: `INV-YYYYMM-XXXXX`
2. Copy data dari VendorSalesOrderH ke InvoiceStagingH
3. Copy data dari VendorSalesOrderD ke InvoiceStagingD
4. Set status = `draft`
5. Update VendorSalesOrderH.invoice_status = `GENERATED`

### Mapping Field

| Vendor Field | Staging Field |
|--------------|---------------|
| `sales_order_number` | `sales_order_number` |
| `retailer_code` | `retailer_code` |
| `retailer_name` | `business_name` |
| `order_date` | `header_order_date` |
| `net_value` | `net_value` |
| `vendor_status` | `vendor_status` |
| - | `invoice_number` (generated) |
| - | `invoice_date` (generated) |

---

## Tahap 4: Sync dengan Invoice Compare

### CSV Compare dari Vendor

| File | Tabel Tujuan |
|------|--------------|
| `dome477_invoices_*.csv` | `invoice_compare_h` |
| `dome477_invoice_items_*.csv` | `invoice_compare_d` |

### Service: `InvoiceSyncService.php`

### Proses Sync:
1. Match staging dengan compare berdasarkan `sales_order_number`
2. Bandingkan setiap field:
   - Qty (unit_quantity)
   - Harga (unit_price, net_value)
   - SKU baru/hapus
3. Catat perubahan di `sync_changes_log` (JSON)
4. Update staging dengan data final dari compare
5. Set `synced_with_compare = true`
6. Set status = `ready`

### Contoh sync_changes_log:
```json
{
  "header": {
    "net_value": {"old": "272759.000", "new": "348670.00"}
  },
  "details": [
    {"action": "add", "line_number": 8, "sku": "190067", "quantity": 10},
    {"action": "update", "line_number": 1, "changes": {"qty": {"old": 5, "new": 10}}}
  ]
}
```

---

## Tahap 5: Approval

### Proses:
1. User review data di halaman Staging
2. Lihat perubahan dari sync_changes_log
3. Klik tombol "Approve untuk Kirim"
4. Set:
   - `approved_for_sending = true`
   - `approved_at = now()`
   - `approved_by = user_name`
   - `status = approved`

### Kondisi Bisa Dikirim:
- ✅ `approved_for_sending = true`
- ✅ `invoice_number` tidak null
- ✅ `status != sent`

---

## Tahap 6: Kirim ke SQL Server RCM

### Service: `InvoiceRcmSyncService.php`

### Koneksi: `sqlsrv_tgu`

### Tabel Tujuan:

| Tabel | Keterangan |
|-------|------------|
| `tgu_tr_invoice_h_import` | Header invoice |
| `tgu_tr_invoice_d_import` | Detail invoice |

### Mapping ke SQL Server (Header)

| Staging Field | SQL Server Field |
|---------------|------------------|
| `invoice_number` | `invoice_number` |
| `invoice_date` | `invoice_date` |
| `retailer_code` | `retailer_code` |
| `business_name` | `retailer_name` |
| `net_value` | `total` |
| `ppn_value` | `ppn` |
| `rec_areacode` | `area_code` |
| `rec_comcode` | `company_code` |
| - | `Distributor` = 'PT Heinz ABC Indonesia' |
| - | `Dispatch_to` = 'NONE' |
| - | `Kulier` = 'NONE' |

### Mapping ke SQL Server (Detail)

| Staging Field | SQL Server Field |
|---------------|------------------|
| `invoice_number` | `inv_invoice_number` |
| `line_number` | `line_number` |
| `distributor_stock_keeping_unit` | `stock_keeping_unit` |
| `unit_quantity` | `unit_quantity` |
| `unit_price` | `unit_price` |
| `net_value` | `line_net_value` |

### Setelah Berhasil:
- Set `status = sent`
- Set `sent_at = now()`

---

## Tahap 7: Export CSV untuk Vendor

### Halaman: `/admin/export-gantungan`

### Service: `StagingExportService.php`

### Filter:
- **Tanggal Terkirim** (sent_at): Dari - Sampai
- **Status**: Semua, Draft, Ready, Approved, Sent, Error

### Output:

| File | Keterangan |
|------|------------|
| `Export_Staging_H_YYYY-MM-DD.csv` | Header |
| `Export_Staging_D_YYYY-MM-DD.csv` | Detail |
| `Export_Staging_YYYY-MM-DD.zip` | Keduanya dalam ZIP |

### Format Export (sama dengan format vendor):
- Delimiter: `,` (comma)
- Tanggal: DD/MM/YYYY HH.mm
- Decimal: x.xxx (dot separator)

---

## Status dan Field Tracking

### VendorSalesOrderH Status

| Field | Nilai | Keterangan |
|-------|-------|------------|
| `vendor_status` | Open, Closed, Rejected | Dari CSV vendor |
| `invoice_status` | PENDING → GENERATED | Status generate staging |
| `approval_status` | PENDING → APPROVED | Status approval internal |
| `sync_status` | PENDING → SYNCED | Status kirim ke RCM |

### InvoiceStagingH Status

| Status | Keterangan |
|--------|------------|
| `draft` | Baru dibuat dari generate |
| `ready` | Sudah sync dengan compare |
| `approved` | Sudah diapprove untuk kirim |
| `sent` | Sudah terkirim ke RCM |
| `error` | Gagal kirim |

### Flow Status

```
VendorSalesOrderH                    InvoiceStagingH
─────────────────                    ───────────────
invoice_status: PENDING
        │
        ▼ [Generate]
invoice_status: GENERATED ──────────► status: draft
                                           │
                                           ▼ [Sync Compare]
                                      status: ready
                                           │
                                           ▼ [Approve]
                                      status: approved
                                      approved_for_sending: true
                                           │
                                           ▼ [Kirim RCM]
                                      status: sent
                                      sent_at: timestamp
```

---

## Tabel Database

### Tabel Utama (MySQL)

| Tabel | Keterangan |
|-------|------------|
| `vendor_sales_order_h` | Header SO dari vendor |
| `vendor_sales_order_d` | Detail SO dari vendor |
| `invoice_staging_h` | Header staging (gantungan) |
| `invoice_staging_d` | Detail staging |
| `invoice_compare_h` | Header compare (final) |
| `invoice_compare_d` | Detail compare |

### Tabel Tujuan (SQL Server RCM)

| Tabel | Keterangan |
|-------|------------|
| `tgu_tr_invoice_h_import` | Header invoice terkirim |
| `tgu_tr_invoice_d_import` | Detail invoice terkirim |
| `TGU_tr_invoice_d_driver` | Data driver (untuk cek gantungan) |

---

## Troubleshooting

### 1. Import Gagal - Tanggal Salah

**Masalah**: Tanggal 07/01/2026 dibaca sebagai Juli bukan Januari

**Solusi**: Importer sudah diperbaiki untuk prioritas format DD/MM/YYYY

### 2. Data Tidak Muncul di Export

**Masalah**: Filter tanggal tidak cocok

**Solusi**: Filter sekarang menggunakan `sent_at` bukan `header_order_date`

### 3. Gagal Kirim ke RCM - Column Not Found

**Masalah**: Nama kolom tidak cocok dengan SQL Server

**Solusi**: Cek mapping di `InvoiceRcmSyncService.php`

### 4. Duplicate Key Error

**Masalah**: Invoice sudah ada di SQL Server

**Solusi**: Service sudah cek existing invoice sebelum insert

### 5. Qty 0 dari Vendor

**Masalah**: Vendor kirim item dengan qty 0

**Solusi**: Qty 0 tetap disimpan (tidak diubah jadi 1), bisa difilter di tab "⚠️ Qty 0"

---

## File-File Penting

### Importers
- `app/Filament/Imports/VendorSalesOrderHImporter.php`
- `app/Filament/Imports/VendorSalesOrderDImporter.php`
- `app/Filament/Imports/InvoiceCompareHImporter.php`
- `app/Filament/Imports/InvoiceCompareDImporter.php`

### Services
- `app/Services/VendorSoValidationService.php`
- `app/Services/InvoiceGeneratorService.php`
- `app/Services/InvoiceSyncService.php`
- `app/Services/InvoiceRcmSyncService.php`
- `app/Services/StagingExportService.php`

### Models
- `app/Models/VendorSalesOrderH.php`
- `app/Models/VendorSalesOrderD.php`
- `app/Models/InvoiceStagingH.php`
- `app/Models/InvoiceStagingD.php`
- `app/Models/InvoiceCompareH.php`
- `app/Models/InvoiceCompareD.php`

### Pages
- `app/Filament/Resources/SalesOrderHS/` - List & manage vendor SO
- `app/Filament/Resources/InvoiceStagingHS/` - List & manage staging
- `app/Filament/Pages/ExportGantungan.php` - Export to CSV

---

## Changelog

| Tanggal | Perubahan |
|---------|-----------|
| 2026-02-07 | Fix parsing tanggal DD/MM/YYYY di importer |
| 2026-02-07 | Tambah tab "✅ Aman Dikirim" di list SO |
| 2026-02-07 | Ubah filter export dari header_order_date ke sent_at |
| 2026-02-07 | Tambah fitur download ZIP (H + D) |
| 2026-02-07 | Qty 0 tidak lagi diubah jadi 1 |

---

*Dokumentasi ini dibuat pada 7 Februari 2026*
