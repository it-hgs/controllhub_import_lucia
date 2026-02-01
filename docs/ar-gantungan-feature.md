# Fitur AR & Credit Limit Validation

## Tanggal Implementasi
- **AR (Gantungan):** 22 Januari 2026
- **Credit Limit Validation:** 23 Januari 2026
- **Query Fix (Fallback):** 26 Januari 2026
- **Validation Rules Update:** 26 Januari 2026

## Deskripsi
Fitur ini menampilkan informasi hutang customer (piutang) dan validasi credit limit di tabel SO (Sales Order). 
Berguna untuk mengetahui apakah retailer memiliki hutang yang belum dilunasi dan apakah masih memiliki sisa limit kredit sebelum mengirim order baru ke RCM.

## ⚠️ VALIDASI RULES (PENTING!)

| Tahap | Validasi | Behavior | Alasan |
|-------|----------|----------|--------|
| **SO Head** (Import/Create) | Credit Limit | ⚠️ **WARNING ONLY** - tetap bisa kirim | Keputusan final di Approval |
| **SO Approval** (Approve) | AR/Gantungan | ❌ **BLOCKING** - tidak bisa approve | Hutang nyata harus dilunasi |

### Kenapa Berbeda?
- **Credit Limit** = proyeksi risiko, bisa ditoleransi dengan approval management
- **AR/Gantungan** = hutang nyata yang sudah jatuh tempo, HARUS dilunasi dulu

## Sumber Data
- **Database**: SQL Server RCM (connection: `sqlsrv_tgu`)
- **Tabel**: `tgu_tr_invoice_d`
- **Filter Utama**: `inv_statuspay = '01'` (status belum lunas)
- **Filter Fallback**: `(inv_value - inv_valuepay) > 0` (sisa > 0)

## Query yang Digunakan

### Query Utama (Status '01')
```sql
SELECT 
    COUNT(*) as jumlah_invoice,
    SUM(inv_value - ISNULL(inv_valuepay, 0)) as hutang
FROM tgu_tr_invoice_d
WHERE inv_retailer_code = '<KODE_RETAILER>'
  AND inv_statuspay = '01'
```

### Query Fallback (Sisa > 0)
```sql
-- Jika query utama tidak menemukan hutang, gunakan fallback
SELECT 
    COUNT(*) as jumlah_invoice,
    SUM(inv_value - ISNULL(inv_valuepay, 0)) as hutang
FROM tgu_tr_invoice_d
WHERE inv_retailer_code = '<KODE_RETAILER>'
  AND (inv_value - ISNULL(inv_valuepay, 0)) > 0
```

**Note:** Query fallback ditambahkan pada 26 Jan 2026 untuk menangani kasus invoice dengan status selain '01' tapi masih memiliki sisa hutang.

## Lokasi Implementasi

### Tabel SO Head
- **File**: `app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php`
- **Kolom**: `gantungan` (setelah kolom `store_type`)
- **Methods**:
  - `loadArData()` - Batch load AR untuk semua retailer (menghindari N+1)
  - `getRetailerOutstanding()` - Single query untuk validasi
- **Validasi**: Credit limit = **WARNING ONLY** (tidak blocking)

### Detail Infolist
- **File**: `app/Filament/Resources/SoHeads/Schemas/SoHeadInfolist.php`
- **Section**: "Status Gantungan (AR)"
- **Methods**:
  - `getGantunganData()` - Get AR data dengan fallback
  - `getInvoiceList()` - List invoice belum lunas

### Filter Tab Gantungan
- **File**: `app/Filament/Resources/SoHeads/Pages/ListSoHeads.php`
- **Tab**: "Gantungan"
- **Method**: `getRetailersWithGantungan()` - dengan fallback query

### SO Approval (BLOCKING AR)
- **File**: `app/Filament/Resources/SoApprovals/Tables/SoApprovalsTable.php`
- **File**: `app/Filament/Resources/SoApprovals/Pages/ViewSoApproval.php`
- **Methods**:
  - `getOutstandingAr()` - Cek AR sebelum approve
- **Validasi**: AR/Gantungan = **BLOCKING** (tidak bisa approve jika ada AR)

## Tampilan di UI

### Badge Color Coding:
| Status | Warna | Kondisi |
|--------|-------|---------|
| 🟢 Tidak Ada | `success` (hijau) | Customer tidak punya hutang |
| 🔵 Info | `info` (biru) | Hutang < Rp 10 juta |
| 🟡 Warning | `warning` (kuning) | Hutang >= Rp 10 juta dan < Rp 50 juta |
| 🔴 Danger | `danger` (merah) | Hutang >= Rp 50 juta |

### Icon:
- ✅ `heroicon-o-check-circle` - Tidak ada hutang
- ⚠️ `heroicon-o-exclamation-triangle` - Ada hutang

### Tooltip:
Menampilkan detail: "Hutang: Rp xxx dari Y invoice"

## Flow Data AR (Accounts Receivable)

### 1. Pembayaran CASH (via Driver)
```
Invoice → Driver kirim → TGU_tr_invoice_d_driver → Kasir Closing
```

### 2. Pembayaran CREDIT (via Sales)
```
Invoice → Sales collect → TGU_tr_invoice_out_h → Kasir Closing
```

### Status Invoice (`inv_statuspay`):
- `01` = Belum Lunas
- `02` = Lunas
- Lainnya = Perlu cek sisa (fallback)

## Statistik Data (per 22 Jan 2026)
- Total Customer dengan Hutang: **1,085 customer**
- Total Invoice Belum Lunas: **1,542 invoice**  
- Total Hutang: **Rp 853,864,226**

### Top 5 Customer dengan Hutang Terbesar:
| Kode | Nama Toko | Tipe | Hutang |
|------|-----------|------|--------|
| 10318 | AMONG | Credit | Rp 68,516,804 |
| PC0021 | Tk Andesma | CASH | Rp 47,110,500 |
| 991522 | KC TOKO | Credit | Rp 25,366,606 |
| P20001 | PERMATA 68 | Credit | Rp 21,722,189 |
| 477CRC-03000024 | NUY FROZEN | Credit | Rp 20,842,449 |

## Tabel Terkait di RCM

### `tgu_tr_invoice_d` (Invoice Detail)
| Kolom | Keterangan |
|-------|------------|
| `inv_retailer_code` | Kode retailer/customer |
| `inv_value` | Nilai invoice |
| `inv_valuepay` | Nilai yang sudah dibayar |
| `inv_statuspay` | Status pembayaran (01=belum, 02=lunas) |

### `tgu_ms_retailer` (Master Retailer)
| Kolom | Keterangan |
|-------|------------|
| `code` | Kode retailer |
| `business_name` | Nama toko |
| `sales_attribute` | Tipe (CASH/Credit) |
| `credit_limit` | Limit kredit |

## Script Pendukung
- `check_ar_data.php` - Analisis data AR
- `check_hutang_customer.php` - Menampilkan hutang per customer

## Catatan Penting
1. Data diambil real-time dari RCM SQL Server
2. Tidak ada sync ke MySQL untuk data AR

---

# Credit Limit Validation

## Deskripsi
Validasi credit limit dilakukan sebelum mengirim SO ke RCM untuk memastikan customer masih memiliki sisa limit kredit yang cukup untuk order baru.

## Sumber Data Credit Limit
- **Database**: SQL Server RCM (connection: `sqlsrv_tgu`)
- **Tabel Credit Limit**: `retailer_company_principal`
- **Tabel Store Type**: `tgu_ms_retailer` (kolom: `sales_attribute`)

### Tabel `retailer_company_principal`
| Kolom | Keterangan |
|-------|------------|
| `retailer_code_com` | Kode retailer (FK ke tgu_ms_retailer.code) |
| `credit_limit` | Limit kredit (varchar, perlu CAST) |
| `credit_terms` | Termin kredit dalam hari |
| `maximum_outstanding_invoice` | Max invoice belum lunas |
| `to_be_credit_checked` | Flag perlu cek kredit (TRUE/FALSE) |
| `active` | Status aktif (TRUE/FALSE) |

### Statistik Data
- **Total Retailer**: 2,672
- **Dengan Credit Limit**: 2,627 (98.3%)
- **Tanpa Credit Limit**: 45 (1.7%)

## Formula Validasi

```
Sisa Limit = Credit Limit - Outstanding (Hutang) - Nilai Order Baru
```

Dimana:
- **Credit Limit**: Dari `retailer_company_principal.credit_limit`
- **Outstanding (Hutang)**: Sum(inv_value - inv_valuepay) dari `tgu_tr_invoice_d` where `inv_statuspay = '01'`
- **Nilai Order Baru**: Sum(`order_total_value_after_disc_ppn`) dari `TGU_tr_ordertake_prod_d_import_lucia`

## Logika Validasi Berdasarkan Tipe Toko

### 1. Toko CASH
- **Tidak perlu validasi credit limit**
- SO langsung bisa dikirim ke RCM

### 2. Toko CREDIT
- **Wajib validasi credit limit**
- Jika `Sisa Limit >= 0` → SO bisa dikirim
- Jika `Sisa Limit < 0` → SO ditolak dengan pesan error

## Query yang Digunakan

### Get Credit Limit Data
```sql
SELECT 
    r.code as retailer_code,
    r.business_name,
    r.sales_attribute as store_type,
    CAST(rcp.credit_limit AS decimal(18,2)) as credit_limit
FROM tgu_ms_retailer r
LEFT JOIN retailer_company_principal rcp 
    ON r.code = rcp.retailer_code_com AND rcp.active = 'TRUE'
WHERE r.code IN (@retailer_codes)
```

### Calculate Outstanding + Order Value
```sql
-- Outstanding (Hutang)
SELECT inv_retailer_code, SUM(inv_value - ISNULL(inv_valuepay, 0)) as hutang
FROM tgu_tr_invoice_d
WHERE inv_retailer_code IN (@retailer_codes) AND inv_statuspay = '01'
GROUP BY inv_retailer_code

-- Order Value
SELECT order_outlet_code, SUM(order_total_value_after_disc_ppn) as order_value
FROM TGU_tr_ordertake_prod_d_import_lucia p
JOIN TGU_tr_ordertake_sales_d_import_lucia d ON p.order_code_d = d.order_code_d
WHERE p.order_code_h = @order_code_h
GROUP BY order_outlet_code
```

## Lokasi Implementasi
- **File**: `app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php`
- **Kolom Baru**: 
  - `credit_limit` - Menampilkan credit limit retailer
  - `sisa_limit` - Menampilkan sisa limit setelah dikurangi hutang + order baru
- **Validasi**: Di action `sendOne` dan `sendSelected` (bulk action)

## Tampilan di UI

### Kolom Credit Limit
| Kondisi | Tampilan |
|---------|----------|
| Toko Cash | Badge "Cash" (abu-abu) |
| Credit Limit = 0 | Badge "Rp 0" (kuning) |
| Credit Limit > 0 | Badge format rupiah (hijau) |

### Kolom Sisa Limit
| Kondisi | Tampilan | Warna |
|---------|----------|-------|
| Toko Cash | "Cash" | Abu-abu |
| Sisa >= 0 | Format rupiah | Hijau |
| Sisa < 0 | Format rupiah | Merah |

### Pesan Error Validasi
```
Credit limit tidak mencukupi untuk [Nama Toko]:
• Credit Limit: Rp xxx
• Outstanding (Hutang): Rp xxx  
• Nilai Order: Rp xxx
• Sisa Limit: Rp xxx (KURANG)
```

## Performance Optimization

### N+1 Query Problem → Batch Loading
Sebelumnya, untuk setiap row SO, sistem melakukan 3 query terpisah:
1. Query retailer data
2. Query AR data
3. Query credit limit data

**Solusi**: Batch loading dengan static cache
- Data diload sekali untuk semua retailer codes yang visible di tabel
- Disimpan di static cache: `$retailerCache`, `$arCache`, `$creditLimitCache`
- Hasil: **3 query** untuk semua row, bukan **N × 3 query**

### Implementasi Batch Loading
```php
// Di modifyQueryUsing()
$retailerCodes = (clone $query)->reorder()->distinct()->pluck('retailer_code');

// Load semua data sekaligus
self::loadCreditLimitData($retailerCodes);
```

## Catatan Teknis
1. Credit limit disimpan sebagai `varchar` di database, perlu `CAST` ke `decimal`
2. Store type ditentukan dari `sales_attribute` di `tgu_ms_retailer`
3. Validasi hanya berlaku untuk toko Credit, toko Cash di-skip
4. Jika retailer tidak punya data credit limit, dianggap 0
3. Kolom ini toggleable (bisa disembunyikan)
4. Query per record, perlu dioptimasi jika data banyak

## Rencana Pengembangan
- [x] Cache hutang per retailer untuk optimasi performa
- [x] Filter SO berdasarkan status hutang
- [x] Credit limit validation (WARNING ONLY di SO Head)
- [x] AR/Gantungan blocking di SO Approval
- [ ] Report AR per salesman/area
- [ ] Dashboard AR monitoring

---

## Alur Validasi Detail

### ALUR 1: SO Head (Create/Import)
```
User pilih SO → Klik "Send to Approval"
        ↓
System cek Credit Limit
        ↓
Jika OVER LIMIT:
  ⚠️ WARNING ONLY (bukan blocking)
  "Customer X melebihi credit limit"
        ↓
SO TETAP DIKIRIM ke Approval
(Akan di-review oleh approver)
```

### ALUR 2: SO Approval (Approve)
```
Approver klik "Approve"
        ↓
System cek AR di tgu_tr_invoice_d
  - inv_retailer_code = retailer SO
  - inv_statuspay = '01' (UNPAID)
        ↓
Jika ADA AR:
  ❌ BLOCKING - TIDAK BISA APPROVE
  "Customer memiliki X invoice AR"
  "Total AR: Rp XXX"
        ↓
Jika TIDAK ADA AR:
  ✅ SO BERHASIL DI-APPROVE
```

### ALUR 3: Bulk Approve
```
User select multiple SO → Klik "Approve Selected"
        ↓
System loop setiap SO:
  - Cek AR untuk retailer_code
  - Jika has_ar = true → SKIP
  - Jika has_ar = false → APPROVE
        ↓
Hasil:
  ✅ "X SO berhasil di-approve"
  ⚠️ "Y SO dilewati karena AR"
```
