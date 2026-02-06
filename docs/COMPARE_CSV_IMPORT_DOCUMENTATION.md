# Invoice Compare CSV Import Documentation

## Overview
Invoice Compare adalah data yang diimport dari CSV untuk dibandingkan dengan Invoice Staging (data dari vendor SO). Tujuannya adalah untuk validasi dan reconciliation antara data internal dengan data eksternal.

---

## Compare Header (H) CSV Structure

### File Format
- **Format**: CSV (Comma Separated Values)
- **Encoding**: UTF-8
- **Delimiter**: Comma (,)
- **Date Format**: MM/DD/YYYY or MM/DD/YYYY HH:MM

### CSV Columns (25 fields)

| Column Name | Type | Required | Description | Example |
|------------|------|----------|-------------|---------|
| `site_code` | String(50) | Yes | Kode site/lokasi | SUNTER |
| `invoice_number` | String(100) | Yes | Nomor invoice (Primary Key) | IN/STR/20/204386 |
| `sales_order_number` | String(100) | Yes | Nomor SO (Matching Key) | SO/STR/20/239970 |
| `type` | String(10) | No | Tipe transaksi | CS |
| `van_eod_number` | String(100) | No | Nomor EOD van | - |
| `cashbill_number` | String(100) | No | Nomor cashbill | - |
| `retailer_code` | String(50) | Yes | Kode retailer | OFFICE |
| `retailer_name` | String(255) | No | Nama retailer | OFFICE |
| `sales_representative_code` | String(50) | No | Kode sales representative | OFFICE |
| `invoice_date` | Date | Yes | Tanggal invoice | 12/22/2025 |
| `sales_order_date` | Date | No | Tanggal SO | 12/19/2025 |
| `delivered_date` | Date | No | Tanggal pengiriman | 12/22/2025 |
| `proof_of_delivery_date` | Date | No | Tanggal POD | - |
| `terms` | String(50) | No | Terms pembayaran | 0 |
| `remarks` | Text | No | Catatan/alamat | Alamat lengkap |
| `billing_retailer_code` | String(50) | No | Kode billing retailer | OFFICE |
| `billing_retailer_name` | String(255) | No | Nama billing retailer | OFFICE |
| `invoice_discount` | Decimal | No | Diskon invoice level | 0 |
| `invoice_discrepancy` | Decimal | No | Discrepancy amount | 0 |
| `promotional_discount` | Decimal | No | Diskon promosi | 0 |
| `line_count` | Integer | No | Jumlah item | 4 |
| `net_value` | Decimal | Yes | Total nilai bersih | 495176.79 |
| `remarks2` | Text | No | Catatan tambahan | - |
| `customer_purchase_order_number` | String(100) | No | Nomor PO customer | - |
| `last_updated_at` | DateTime | No | Timestamp update | 12/19/2025 22:15 |

### Sample Data (Header)
```csv
site_code,invoice_number,sales_order_number,type,van_eod_number,cashbill_number,retailer_code,retailer_name,sales_representative_code,invoice_date,sales_order_date,delivered_date,proof_of_delivery_date,terms,remarks,billing_retailer_code,billing_retailer_name,invoice_discount,invoice_discrepancy,promotional_discount,line_count,net_value,remarks2,customer_purchase_order_number,last_updated_at
SUNTER,IN/STR/20/204386,SO/STR/20/239970,CS,,,OFFICE,OFFICE,OFFICE,12/22/2025,12/19/2025,12/22/2025,,0,"Toko Ayyub jaya",OFFICE,OFFICE,0,0,0,4,495176.79,,,12/19/2025 22:15
```

---

## Compare Detail (D) CSV Structure

### File Format
- **Format**: CSV (Comma Separated Values)
- **Encoding**: UTF-8
- **Delimiter**: Comma (,)

### CSV Columns (13 fields)

| Column Name | Type | Required | Mapped To | Description | Example |
|------------|------|----------|-----------|-------------|---------|
| `site_code` | String(50) | Yes | - | Kode site/lokasi | SUNTER |
| `invoice_number` | String(100) | Yes | `invoice_number` | Nomor invoice (Foreign Key) | IN/STR/20/204386 |
| `type` | String(10) | No | - | Tipe line (SD=Sales Detail) | SD |
| `line_number` | Integer | Yes | `line_number` | Nomor urut item | 1 |
| `distributor_stock_keeping_unit` | String(50) | Yes | `distributor_stock_keeping_unit` | Kode SKU distributor | 101001 |
| `unit_quantity` | Integer | Yes | **`quantity`** | Jumlah dalam unit | 60 |
| `unit` | String(20) | Yes | **`unit_of_measure`** | Satuan (PC/CTN/BOX) | PC |
| `eaches_quantity` | Integer | No | - | Jumlah dalam eaches | 60 |
| `unit_price` | Decimal | Yes | `unit_price` | Harga per unit | 1114.87 |
| `gross_value` | Decimal | Yes | **`subtotal`** | Nilai kotor | 66892 |
| `discount_percentage` | String(20) | No | `discount_percentage` | Format diskon (0+2+0) | 0+2+0 |
| `net_value` | Decimal | Yes | `net_value` | Nilai bersih | 72765.12 |
| `last_updated_at` | DateTime | No | - | Timestamp update | 12/19/2025 22:15 |

### Sample Data (Detail)
```csv
site_code,invoice_number,type,line_number,distributor_stock_keeping_unit,unit_quantity,unit,eaches_quantity,unit_price,gross_value,discount_percentage,net_value,last_updated_at
SUNTER,IN/STR/20/204386,SD,1,101001,60,PC,60,1114.87,66892,0+2+0,72765.12,12/19/2025 22:15
SUNTER,IN/STR/20/204386,SD,2,150340,30,PC,30,5892.34,176770.27,0+2+0,192290.69,12/19/2025 22:15
SUNTER,IN/STR/20/204386,SD,3,150328,30,PC,30,5892.34,176770.27,0+2+0,192290.69,12/19/2025 22:15
SUNTER,IN/STR/20/204386,SD,4,150374,6,PC,6,5855.9,35135.4,0+3+0,37830.29,12/19/2025 22:15
```

---

## Field Mapping Notes

### Important Mappings
1. **`unit_quantity` → `quantity`**: CSV menggunakan `unit_quantity`, database menyimpan sebagai `quantity`
2. **`unit` → `unit_of_measure`**: CSV menggunakan `unit`, database menyimpan sebagai `unit_of_measure`
3. **`gross_value` → `subtotal`**: CSV menggunakan `gross_value`, database menyimpan sebagai `subtotal`

### Discount Format
Format diskon menggunakan pola: `X+Y+Z`
- X = Diskon 1 (%)
- Y = Diskon 2 (%)
- Z = Diskon 3 (%)

Contoh: `0+2+0` = Tidak ada diskon 1, diskon 2%, tidak ada diskon 3

---

## Database Tables

### invoice_compare_h
Menyimpan data header Compare CSV dengan kolom tambahan untuk matching:
- `is_matched` (boolean): Flag apakah sudah di-match dengan staging
- `has_discrepancy` (boolean): Flag apakah ada perbedaan
- `matched_staging_id` (integer): ID staging yang ter-match
- `discrepancy_notes` (text): Catatan perbedaan

### invoice_compare_d
Menyimpan data detail Compare CSV dengan kolom tambahan:
- `invoice_compare_h_id` (integer): Foreign key ke header
- `matched_staging_detail_id` (integer): ID staging detail yang ter-match
- `is_matched` (boolean): Flag matching
- `has_discrepancy` (boolean): Flag discrepancy
- `discrepancy_notes` (text): Catatan perbedaan

---

## Import Process

### 1. Import via UI
1. Buka menu **Invoice Compare Head**
2. Klik tombol **Import CSV**
3. Upload file:
   - **Header File**: Compare H.csv
   - **Detail File**: Compare D.csv
4. Klik **Import**

### 2. Import Service Logic
**InvoiceCompareImporterService** melakukan:
- Baca CSV dengan `fgetcsv()`
- Normalize headers (lowercase, trim)
- Map kolom CSV ke field database
- Insert/Update dengan transaction
- Update `retailer_name` di `vendor_sales_order_h` jika ada

### 3. Data Validation
- Invoice number harus unique per line number (detail)
- Sales order number harus ada (untuk matching)
- Net value harus numeric
- Date fields dinormalisasi ke format YYYY-MM-DD

---

## Matching & Reconciliation

### Matching Key
**`sales_order_number`** digunakan sebagai key untuk matching antara:
- `invoice_compare_h.sales_order_number`
- `vendor_sales_order_h.sales_order_number` (via `invoice_staging_h`)

### Reconciliation Process
1. Jalankan **Run Matching** di halaman Invoice Staging
2. Service `InvoiceReconciliationService` akan:
   - Loop semua staging headers
   - Cari compare berdasarkan `sales_order_number`
   - Compare 6 field header:
     - `retailer_code`
     - `sales_representative_code`
     - `terms`
     - `subtotal`
     - `tax`
     - `net_value` (tolerance ±1)
   - Compare 3 field detail per line:
     - SKU (`distributor_stock_keeping_unit`)
     - `quantity` (`unit_quantity`)
     - `net_value` (tolerance ±1)
   - Set flag `is_matched`, `has_discrepancy`
   - Generate `discrepancy_notes`

### Discrepancy Detection
- **Matched**: Semua field sama (tolerance ±1 untuk numeric)
- **Discrepancy**: Ada perbedaan kecil dalam field
- **Not Matched**: Data ditemukan tapi belum di-match
- **Not Found**: Sales Order tidak ada di Compare CSV

---

## UI Display

### Table View (Invoice Staging Head)
Kolom tambahan:
- **Compare**: Badge dengan 4 status
  - 🟢 Matched (hijau)
  - 🟡 Discrepancy (kuning)
  - 🔵 Not Matched (biru)
  - ⚪ Not Found (abu)
- **Differences**: Inline text menampilkan discrepancy notes

### Filter
Filter **Compare Status** dengan 4 opsi untuk grouping:
- Matched
- Has Discrepancy
- Not Matched Yet
- Not Found in Compare

### Modal Comparison
Side-by-side comparison dengan:
- **Kiri (Biru)**: Invoice Staging Data
- **Kanan (Hijau)**: Compare CSV Data
- Field berbeda highlighted merah dengan icon ⚠️
- Detail items scrollable
- Discrepancy summary di bawah

---

## Best Practices

1. **Before Import**:
   - Pastikan `sales_order_number` di CSV match dengan data staging
   - Cek format date (MM/DD/YYYY)
   - Validate numeric fields (tidak ada koma di angka)

2. **After Import**:
   - Cek jumlah records imported
   - Jalankan **Run Matching** segera
   - Review discrepancy jika ada

3. **Troubleshooting**:
   - Jika "Not Found": Cek `sales_order_number` di kedua tabel
   - Jika Quantity 0: Cek kolom `unit_quantity` di CSV
   - Jika SKU tidak muncul: Cek kolom `distributor_stock_keeping_unit`

---

## Technical Notes

### Service: InvoiceCompareImporterService
- Location: `app/Services/InvoiceCompareImporterService.php`
- Methods:
  - `importHeaderCsv(string $filePath)`
  - `importDetailCsv(string $filePath)`
- Transaction: Yes (rollback on error)
- Logging: Yes (Log::error on failure)

### Service: InvoiceReconciliationService
- Location: `app/Services/InvoiceReconciliationService.php`
- Methods:
  - `matchInvoices()`: Main matching logic
  - `checkHeaderDiscrepancies()`: Compare header fields
  - `checkDetailDiscrepancies()`: Compare detail fields
  - `generateDiscrepancyNotes()`: Create readable notes
  - `matchDetails()`: Match detail records
  - `getComparisonData()`: Get data for modal display

### Resources
- Header: `app/Filament/Resources/InvoiceCompareHS/InvoiceCompareHResource.php`
- Detail: `app/Filament/Resources/InvoiceCompareHS/InvoiceCompareDResource.php`
- Import Action: `app/Filament/Resources/InvoiceCompareHS/Pages/ListInvoiceCompareHS.php`

---

## Version History
- **v1.0** (2026-02-06): Initial documentation
  - CSV structure documented
  - Field mapping clarified
  - Matching logic explained
  - UI display documented
