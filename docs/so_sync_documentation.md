# Dokumentasi SO Sync ke RCM (3 Tabel)

**Last Updated:** 2026-01-23

## Changelog

| Date | Update |
|------|--------|
| 2025-01-21 | Initial documentation |
| 2026-01-23 | Updated Credit Limit source dari `retailer_company_principal` |
| 2026-01-23 | Added implementation status & method references |

## Ringkasan

Sync data Sales Order dari CSV lokal ke 3 tabel RCM SQL Server (import_lucia):

1. **TGU_tr_ordertake_sales_h** (HEAD) - 1 per SO
2. **TGU_tr_ordertake_sales_d** (DETAIL) - 1 per retailer dalam SO
3. **TGU_tr_ordertake_prod_d** (PRODUCT) - 1 per SKU per retailer

---

## Business Flow Overview

### Flow 1: Taking Order → Approval → Invoice
```
CSV Import → DOME (Staging) → Taking Order (RCM) → Approval → Invoice
                                    ↓
                           Credit Check validation
```

### Flow 2: Direct Invoice Import (Bypass Taking Order)
```
CSV Import → DOME (Staging) → Direct Invoice (RCM)
```

---

## Special Retailer Feature

Beberapa retailer ditandai sebagai **Special Retailer** di RCM (`tgu_ms_retailer.special_retail = 1`).

### Karakteristik Special Retailer:
- **Skip Validation**: Tidak perlu validasi SKU, Stock, Credit Limit
- **Record Only**: Data hanya dicatat untuk referensi, tidak diproses ke Taking Order
- **UI Display**: Ditampilkan dengan badge khusus di DOME

### Kolom Terkait:
- RCM: `tgu_ms_retailer.special_retail` (BIT: 1 = Special, 0 = Regular)
- DOME: `so_heads.is_special_retailer` (cached from RCM during import)

### Tabs Filter di SO List:
| Tab | Filter |
|-----|--------|
| Semua | Semua data |
| Special | `is_special_retailer = true` |
| Regular | `is_special_retailer = false` + valid |
| Invalid | `is_special_retailer = false` + invalid |

---

## Contoh Data Real

### INPUT: 1 SO dengan 3 Retailer berbeda

| so_number | retailer_code  | SKU                                                           |
| --------- | -------------- | ------------------------------------------------------------- |
| SO-0062   | DAI-13780-7420 | 1107481, 1107480, 1101312, 1101316, 1101310, 1101318, 1018357 |
| SO-0062   | DAI-13780-8683 | 1018357                                                       |
| SO-0062   | DAI-13780-0060 | 1018357                                                       |

---

### OUTPUT: 3 Tabel RCM

#### 1️⃣ sales_h (1 record)

```
order_code_h: TGU0011-TOr-202512-0062
order_total_call: 605406
```

#### 2️⃣ sales_d (3 records)

| order_code_d                        | order_outlet_code |
| ----------------------------------- | ----------------- |
| TransOrder-TGU0011-251215-0062-0000 | DAI-13780-7420    |
| TransOrder-TGU0011-251215-0062-0001 | DAI-13780-8683    |
| TransOrder-TGU0011-251215-0062-0002 | DAI-13780-0060    |

#### 3️⃣ prod_d (9 records)

| order_code_d  | order_prod_code (SKU) |
| ------------- | --------------------- |
| ...-0062-0000 | 1107481               |
| ...-0062-0000 | 1107480               |
| ...-0062-0000 | 1101312               |
| ...-0062-0000 | 1101316               |
| ...-0062-0000 | 1101310               |
| ...-0062-0000 | 1101318               |
| ...-0062-0000 | 1018357               |
| ...-0062-0001 | 1018357               |
| ...-0062-0002 | 1018357               |

---

## Diagram Hubungan

```
HEAD (1 record)
order_code_h: TGU0011-TOr-202512-0062
    │
    ├── DETAIL-0000 (retailer: 7420) ── PRODUCT x7
    │
    ├── DETAIL-0001 (retailer: 8683) ── PRODUCT x1
    │
    └── DETAIL-0002 (retailer: 0060) ── PRODUCT x1
```

---

## Mapping Kolom

| RCM Kolom                  | Sumber                                                |
| -------------------------- | ----------------------------------------------------- |
| `order_code_h`             | Generated: `{area}-TOr-{YYYYMM}-{XXXX}`               |
| `order_code_d`             | Generated: `TransOrder-{area}-{YYMMDD}-{XXXX}-{XXXX}` |
| `order_outlet_code`        | CSV `retailer_code`                                   |
| `order_prod_code`          | CSV `principal_stock_keeping_unit`                    |
| `order_qty_pcs`            | CSV `order_quantity`                                  |
| `order_price`              | CSV `invoice_amt`                                     |
| `order_latitude/longitude` | Dari `tgu_ms_retailer`                                |
| `order_business_unit`      | Dipilih user saat sync                                |

---

## Cara Penggunaan

1. Import CSV → halaman Sales Orders
2. Validasi SKU
3. Klik **Kirim ke RCM** → pilih **Area** + **Business Unit**
4. SO dengan status `sent` tidak tampil lagi

---

## Queue Configuration

SO Import menggunakan queue **terpisah** dari queue default untuk menghindari blocking proses lain.

### Konfigurasi Queue di Importer

```php
// app/Filament/Imports/SoHeadImporter.php
public function getJobConnection(): ?string
{
    return 'database';  // Menggunakan database queue
}

public function getJobQueue(): ?string
{
    return 'imports';   // Queue name khusus untuk import
}

public function getJobRetryUntil(): ?CarbonInterface
{
    return now()->addMinutes(30);  // Retry sampai 30 menit
}
```

### Menjalankan Queue Worker

#### Local Development

```bash
# Jalankan queue untuk default saja
php artisan queue:work database --queue=default

# Jalankan queue untuk imports saja (SO Import)
php artisan queue:work database --queue=imports

# Atau gabung keduanya
php artisan queue:work database --queue=default,imports
```

#### Production/VPS dengan Supervisor

Buat file config di `/etc/supervisor/conf.d/dome-worker.conf`:

```ini
[program:dome-queue-default]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/dome/artisan queue:work database --queue=default --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
numprocs=1
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/dome/storage/logs/queue-default.log

[program:dome-queue-imports]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/dome/artisan queue:work database --queue=imports --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
numprocs=1
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/dome/storage/logs/queue-imports.log
```

Kemudian jalankan:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start dome-queue-default:*
sudo supervisorctl start dome-queue-imports:*
```

#### Docker (Optional)

Tambahkan service di `docker-compose.yml`:

```yaml
queue-worker:
    build: .
    command: php artisan queue:work database --queue=default,imports --sleep=3 --tries=3
    depends_on:
        - postgres
    volumes:
        - .:/var/www/html
    restart: unless-stopped
```

> ⚠️ **Penting**: Jika hanya menjalankan `php artisan queue:work` tanpa `--queue=imports`, maka job import SO **tidak akan diproses**!

---

## Files Terkait

-   `app/Services/SoSyncService.php`
-   `app/Models/SqlServer/OrdertakeSalesH.php`
-   `app/Models/SqlServer/OrdertakeSalesD.php`
-   `app/Models/SqlServer/OrdertakeProdD.php`
-   `app/Filament/Imports/SoHeadImporter.php`

---

## Invoice Structure (Lucia → Invoice Out)

### Relasi Tabel Invoice

```
tgu_tr_invoice_d (Invoice Master - Lucia)
    │
    │ inv_invoice_number (e.g. IN/CRC/19/009307)
    │
    ▼
TGU_tr_invoice_out_h (Invoice Out Header)
    │
    ├── TGU_tr_invoice_out_d (Detail per SKU)
    │   - distributor_stock_keeping_unit
    │   - unit_quantity, unit_price
    │   - gross_value, net_value
    │
    └── TGU_tr_invoice_out_d_invoice (Detail Invoice link)
        - inv_valueawal, inv_valuesisa, inv_valueact
```

### Format Invoice Code

| Table | Format | Example |
|-------|--------|--------|
| `tgu_tr_invoice_d` | `INV-YYYYMM-XXXX` | INV-201910-0445 |
| `TGU_tr_invoice_out_h` | `INVP-YYYYM-XXXX` | INVP-20191-0024 |

### Key Join

```sql
-- Link Invoice Master ke Invoice Out
SELECT d.*, o.*
FROM tgu_tr_invoice_d d
INNER JOIN TGU_tr_invoice_out_h o 
    ON d.inv_invoice_number = o.invoice_number
```

### Perbedaan Tabel

| Tabel | Kegunaan | Records |
|-------|----------|--------|
| `tgu_tr_invoice_d` | Invoice internal (source Outstanding) | 347K+ |
| `TGU_tr_invoice_out_h` | Invoice keluar ke Driver/Sales | 11K+ |

---

## Credit Limit & Outstanding Calculation

### Overview

Untuk retailer dengan tipe **Credit** (bukan Cash), sistem melakukan validasi Credit Limit sebelum order bisa diproses.

**Status Implementasi:** ✅ **FULLY IMPLEMENTED** (23 Jan 2026)

### Sumber Data

#### 1. Credit Limit
```
Table: retailer_company_principal
Column: credit_limit (varchar → perlu CAST ke DECIMAL)
Join: retailer_code_com = tgu_ms_retailer.code
Filter: active = 'TRUE'

Note: Sebelumnya direncanakan dari tgu_ms_retailer.credit_limit,
      tetapi data valid ada di retailer_company_principal (98.3% coverage)
```

#### 2. Store Type (Tipe Toko)
```
Table: tgu_ms_retailer
Column: sales_attribute
Values: 'Cash' / 'Credit'
Purpose: Menentukan apakah perlu credit check
```

#### 3. Outstanding (Piutang Belum Lunas)
```
Table: tgu_tr_invoice_d
Formula: SUM(inv_value - ISNULL(inv_valuepay, 0)) WHERE inv_statuspay = '01'

Status codes:
- '01' = Belum Lunas (Unpaid) → Included in Outstanding
- '02' = Lunas (Paid) → Not included
```

### Credit Check Logic

```sql
-- Validate Credit Limit
-- 1. Check if store is Credit type (skip Cash stores)
IF sales_attribute = 'Cash' THEN
    → ALLOW (no credit check needed)
END

-- 2. Get Credit Limit from retailer_company_principal
SELECT CAST(credit_limit AS DECIMAL(18,2)) as credit_limit
FROM retailer_company_principal 
WHERE retailer_code_com = @retailer_code 
  AND active = 'TRUE'

-- 3. Outstanding per Retailer
SELECT SUM(ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0)) as outstanding
FROM tgu_tr_invoice_d
WHERE inv_retailer_code = @retailer_code
  AND inv_statuspay = '01'

-- 4. Credit Check Formula
IF (credit_limit - outstanding - new_order_value) >= 0 THEN
    → APPROVE (Sisa limit cukup)
ELSE
    → REJECT (Over Limit) dengan detail breakdown
END
```

### Example

| Retailer | Store Type | Credit Limit | Outstanding | New Order | Remaining | Status |
|----------|------------|--------------|-------------|-----------|-----------|--------|
| DAI-001  | Credit     | 10,000,000   | 7,000,000   | 2,000,000 | 1,000,000 | ✅ OK |
| DAI-002  | Credit     | 5,000,000    | 4,500,000   | 1,000,000 | -500,000  | ❌ Over |
| DAI-003  | Cash       | -            | -           | 5,000,000 | -         | ✅ Skip (Cash) |

### Implementation Details

**File:** `app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php`

**Methods:**
- `loadCreditLimitData()` - Batch load credit limit data
- `getCreditLimitData()` - Get single retailer credit limit
- `getStoreType()` - Get store type (Cash/Credit)
- `validateCreditLimit()` - Full validation with formula

**UI Columns (hidden by default):**
- `credit_limit` - Shows retailer credit limit
- `sisa_limit` - Shows remaining limit after outstanding + order

**Actions with validation:**
- `sendOne` - Single SO send with credit check
- `sendSelected` - Bulk SO send with credit check

**See Also:** [ar-gantungan-feature.md](ar-gantungan-feature.md#credit-limit-validation)

---

## Payment Tracking

### Overview

**Semua payment melewati GERBANG KASIR**. Payment records tersimpan dalam hierarki:

1. `tgu_tr_invsales_pay_h/d` - Payment master (batch)
2. `tr_acc_transaksi_kasir_branch_closing` - Kasir Gateway (header)
3. `kasir_..._invoice_*` - Detail per metode pembayaran

### Payment Master Tables

#### tgu_tr_invsales_pay_h (Header - 27K records)
Batch payment header.

| Column | Description |
|--------|-------------|
| `invsales_code` | PK - Format: INP-YYYYMM-XXXX |
| `invsales_Invfrom` | Driver / Sales / Sales and Driver |
| `invsales_type` | Cash, Bukti Transfer, Giro, Dompet |
| `invsales_closing1/2` | Link ke kasirbranchclosing_code |

#### tgu_tr_invsales_pay_d (Detail - 1.06M records)
Payment per invoice.

| Column | Description |
|--------|-------------|
| `invsales_code` | FK to header |
| `inv_code` | Link ke tgu_tr_invoice_d |
| `inv_invoice_number` | Link ke tgu_tr_invoice_d |
| `invsales_from` | **DRIVER** / **SALES** / NONE |
| `inv_type` | Cash, Dompet, Bukti Transfer, Giro |
| `inv_value` | Invoice value |
| `value_faktur_cash` | Cash payment |
| `inv_value_giro` | Giro payment |
| `inv_closingcode` | Link ke kasirbranchclosing_code |

**Payment by Source:**
| invsales_from | Records | Total Value |
|---------------|---------|-------------|
| NONE | 853,080 | Rp 421.9B |
| **Driver** | 147,507 | Rp 23.6B |
| **Sales** | 60,761 | Rp 64.5B |

### Kasir Gateway

#### tr_acc_transaksi_kasir_branch_closing (Header - 7.9K records)
Gateway untuk semua payment.

| Column | Description |
|--------|-------------|
| `kasirbranchclosing_code` | PK - Format: TGU00XX-CC-YYYYMM-XXXX |
| `kasirbranchclosing_datetime_opening` | Waktu buka kasir |
| `kasirbranchclosing_datetime_closing` | Waktu tutup kasir |
| `kasirbranchclosing_operator_*` | Nama operator |
| Various `saldo_*` columns | Summary per kategori |

### Payment Categories

#### 1. Invoice IN - DRIVER Payments (Cash Delivery)
**Biasanya: CASH** - Customer bayar langsung ke Driver saat delivery.

| Table | Metode | Records |
|-------|--------|--------|
| `kasir_...invoice_in_driver_cash` | Cash | **754,268** |
| `kasir_...invoice_in_driver_giro` | Giro | 179 |
| `kasir_...invoice_in_driver_TF` | Transfer | 7,286 |
| `kasir_...invoice_in_driver_credit` | Credit | 200,413 |
| `kasir_...invoice_in_driver_dompet` | E-Wallet | 115,767 |

**Link**: `kasirbranchclosing_invcode` = `tgu_tr_invoice_d.inv_code`

#### 2. Invoice OUT - SALES Payments (Credit Collection)
**Biasanya: CREDIT** - Sales menagih ke Customer.

| Table | Metode | Records |
|-------|--------|--------|
| `kasir_...invoice_out_sales_cash` | Cash | **133,840** |
| `kasir_...invoice_out_sales_giro` | Giro | 1,843 |
| `kasir_...invoice_out_sales_TF` | Transfer | 4,551 |
| `kasir_...invoice_out_sales_bayarsebagian` | Partial | 14,340 |
| `kasir_...invoice_out_sales_taktertagih` | Bad Debt | **89,621** |

**Link**: `kasirbranchclosing_invcode` = `tgu_tr_invoice_d.inv_code`

#### 3. LUCIA Payments (Direct Internal)
Pembayaran untuk invoice internal (Lucia system).

| Table | Metode | Records |
|-------|--------|--------|
| `kasir_...invoice_lucia_cash` | Cash | 85,645 |
| `kasir_...invoice_lucia_giro` | Giro | 0 |
| `kasir_...invoice_lucia_TF` | Transfer | 0 |

**Link**: `kasirbranchclosing_reference` = `tgu_tr_invoice_d.inv_invoice_number`

### Kolom Penting

**Driver/Sales Payments:**
```
kasirbranchclosing_code          → Kode closing kasir
kasirbranchclosing_invcode       → LINK to inv_code (INV-YYYYMM-XXXX)
kasirbranchclosing_invinvoicenumber → Invoice number reference
kasirbranchclosing_value         → Jumlah pembayaran
```

**Lucia Payments:**
```
kasirbranchclosing_code          → Kode closing kasir
kasirbranchclosing_invcode       → Internal code (PLC-YYYYMM-XXXX)
kasirbranchclosing_reference     → LINK to inv_invoice_number
kasirbranchclosing_paymentvalue  → Jumlah pembayaran
```

### Complete Payment Flow Diagram

```
┌─────────────────────────────────────────────────────────────────────────┐
│               COMPLETE PAYMENT FLOW via KASIR                           │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  tgu_tr_invoice_d (Master Invoice - 347K)                              │
│        │ inv_statuspay = '01' (Belum Lunas)                            │
│        │                                                                │
│        ▼                                                                │
│  ┌─────────────────────────────────────────────────────────────────┐   │
│  │      tgu_tr_invsales_pay_h (PAYMENT BATCH - 27K)               │   │
│  │      tgu_tr_invsales_pay_d (PAYMENT DETAIL - 1.06M)            │   │
│  │  ┌───────────────────────────────────────────────────────────┐ │   │
│  │  │ inv_closingcode ─────────────────────────────────────────►│ │   │
│  │  │ invsales_from: Driver (147K) / Sales (60K) / NONE (853K)  │ │   │
│  │  └───────────────────────────────────────────────────────────┘ │   │
│  └─────────────────────────────────────────────────────────────────┘   │
│        │                                                                │
│        ▼                                                                │
│  ╔═════════════════════════════════════════════════════════════════╗   │
│  ║  tr_acc_transaksi_kasir_branch_closing (KASIR GATEWAY - 7.9K)   ║   │
│  ║  kasirbranchclosing_code = Primary Key                          ║   │
│  ╚═════════════════════════════════════════════════════════════════╝   │
│        │                                                                │
│        ├─────────────────┬─────────────────┬─────────────────┐         │
│        ▼                 ▼                 ▼                 ▼         │
│  ┌──────────────┐ ┌──────────────┐ ┌──────────────┐ ┌──────────────┐  │
│  │ DRIVER IN    │ │ SALES OUT    │ │ LUCIA        │ │ OTHER        │  │
│  │ (CASH)       │ │ (CREDIT)     │ │ (DIRECT)     │ │ (transfer,   │  │
│  │              │ │              │ │              │ │  advance)    │  │
│  │ cash: 754K   │ │ cash: 133K   │ │ cash: 85K    │ │              │  │
│  │ giro: 179    │ │ giro: 1.8K   │ │              │ │              │  │
│  │ TF: 7K       │ │ TF: 4.5K     │ │              │ │              │  │
│  │ credit: 200K │ │ partial: 14K │ │              │ │              │  │
│  │ dompet: 115K │ │ bad debt:89K │ │              │ │              │  │
│  └──────────────┘ └──────────────┘ └──────────────┘ └──────────────┘  │
│        │                 │                 │                           │
│        └─────────────────┴─────────────────┘                           │
│                          │                                              │
│                          ▼                                              │
│                 Update inv_valuepay                                     │
│                          │                                              │
│                          ▼                                              │
│         IF inv_valuepay >= inv_value THEN                              │
│             inv_statuspay = '02' (Lunas)                               │
│             Outstanding -= paid_amount                                  │
│         END                                                             │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

### Payment Business Rules

| Scenario | Payment Source | Typical Method |
|----------|---------------|----------------|
| Cash delivery | **Driver** | Cash, Dompet |
| Credit collection | **Sales** | Cash, Giro, TF |
| Direct payment | Lucia | Cash |
| Partial payment | Sales | bayarsebagian |
| Uncollectable | Sales | taktertagih (Bad Debt) |

---

## Store Type (Tipe Toko)

### Source

```
Table: tgu_ms_retailer
Column: sales_attribute (varchar 500)
```

### Values

| sales_attribute | Meaning | Credit Check |
|-----------------|---------|--------------|
| `Cash` | Pembayaran tunai | ❌ No |
| `Credit` | Pembayaran kredit | ✅ Yes |
| `CASH/ TRANSFER` | Tunai atau transfer | ❌ No |
| `0` atau `NONE` | Tidak ditentukan | ⚠️ TBD |

### Display in DOME

- Ditampilkan di kolom **Tipe Toko** pada tabel SO
- Query langsung dari RCM: `tgu_ms_retailer.sales_attribute`
- Di-cache saat import untuk performance

---

## Validation Flags

### Kolom Validasi di so_heads

| Column | Description | Source |
|--------|-------------|--------|
| `is_retailer_valid` | Retailer exists in RCM | `tgu_ms_retailer.code` |
| `is_business_name_valid` | Business name matches | `tgu_ms_retailer.business_name` |
| `is_sku_valid` | SKU exists & has price | `TGU_ms_product_price` |
| `is_special_retailer` | Special retailer flag | `tgu_ms_retailer.special_retail` |

### Validation Rules

| Condition | Action | Status |
|-----------|--------|--------|
| `is_special_retailer = true` | Skip all validation, record only | ✅ Implemented |
| `is_retailer_valid = false` | Block sync | ✅ Implemented |
| `is_sku_valid = false` | Block sync | ✅ Implemented |
| Stock < Order Qty | Warning (configurable) | ⏳ Planned |
| Credit Over Limit (Credit store) | Block sync with detailed breakdown | ✅ Implemented |
| Blacklist / Bad Debtor | Block sync | ⏳ Planned |

---

## Database Connections

| Connection | Database | Usage |
|------------|----------|-------|
| `mysql` | dome | Local staging, so_heads |
| `sqlsrv_tgu` | RCM SQL Server | Master data, Taking Order, Invoice |
| `mysql_hr` | HR Database | User lookup (optional) |

---

## Related Documentation

- [so_sync_schema.dbml](so_sync_schema.dbml) - Database schema diagram
- [so_sync_flow.md](so_sync_flow.md) - Detailed sync flow
- [so_sync_logic.md](so_sync_logic.md) - Business logic details

