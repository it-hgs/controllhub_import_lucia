# Sales Order (SO) Sync Flow

## Step-by-Step Flow

### Step 1: Upload CSV

-   User upload file CSV berisi data Sales Order
-   Data disimpan di tabel `so_heads` dengan status `pending`

### Step 2: Validasi Data

-   Klik tombol **"Validasi SKU Stock"**
-   Sistem mengecek untuk setiap SKU:
    -   ✅ Stock di "Heinz" (dari SQL Server)
    -   ✅ Stock di "Heinz Project" (dari SQL Server)
-   **SO-Level Unit Bisnis Logic:**
    -   Jika **ANY SKU** dalam SO punya stock di Heinz Project → Semua SKU = "Heinz Project"
    -   Jika tidak ada yang punya HP stock → Semua SKU = "Heinz"
-   `available_stock` di-set dengan fallback (prioritas unit bisnis, fallback ke yang lain jika 0)

### Step 3: Pilih Area

-   Pilih **Area Tujuan** (contoh: TGU0008 - TGU SUNTER)
-   Unit Bisnis sudah otomatis di-set saat validasi (bisa di-override manual)

### Step 4: Kirim ke RCM

-   Klik tombol **"Kirim ke RCM"**
-   Sistem otomatis:
    1. Buat **HEAD** (1 per SO number)
    2. Buat **DETAIL** (1 per business unit per SO)
    3. Buat **PRODUCT** (1 per SKU) dengan:
        - Lookup harga dari `tgu_ms_product_Business`
        - Calculate discount & PPN
-   Status berubah: `pending` → `sent`

### Step 5: Verifikasi

-   Cek data di RCM SQL Server
-   SO yang sudah terkirim tidak muncul lagi di list

---

## Flow Diagram

```
┌─────────────────────────────────────────────────────────────────────────┐
│                           USER ACTIONS                                   │
├─────────────────────────────────────────────────────────────────────────┤
│  1. Upload CSV  →  2. Validasi SKU  →  3. Pilih Area  →  4. Kirim RCM   │
└─────────────────────────────────────────────────────────────────────────┘
                                    ↓
┌─────────────────────────────────────────────────────────────────────────┐
│                        LOCAL DATABASE (MySQL)                            │
├─────────────────────────────────────────────────────────────────────────┤
│  so_heads                                                                │
│  ├── so_number: SO/CRC/20/112134-HH                                     │
│  ├── retailer_code: K18712                                              │
│  ├── SKU: 150308, 150309, 150328, ... (multiple rows)                   │
│  ├── preferred_unit_bisnis: Heinz Project (auto/manual)                 │
│  └── upload_status: pending → sent                                      │
└─────────────────────────────────────────────────────────────────────────┘
                                    ↓
                            SYNC PROCESS
                                    ↓
┌─────────────────────────────────────────────────────────────────────────┐
│                      RCM DATABASE (SQL Server)                           │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                          │
│  ┌────────────────────────────────────────────────────────────────┐     │
│  │ TGU_tr_ordertake_sales_h_SO (HEAD)                             │     │
│  │ ────────────────────────────────────────────────────────────── │     │
│  │ • 1 record per SO number                                       │     │
│  │ • order_code_h: TGU0008-TOr-202601-0001                        │     │
│  │ • so_number, so_date, total_amt                                │     │
│  └────────────────────────────────────────────────────────────────┘     │
│                              │                                           │
│                              ▼                                           │
│  ┌────────────────────────────────────────────────────────────────┐     │
│  │ TGU_tr_ordertake_sales_d_SO (DETAIL)                           │     │
│  │ ────────────────────────────────────────────────────────────── │     │
│  │ • 1 record per business unit per SO                            │     │
│  │ • order_code_d: TransOrder-TGU0008-20260107-0001               │     │
│  │ • retailer_code, sales_code, lat/long, business_unit           │     │
│  └────────────────────────────────────────────────────────────────┘     │
│                              │                                           │
│                              ▼                                           │
│  ┌────────────────────────────────────────────────────────────────┐     │
│  │ TGU_tr_ordertake_prod_d_SO (PRODUCT)                           │     │
│  │ ────────────────────────────────────────────────────────────── │     │
│  │ • 1 record per SKU per DETAIL                                  │     │
│  │ • SKU, quantity, price, discount, PPN                          │     │
│  │ • Harga dari tgu_ms_product_Business.SKU_Hargajual_pcs         │     │
│  └────────────────────────────────────────────────────────────────┘     │
│                                                                          │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## Price Calculation Flow

```
┌─────────────────────────────────────────────────────────────────────────┐
│                      PRICE CALCULATION                                   │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                          │
│  ┌──────────────┐   ┌─────────────────────────────────────────────────┐ │
│  │   CSV Data   │   │  SQL Server - tgu_ms_product_Business           │ │
│  │ ──────────── │   │ ─────────────────────────────────────────────── │ │
│  │ order_qty    │   │ SKU_Hargajual_pcs (lookup by SKU + Business)    │ │
│  │ inv_discount │   └─────────────────────────────────────────────────┘ │
│  └──────────────┘                                                        │
│          │                              │                                │
│          └──────────┬───────────────────┘                                │
│                     ▼                                                    │
│  ┌─────────────────────────────────────────────────────────────────────┐│
│  │                     CALCULATION                                      ││
│  │ ─────────────────────────────────────────────────────────────────── ││
│  │ order_price      = price_per_pcs × order_qty                        ││
│  │ discount_val     = order_price × (discount_percent / 100)           ││
│  │ after_discount   = order_price - discount_val                       ││
│  │ ppn_val          = after_discount × 0.11  (11%)                     ││
│  │ total_after_ppn  = after_discount + ppn_val                         ││
│  └─────────────────────────────────────────────────────────────────────┘│
│                     │                                                    │
│                     ▼                                                    │
│  ┌─────────────────────────────────────────────────────────────────────┐│
│  │             TGU_tr_ordertake_prod_d_SO                              ││
│  │ ─────────────────────────────────────────────────────────────────── ││
│  │ order_qty_pcs          = qty dari CSV                               ││
│  │ order_price            = harga per pcs (dari lookup)                ││
│  │ discount_percent       = diskon dari CSV                            ││
│  │ discount_val           = nilai diskon (calculated)                  ││
│  │ ppn_value              = 11                                         ││
│  │ ppn_val                = nilai PPN (calculated)                     ││
│  │ order_total_value_after_disc_ppn = total akhir                      ││
│  └─────────────────────────────────────────────────────────────────────┘│
│                                                                          │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## Unit Bisnis Selection Flow

```
┌─────────────────────────────────────────────────────────────────────────┐
│                   UNIT BISNIS SELECTION (SO-Level)                       │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                          │
│  SO: SO-12345 dengan 4 SKU                                               │
│  ├── SKU A → Heinz: 100, HP: 0                                          │
│  ├── SKU B → Heinz: 50,  HP: 0                                          │
│  ├── SKU C → Heinz: 0,   HP: 80  ← ADA DI HP!                           │
│  └── SKU D → Heinz: 200, HP: 0                                          │
│                                                                          │
│                     ↓ DECISION                                           │
│                                                                          │
│  Karena SKU C punya stock di Heinz Project:                              │
│  ┌─────────────────────────────────────────────────────────────────────┐│
│  │ SELURUH SO → preferred_unit_bisnis = "Heinz Project"                ││
│  │                                                                      ││
│  │ available_stock (dengan fallback):                                   ││
│  │ • SKU A → HP=0, fallback ke Heinz → 100                             ││
│  │ • SKU B → HP=0, fallback ke Heinz → 50                              ││
│  │ • SKU C → HP=80 → 80                                                ││
│  │ • SKU D → HP=0, fallback ke Heinz → 200                             ││
│  └─────────────────────────────────────────────────────────────────────┘│
│                                                                          │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## Notifications

### Sync Actions

| Event              | Notification                                  |
| ------------------ | --------------------------------------------- |
| Mulai proses       | 🔄 Memproses... Mengirim X record ke RCM      |
| Berhasil           | ✅ Berhasil Dikirim ke RCM (HEAD/DETAIL/PROD) |
| Gagal              | ❌ Gagal Mengirim ke RCM (error detail)       |
| Tidak ada SO valid | ⚠️ Tidak ada SO valid                         |

### Bulk Actions

| Event             | Notification                                  |
| ----------------- | --------------------------------------------- |
| Set Heinz Project | ✅ Unit Bisnis Diubah - X SO ke Heinz Project |
| Set Heinz         | ✅ Unit Bisnis Diubah - X SO ke Heinz         |
| Reset             | 🔄 Unit Bisnis Direset                        |

---

## Contoh Real

### Input: 1 SO dengan 1 Retailer, 6 SKU

| so_number           | retailer | SKU    | qty | discount |
| ------------------- | -------- | ------ | --- | -------- |
| SO/CRC/20/112134-HH | K18712   | 150308 | 5   | 0%       |
| SO/CRC/20/112134-HH | K18712   | 150309 | 3   | 0%       |
| SO/CRC/20/112134-HH | K18712   | 150328 | 10  | 5%       |
| SO/CRC/20/112134-HH | K18712   | 150329 | 2   | 0%       |
| SO/CRC/20/112134-HH | K18712   | 100201 | 8   | 0%       |
| SO/CRC/20/112134-HH | K18712   | 100202 | 4   | 0%       |

### Output di RCM:

**HEAD (1 record):**

```
order_code_h: TGU0008-TOr-202601-0001
so_number: SO/CRC/20/112134-HH
```

**DETAIL (1 record - single business unit):**

```
order_code_d: TransOrder-TGU0008-20260107-0001
order_outlet_code: K18712
order_business_unit: Heinz Project
```

**PRODUCT (6 records):**

```
150308: qty=5, price=4790, total=26,569.95
150309: qty=3, price=3500, total=11,655.00
...
```
