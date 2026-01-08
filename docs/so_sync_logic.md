# SO Sync - Technical Logic Documentation

## Overview

Dokumentasi teknis untuk sync data Sales Order dari local database ke RCM SQL Server.

---

## Files Terlibat

| File                                                     | Fungsi             |
| -------------------------------------------------------- | ------------------ |
| `app/Services/SoSyncService.php`                         | Logic utama sync   |
| `app/Models/SqlServer/OrdertakeSalesH.php`               | Model HEAD         |
| `app/Models/SqlServer/OrdertakeSalesD.php`               | Model DETAIL       |
| `app/Models/SqlServer/OrdertakeProdD.php`                | Model PRODUCT      |
| `app/Models/SqlServer/ProductBusiness.php`               | Model Price Lookup |
| `app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php` | UI Actions         |

---

## Logic Flow (SoSyncService.php)

### 1. Method: `syncToRcmWithDetails()`

```
Input: array $soHeadIds, string $forcedAreaCode

1. Get rec_comcode dari MsCabang berdasarkan area
2. Ambil semua SoHead records berdasarkan IDs
3. Group by so_number

Untuk setiap so_number:
  ├── Validasi: Cek semua row punya retailer sama
  │   └── Jika beda → Tolak dengan error
  │
  ├── Buat HEAD (1 per so_number)
  │   └── order_code_h = {area}-TOr-{YYYYMM}-{XXXX}
  │
  ├── Group rows by preferred_unit_bisnis
  │   └── Untuk setiap business unit:
  │       ├── Buat DETAIL (1 per unique business unit)
  │       │   └── order_code_d = TransOrder-{area}-{YYYYMMDD}-{XXXX}
  │       │
  │       └── Untuk setiap row (SKU) dalam business unit tsb:
  │           └── Buat PRODUCT (1 per SKU)
  │               ├── Lookup price dari tgu_ms_product_Business
  │               └── Calculate discount & PPN
```

> **RULES:**
>
> -   1 SO = 1 Retailer (validasi)
> -   1 SO + 1 Business Unit = 1 DETAIL
> -   Multiple Business Units = Multiple DETAILs

---

## Rumus Perhitungan Harga

### Data Sources

| Field              | Source                                                   |
| ------------------ | -------------------------------------------------------- |
| `order_qty_pcs`    | CSV → `order_quantity`                                   |
| `order_price`      | SQL Server → `tgu_ms_product_Business.SKU_Hargajual_pcs` |
| `discount_percent` | CSV → `invoice_discount`                                 |
| PPN                | Default **11%**                                          |

### Formula Perhitungan

```php
// 1. Harga per pcs (dari lookup)
$pricePerPcs = tgu_ms_product_Business.SKU_Hargajual_pcs

// 2. Total harga sebelum diskon
$orderPrice = $pricePerPcs × $orderQty

// 3. Diskon (dari CSV)
$discountPercent = invoice_discount // dari CSV, default 0
$discountVal = $orderPrice × ($discountPercent / 100)

// 4. Harga setelah diskon
$priceAfterDiscount = $orderPrice - $discountVal

// 5. PPN (11%)
$ppnPercent = 11
$ppnVal = $priceAfterDiscount × ($ppnPercent / 100)

// 6. Total akhir
$totalAfterDiscPpn = $priceAfterDiscount + $ppnVal
```

### Contoh Perhitungan

| Item           | Nilai            |
| -------------- | ---------------- |
| Qty            | 5 pcs            |
| Harga per pcs  | Rp 4,790         |
| Order Price    | Rp 23,950        |
| Discount (3%)  | Rp 718.50        |
| After Discount | Rp 23,231.50     |
| PPN (11%)      | Rp 2,555.47      |
| **Total**      | **Rp 25,786.97** |

---

## Unit Bisnis Logic

### SO-Level Unit Bisnis Determination

Logic untuk menentukan unit bisnis **per SO** (bukan per SKU):

```
1 SO dengan multiple SKU:
├── SKU A → Heinz: 100, Heinz Project: 0
├── SKU B → Heinz: 50,  Heinz Project: 0
├── SKU C → Heinz: 0,   Heinz Project: 80 ← ADA di HP
└── SKU D → Heinz: 200, Heinz Project: 0

Hasil: KARENA SKU C punya stok di Heinz Project
       → SEMUA SKU dalam SO ini = "Heinz Project"
```

**Rule:** Jika **ANY SKU** dalam 1 SO memiliki stok di Heinz Project, maka **SEMUA SKU** dalam SO tersebut diset ke "Heinz Project".

### Available Stock Fallback

Untuk `available_stock`:

-   Prioritas: stok di unit bisnis yang dipilih
-   Fallback: jika 0, gunakan stok di unit bisnis lain

```php
if ($unitBisnis === 'Heinz Project') {
    $availableStock = $heinzProjectValue > 0 ? $heinzProjectValue : $heinzValue;
} else {
    $availableStock = $heinzValue > 0 ? $heinzValue : $heinzProjectValue;
}
```

---

## Case-Insensitive Comparison

Semua perbandingan unit bisnis menggunakan **UPPER()** untuk handle variasi penulisan:

```sql
-- Stock validation query
WHERE UPPER(rack.unit_bisnis) = 'HEINZ PROJECT'

-- Price lookup query
WHERE UPPER(Business) = 'HEINZ PROJECT'
```

Ini handle: `Heinz`, `HEINZ`, `heinz`, `Heinz Project`, `HEINZ PROJECT`, dll.

---

## Code Generation

### Method: `generateOrderCodeH()`

```php
Format: {areaCode}-TOr-{YYYYMM}-{XXXX}
Contoh: TGU0008-TOr-202601-0001
```

### Method: `generateOrderCodeD()`

```php
Format: TransOrder-{areaCode}-{YYYYMMDD}-{XXXX}
Contoh: TransOrder-TGU0008-20260107-0001
```

---

## Validasi Sebelum Sync

### Method: `validateBeforeSync()`

-   ✅ SKU sudah divalidasi (is_sku_valid = true)
-   ✅ Stock tersedia (available_stock >= order_quantity)
-   ✅ preferred_unit_bisnis sudah diset

---

## Data Mapping

### so_heads → HEAD

| Local Column    | RCM Column       |
| --------------- | ---------------- |
| so_number       | so_number        |
| so_date         | so_date          |
| SUM(order_amt)  | order_total_call |
| (selected)      | rec_areacode     |
| (dari MsCabang) | rec_comcode      |

### so_heads → DETAIL

| Local Column           | RCM Column          |
| ---------------------- | ------------------- |
| retailer_code          | order_outlet_code   |
| sr_code                | order_sales_code    |
| sr_name                | order_sales_name    |
| (dari tgu_ms_retailer) | order_latitude      |
| (dari tgu_ms_retailer) | order_longtitude    |
| preferred_unit_bisnis  | order_business_unit |

### so_heads → PRODUCT

| Local Column                 | RCM Column                       |
| ---------------------------- | -------------------------------- |
| principal_stock_keeping_unit | order_prod_code                  |
| order_quantity               | order_qty_pcs                    |
| (lookup)                     | order_price                      |
| invoice_discount             | discount_percent                 |
| (calculated)                 | discount_val                     |
| 11                           | ppn_value                        |
| (calculated)                 | ppn_val                          |
| (calculated)                 | order_total_value_after_disc_ppn |

---

## Error Handling

1. **HEAD Error**: Semua rows untuk SO tsb di-mark failed
2. **DETAIL Error**: Rows untuk retailer tsb di-mark failed
3. **PRODUCT Error**: Row individual di-mark failed

Semua error di-log ke `storage/logs/laravel.log`

---

## Database Connections

| Connection   | Database         |
| ------------ | ---------------- |
| `default`    | MySQL (local)    |
| `sqlsrv_tgu` | SQL Server (RCM) |
