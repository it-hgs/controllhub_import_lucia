# Vendor Sales Order - Sistem Validasi Lengkap

## Overview

Sistem validasi lengkap untuk Vendor Sales Order yang mengecek 4 aspek kritis sebelum invoice generation dan sync ke SQL Server:

1. ✅ **Retailer Valid** - Apakah toko terdaftar di RCM?
2. ⚠️ **SO Tidak Duplikat** - Apakah SO number sudah exist di SQL Server?
3. ⚠️ **Terms Sesuai** - Apakah terms payment sesuai dengan payment method toko?
4. ✅ **SKU Valid** - Apakah semua SKU di detail valid?

## Arsitektur

### Relasi Header - Detail

```
VendorSalesOrderH (Header)
    ├── sales_order_number (PK)
    ├── retailer_code
    ├── terms (0=Cash, 1-90=Credit days)
    ├── is_retailer_valid (boolean)
    ├── is_duplicate (boolean)
    ├── is_terms_valid (boolean)
    ├── is_sku_valid (boolean) ← COMPUTED dari D
    └── validated_at
    
VendorSalesOrderD (Detail)
    ├── vendor_sales_order_h_id (FK)
    ├── stock_keeping_unit (SKU)
    ├── is_sku_valid (boolean)
    └── ...
```

**Key Concept**: Header (H) membaca data dari Detail (D) untuk validasi SKU. Karena H dan D terpisah, validation logic di H menggunakan relasi `details()`.

## Proses Validasi

### 1. Trigger Validasi

**Button**: `Validasi Lengkap` di [SalesOrderHSTable.php](../app/Filament/Resources/SalesOrderHS/Tables/SalesOrderHSTable.php)

**Kondisi Eksekusi**:
```php
$pending = VendorSalesOrderH::where('user_id', $userId)
    ->whereNull('is_retailer_valid')  // Belum pernah divalidasi
    ->get();
```

### 2. Batch Query Optimization

Untuk efisiensi, semua data di-fetch dalam batch:

```php
// Batch 1: Get unique retailer codes
$retailerCodes = $pending->pluck('retailer_code')->unique()->filter()->toArray();
$rcmRetailers = Retailer::whereIn('code', $retailerCodes)->get()->keyBy('code');

// Batch 2: Get unique SO numbers
$soNumbers = $pending->pluck('sales_order_number')->unique()->filter()->toArray();
$existingSO = OrdertakeSalesH::whereIn('so_number', $soNumbers)->pluck('so_number')->toArray();

// Batch 3: Get all SKUs from details (via relationship)
$skuList = $order->details->pluck('stock_keeping_unit')->unique()->filter()->toArray();
$validSkus = ProductBusiness::whereIn('SKU_Business', $skuList)->pluck('SKU_Business')->toArray();
```

### 3. Validasi Per SO

#### A. Retailer Validation

**Sumber**: `App\Models\SqlServer\Retailer` (tabel: `tgu_ms_retailer`)

```php
$retailer = $rcmRetailers->get($order->retailer_code);

if (!$retailer) {
    $updates['is_retailer_valid'] = false;
    $updates['is_terms_valid'] = null;  // Tidak bisa validasi terms tanpa data toko
    $errors['retailer'][] = $order->retailer_code;
}
```

**Notifikasi**:
- ❌ Danger: "Toko Tidak Valid (N) - Kode toko tidak ditemukan: TM-120, TK-8, ..."

---

#### B. Duplicate SO Check

**Sumber**: `App\Models\SqlServer\OrdertakeSalesH` (tabel: `TGU_tr_ordertake_sales_h`)

```php
$isDuplicate = in_array($order->sales_order_number, $existingSO);
$updates['is_duplicate'] = $isDuplicate;

if ($isDuplicate) {
    $errors['duplicate'][] = $order->sales_order_number;
}
```

**Notifikasi**:
- ⚠️ Warning: "SO Sudah Ada (N) - SO number sudah exist di SQL Server: SO/CRC/20/112134-HH, ..."

**Catatan**: Duplikat tidak memblokir invoice generation, tapi perlu review manual.

---

#### C. Terms Payment Validation

**Logic**: Terms harus sesuai dengan `sales_attribute` di master toko

**Terms Value**:
- `0` = Cash (pembayaran tunai)
- `1-12+` = Credit (pembayaran tempo, angka = jumlah hari)

**Mapping**:
```php
$salesAttr = strtolower(trim((string)($retailer->sales_attribute ?? '')));
$csvTerms = (int)$order->terms;

// Cash toko
if (in_array($salesAttr, ['cash', 'tunai', '0', 'cash/ transfer', 'cash/transfer'])) {
    // Harus terms = 0
    if ($csvTerms != 0) {
        $isTermsValid = false;
        $errors['terms'][] = "{$order->retailer_code}: Toko CASH (terms harus 0) tapi CSV terms={$csvTerms}";
    }
}

// Credit toko
elseif (in_array($salesAttr, ['credit', 'kredit', 'tempo']) || (is_numeric($salesAttr) && (int)$salesAttr > 0)) {
    // Harus terms >= 1
    if ($csvTerms < 1) {
        $isTermsValid = false;
        $errors['terms'][] = "{$order->retailer_code}: Toko CREDIT (terms harus ≥1) tapi CSV terms={$csvTerms}";
    }
}
```

**Notifikasi**:
- ⚠️ Warning: "Terms Tidak Sesuai (N) - Terms tidak cocok dengan payment method [0=Cash, 1-12+=Credit]: TM-120: Toko CASH (terms harus 0) tapi CSV terms=30, ..."

---

#### D. SKU Validation (H → D)

**Key Feature**: Header membaca SKU dari Detail via relationship

```php
// H baca dari D
$details = $order->details;  // Relasi hasMany
$allSkuValid = true;

if ($details->isNotEmpty()) {
    $skuList = $details->pluck('stock_keeping_unit')->unique()->filter()->toArray();
    
    // Batch check ke SQL Server
    $validSkus = ProductBusiness::whereIn('SKU_Business', $skuList)
        ->pluck('SKU_Business')
        ->toArray();

    // Update setiap detail
    foreach ($details as $detail) {
        $isValid = in_array($detail->stock_keeping_unit, $validSkus);
        $detail->update(['is_sku_valid' => $isValid]);

        if (!$isValid) {
            $allSkuValid = false;
            $errors['sku'][] = "{$order->sales_order_number}: {$detail->stock_keeping_unit}";
        }
    }
} else {
    // Jika tidak ada detail = invalid
    $allSkuValid = false;
}

$order->is_sku_valid = $allSkuValid;  // Aggregate ke header
```

**Notifikasi**:
- ❌ Danger: "SKU Tidak Valid (N) - SKU tidak ditemukan: SO/CRC/20/112134-HH: SKU123, ..."

---

## UI Components

### Table Columns

| Kolom | Icon | Warna | Keterangan |
|-------|------|-------|------------|
| **Toko** | ✅ / ❌ | Green / Red | is_retailer_valid |
| **Duplikat** | ⚠️ / ✅ | Yellow / Green | is_duplicate (true = warning) |
| **Terms** | ✅ / ⚠️ | Green / Yellow | is_terms_valid |
| **SKU** | ✅ / ❌ | Green / Red | is_sku_valid (aggregated) |

### Filters

```php
SelectFilter::make('is_retailer_valid')
    ->options(['1' => 'Valid', '0' => 'Tidak Valid'])

SelectFilter::make('is_duplicate')
    ->options(['1' => 'Duplikat (sudah ada)', '0' => 'Baru (belum ada)'])

SelectFilter::make('is_terms_valid')
    ->options(['1' => 'Valid', '0' => 'Tidak Sesuai'])

SelectFilter::make('is_sku_valid')
    ->options(['1' => 'Valid', '0' => 'Tidak Valid'])
```

### Modal Konfirmasi

```
Judul: "Validasi Data Lengkap?"

Deskripsi:
Proses ini akan mengecek:
(1) Toko valid
(2) SO tidak duplikat
(3) Terms sesuai payment method [0=Cash, 1-12+=Credit]
(4) SKU valid

Proses bisa memakan waktu 5-30 detik.

[Batal]  [Ya, Validasi Sekarang]
```

## Notifikasi Hasil

### Success (All Clear)

```
✅ Validasi Lengkap Sukses
Semua data lolos validasi: Toko valid, SO tidak duplikat, Terms sesuai, SKU valid.
```

### Mixed Results

```
❌ Toko Tidak Valid (3)
Kode toko tidak ditemukan: TM-120, TK-8, W44407

⚠️ SO Sudah Ada (5)
SO number sudah exist di SQL Server: SO/CRC/20/112134-HH, SO/CRC/20/112135-HH, ...

⚠️ Terms Tidak Sesuai (2)
Terms tidak cocok dengan payment method [0=Cash, 1-12+=Credit]: TM-120: Toko CASH (terms harus 0) tapi CSV terms=30, ...

❌ SKU Tidak Valid (7)
SKU tidak ditemukan: SO/CRC/20/112134-HH: SKU123, SO/CRC/20/112135-HH: SKU456, ...

ℹ️ Validasi Selesai
12 SO berhasil divalidasi, lihat warning/error di atas.
```

## Workflow Integration

### Pre-Invoice Generation

```
1. Import Header CSV   → vendor_sales_order_h
2. Import Detail CSV   → vendor_sales_order_d
3. [Validasi Lengkap]  → Check 4 aspects
4. Review Results      → Fix invalid data
5. [Generate Invoice]  → Only for VALID records
6. [Approve Selected]  → Change status to APPROVED
7. [Sync to SQL]       → Send to TGU_tr_ordertake_sales_h
```

### Generation Rules

Invoice hanya akan di-generate untuk SO yang memenuhi:

```php
$ready = VendorSalesOrderH::where('user_id', $userId)
    ->where('is_retailer_valid', true)      // Must be TRUE
    ->where('is_sku_valid', true)           // Must be TRUE
    ->where('invoice_status', 'PENDING')
    ->get();
```

**Note**: `is_duplicate` dan `is_terms_valid` **TIDAK** memblokir generation (hanya warning).

## Database Schema

### vendor_sales_order_h

```sql
-- Validation flags
is_retailer_valid    BOOLEAN   NULL
is_duplicate         BOOLEAN   NULL
is_terms_valid       BOOLEAN   NULL
is_sku_valid         BOOLEAN   NULL
is_stock_valid       BOOLEAN   NULL
validated_at         TIMESTAMP NULL

-- Invoice tracking
invoice_status       ENUM('PENDING','GENERATED','FAILED') DEFAULT 'PENDING'
invoice_number       VARCHAR(100)
invoice_date         DATE
invoice_generated_at TIMESTAMP

-- Approval tracking
approval_status      ENUM('PENDING','APPROVED','REJECTED') DEFAULT 'PENDING'
approved_by          BIGINT UNSIGNED
approved_at          TIMESTAMP

-- Sync tracking
sync_status          ENUM('PENDING','SYNCED','FAILED') DEFAULT 'PENDING'
synced_at            TIMESTAMP
sync_error           TEXT
```

### vendor_sales_order_d

```sql
-- SKU validation
is_sku_valid         BOOLEAN NULL
is_stock_valid       BOOLEAN NULL
validated_at         TIMESTAMP NULL
```

## SQL Server References

### Tables Used

1. **tgu_ms_retailer** - Master toko
   - `code` - Retailer code
   - `business_name` - Nama toko
   - `sales_attribute` - Payment method (cash/credit/tempo/0-90)

2. **TGU_tr_ordertake_sales_h** - Existing SO
   - `so_number` - SO number untuk cek duplikat

3. **tgu_ms_product_Business** - Master SKU
   - `SKU_Business` - SKU code

## Performance Optimization

### 1. Batch Queries

Semua validasi menggunakan `whereIn()` untuk mengurangi jumlah query:

```php
// ❌ BAD: N queries
foreach ($pending as $order) {
    $exists = Retailer::where('code', $order->retailer_code)->exists();
}

// ✅ GOOD: 1 query
$retailerCodes = $pending->pluck('retailer_code')->unique()->toArray();
$rcmRetailers = Retailer::whereIn('code', $retailerCodes)->get()->keyBy('code');
```

### 2. Relationship Loading

```php
// Detail di-load via relationship (sudah eager load jika perlu)
$details = $order->details;  // hasMany relationship
```

### 3. Conditional Updates

Hanya update field yang perlu:

```php
$updates = [];
$updates['is_retailer_valid'] = $retailerExists;
$updates['validated_at'] = now();
$order->update($updates);
```

## Error Handling

### SQL Server Connection Failure

```php
try {
    $rcmRetailers = Retailer::whereIn('code', $retailerCodes)->get();
} catch (\Throwable $e) {
    Notification::make()
        ->title('Gagal connect ke SQL Server')
        ->body($e->getMessage())
        ->danger()
        ->persistent()
        ->send();
    return;
}
```

### Validation Failures

Validation set ke `null` jika error (bukan `false`):

```php
try {
    $order->is_retailer_valid = $retailerExists;
} catch (\Throwable $e) {
    $order->is_retailer_valid = null;  // NULL = error, FALSE = invalid
}
```

## Testing Scenarios

### Scenario 1: All Valid

**Input**:
- Retailer: TM-120 (Cash, exists in RCM)
- SO Number: SO/CRC/20/999999-HH (not exists)
- Terms: 0 (cash)
- SKU: SKU123, SKU456 (both valid)

**Expected**:
```
✅ is_retailer_valid = true
✅ is_duplicate = false
✅ is_terms_valid = true
✅ is_sku_valid = true
```

### Scenario 2: Retailer Invalid

**Input**:
- Retailer: INVALID-CODE (not in RCM)

**Expected**:
```
❌ is_retailer_valid = false
❓ is_terms_valid = null
❓ is_duplicate = ?
❓ is_sku_valid = ?
```

### Scenario 3: Terms Mismatch

**Input**:
- Retailer: TM-120 (Cash toko, sales_attribute='cash')
- Terms: 30 (credit - SALAH!)

**Expected**:
```
✅ is_retailer_valid = true
⚠️ is_terms_valid = false
```

**Error Message**: "TM-120: Toko CASH (terms harus 0) tapi CSV terms=30"

---

**Input 2**:
- Retailer: S26975 (Credit toko, sales_attribute='12' atau 'credit')
- Terms: 0 (cash - SALAH!)

**Expected**:
```
✅ is_retailer_valid = true
⚠️ is_terms_valid = false
```

**Error Message**: "S26975: Toko CREDIT (terms harus ≥1) tapi CSV terms=0"

### Scenario 4: Duplicate SO

**Input**:
- SO Number: SO/CRC/20/112134-HH (exists in SQL Server)

**Expected**:
```
⚠️ is_duplicate = true
```

**Note**: Masih bisa generate invoice (hanya warning).

### Scenario 5: Invalid SKU in Detail

**Input**:
- Header: SO/CRC/20/999999-HH
- Detail 1: SKU123 (valid)
- Detail 2: INVALID-SKU (not in master)

**Expected**:
```
Detail 1: is_sku_valid = true
Detail 2: is_sku_valid = false
Header:   is_sku_valid = false  (aggregate)
```

## Files Modified

1. **[SalesOrderHSTable.php](../app/Filament/Resources/SalesOrderHS/Tables/SalesOrderHSTable.php)**
   - Enhanced `validateAll` action
   - Added 3 new columns: is_duplicate, is_terms_valid
   - Added 3 new filters

## Related Documentation

- [DUAL_PATH_INVOICE_SYSTEM.md](./DUAL_PATH_INVOICE_SYSTEM.md) - SO Invoice flow overview
- [SO_APPROVAL_WORKFLOW_FINAL.md](./SO_APPROVAL_WORKFLOW_FINAL.md) - Approval workflow
- [INVOICE_VALIDATION_TESTING.md](./INVOICE_VALIDATION_TESTING.md) - Similar validation in SoHead

## Future Enhancements

1. **Stock Validation** - Check if quantity > available stock
2. **Price Validation** - Verify unit_price against ProductPrice
3. **Automatic Fixing** - Auto-correct terms based on retailer
4. **Validation History** - Track validation changes over time
5. **Batch Re-validation** - Re-validate after fixing issues

---

**Author**: GitHub Copilot  
**Date**: February 5, 2026  
**Version**: 1.0
