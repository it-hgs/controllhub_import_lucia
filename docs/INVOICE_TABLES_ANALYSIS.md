# Analisis 4 Tabel Invoice SQL Server RCM

**Tanggal:** 3 Februari 2026  
**Tujuan:** Menganalisis perbedaan struktur tabel invoice untuk menentukan target sync dari DOME

---

## 📊 OVERVIEW

### Record Counts

| Tabel | Records | Purpose |
|-------|---------|---------|
| **tgu_tr_invoice_h_import** | 1,066,675 | Header invoice import (dari DOME) |
| **tgu_tr_invoice_h** | 38,835 | Header invoice (Internal RCM) |
| **tgu_tr_invoice_d_import** | 8,342,469 | Detail invoice import (per SKU) |
| **tgu_tr_invoice_d** | 347,142 | Detail invoice (Outstanding/Payment) |

### Kesimpulan Awal

Dari jumlah records:
- `tgu_tr_invoice_h_import` >> `tgu_tr_invoice_h` (1M vs 38K)
- `tgu_tr_invoice_d_import` >> `tgu_tr_invoice_d` (8.3M vs 347K)

**Pola:**
- Tabel `_import` adalah **INPUT** dari external system (DOME, Lucia)
- Tabel tanpa suffix adalah tabel **INTERNAL** RCM untuk operasional

---

## 🔍 ANALISIS DETAIL PER TABEL

## 1. tgu_tr_invoice_h_import (HEADER IMPORT)

### Karakteristik
- **52 kolom** - Tabel paling kompleks
- **1,066,675 records** - Banyak invoice masuk
- **Purpose:** Penampung invoice dari external system

### Key Columns

#### A. Identifikasi (Required)
```sql
invimp_code              varchar(50)   NOT NULL  -- PK: Code unik per invoice
invoice_number           varchar(200)  NOT NULL  -- Invoice number (IN/XXX/20/XXXXXX)
sales_order_number       varchar(200)  NULL      -- SO number (SO/XXX/20/XXXXXX-HH)
retailer_code            varchar(200)  NULL      -- Kode toko
retailer_name            varchar(200)  NULL      -- Nama toko
```

#### B. Tanggal & Status
```sql
invoice_date             datetime      NULL      -- Tanggal invoice
sales_order_date         datetime      NULL      -- Tanggal SO
delivered_date           datetime      NULL      -- Tanggal delivered
proof_of_delivery_date   datetime      NULL      -- Tanggal POD
last_updated_at          datetime      NULL      -- Last update
```

#### C. Financial
```sql
invoice_discount         money         NULL      -- Discount invoice
invoice_discrepancy      money         NULL      -- Discrepancy
promotional_discount     money         NULL      -- Promo discount
net_value                money         NULL      -- Total net value
line_count               money         NULL      -- Jumlah line items
```

#### D. Metadata RCM
```sql
rec_comcode              varchar(50)   NOT NULL  -- Company code
rec_areacode             varchar(50)   NOT NULL  -- Area code
rec_usercreated          varchar(50)   NOT NULL  -- User created
rec_datecreated          datetime      NOT NULL  -- Date created
rec_status               char(1)       NOT NULL  -- Record status (1=Active, 0=Deleted)
```

#### E. Tracking & Status (Specific)
```sql
branch_code              varchar(50)   NULL      -- Branch code
status                   varchar(50)   NULL      -- Status invoice
status_operasi           varchar(50)   NULL      -- Status operasional
client                   varchar(50)   NULL      -- Client info
client_status            varchar(50)   NULL      -- Client status
Dispatch_to              varchar(50)   NULL      -- Dispatch target
generator_code_print     varchar(200)  NULL      -- Code untuk print
status_invoice_jasa      char(2)       NULL      -- Status invoice jasa
```

### 💡 Insight
**Tabel ini adalah TARGET UTAMA untuk sync dari DOME!**
- Struktur lengkap untuk menampung semua data invoice
- Sudah ada 1M+ records (proven system)
- Support metadata lengkap (dates, status, financial)

---

## 2. tgu_tr_invoice_h (HEADER INTERNAL)

### Karakteristik
- **21 kolom** - Lebih sederhana
- **38,835 records** - Hanya 3.6% dari import
- **Purpose:** Internal RCM untuk operasional/validasi

### Key Columns

#### A. Identifikasi
```sql
inv_code                 varchar(50)   NOT NULL  -- PK: Invoice code internal
inv_invplancode          varchar(50)   NULL      -- Plan code
inv_desc                 varchar(200)  NULL      -- Description
inv_salescode            varchar(50)   NULL      -- Sales code
inv_branchcode           varchar(50)   NULL      -- Branch code
```

#### B. Financial & Payment
```sql
inv_total                money         NULL      -- Total invoice
inv_totalsisa            money         NULL      -- Sisa pembayaran
inv_totalbayar           money         NULL      -- Total dibayar
inv_valuevalidation      money         NULL      -- Value validation
inv_totalvaluegiro       money         NULL      -- Total giro
inv_cash                 money         NULL      -- Cash payment
inv_giro                 money         NULL      -- Giro payment
inv_epay                 money         NULL      -- E-payment
```

### 💡 Insight
**Tabel ini adalah INTERNAL RCM - BUKAN TARGET SYNC**
- Digunakan untuk payment tracking internal
- Records jauh lebih sedikit (filtered)
- Kemungkinan di-populate dari `tgu_tr_invoice_h_import`

---

## 3. tgu_tr_invoice_d_import (DETAIL IMPORT)

### Karakteristik
- **31 kolom** - Detail per SKU
- **8,342,469 records** - Banyak line items
- **Purpose:** Detail invoice per SKU dari external

### Key Columns

#### A. Identifikasi (Required)
```sql
invimp_code              varchar(50)   NOT NULL  -- FK to tgu_tr_invoice_h_import
invoice_number           varchar(200)  NOT NULL  -- Invoice number
invimp_no                int           NOT NULL  -- Line number (sequence)
line_number              int           NULL      -- Line number from CSV
```

#### B. Product & Quantity
```sql
distributor_stock_keeping_unit  varchar(50)  NULL  -- SKU/DSKU
unit_quantity            int           NULL      -- Quantity in units
eaches_quantity          varchar(200)  NULL      -- Quantity in eaches
unit                     varchar(200)  NULL      -- Unit type (CTN, PCS)
```

#### C. Pricing
```sql
unit_price               money         NULL      -- Price per unit
gross_value              money         NULL      -- Gross value
discount_percentage      varchar(200)  NULL      -- Discount %
net_value                money         NULL      -- Net value after discount
```

#### D. COGS (Cost Analysis)
```sql
margin                   money         NULL      -- Margin
harga_beli               money         NULL      -- Purchase price
cogs                     money         NULL      -- Cost of Goods Sold
cogs_harga_terakhir_pcs  money         NULL      -- COGS by last price (PCS)
cogs_harga_terakhir_ctn  money         NULL      -- COGS by last price (CTN)
cogs_by_price_list_pcs   money         NULL      -- COGS by price list (PCS)
cogs_invoice             money         NULL      -- COGS for invoice
```

### 💡 Insight
**Tabel ini adalah TARGET DETAIL untuk sync dari DOME!**
- Satu invoice bisa punya banyak line items (avg ~8 lines per invoice)
- Support COGS calculation yang kompleks
- Relasi ke header: `invimp_code` ↔ `tgu_tr_invoice_h_import.invimp_code`

---

## 4. tgu_tr_invoice_d (DETAIL INTERNAL)

### Karakteristik
- **32 kolom** - Similar dengan import tapi different purpose
- **347,142 records** - Outstanding invoices
- **Purpose:** AR tracking dan payment

### Key Columns

#### A. Identifikasi
```sql
inv_code                 varchar(50)   NOT NULL  -- PK: Invoice code
inv_invoice_number       varchar(50)   NOT NULL  -- Invoice number
inv_sales_order_number   varchar(50)   NULL      -- SO number
inv_retailer_code        varchar(50)   NULL      -- Retailer code
inv_type                 varchar(50)   NULL      -- Type
```

#### B. Dates
```sql
inv_invoice_date         datetime      NULL      -- Invoice date
inv_sales_order_date     datetime      NOT NULL  -- SO date (required!)
inv_checkdate            datetime      NULL      -- Check/Giro date
```

#### C. Payment Tracking
```sql
inv_value                money         NULL      -- Invoice value
inv_valuepay             money         NULL      -- Value paid
inv_repay                money         NULL      -- Repayment
inv_statuspay            varchar(50)   NULL      -- Payment status
inv_status               varchar(50)   NULL      -- General status
inv_status_tagihan       varchar(50)   NULL      -- Billing status
inv_status_confirm       varchar(50)   NULL      -- Confirmation status
```

#### D. Payment Methods
```sql
inv_checkno              varchar(50)   NULL      -- Check number
inv_Bankcode             varchar(50)   NULL      -- Bank code
inv_valuegiro            money         NULL      -- Giro value
inv_e_pay                money         NULL      -- E-payment
```

#### E. Location
```sql
inv_latitude             varchar(50)   NULL      -- GPS latitude
inv_longitude            varchar(50)   NULL      -- GPS longitude
inv_poc                  varchar(50)   NULL      -- POC (Proof of Collection?)
```

### 💡 Insight
**Tabel ini untuk AR/OUTSTANDING - BUKAN TARGET SYNC**
- Digunakan untuk tracking payment dan collections
- Records yang masih outstanding/unpaid
- Banyak kolom payment tracking (giro, bank, epay, etc.)

---

## 🎯 KESIMPULAN & REKOMENDASI

### Perbedaan Utama

| Aspek | _import Tables | Non-import Tables |
|-------|----------------|-------------------|
| **Purpose** | Data intake from external | Internal operations |
| **Volume** | Sangat besar (1M+, 8M+) | Lebih kecil (38K, 347K) |
| **Columns** | Lebih banyak, detail | Lebih fokus, essential |
| **Target Sync** | ✅ **YES** | ❌ NO |
| **Data Flow** | External → RCM | RCM Internal |

### Target Tables untuk DOME

#### ✅ SYNC KE SINI:

**1. tgu_tr_invoice_h_import** (Header)
- **Kolom wajib:**
  ```
  rec_comcode, rec_areacode, rec_usercreated, rec_datecreated, 
  rec_userupdate, rec_dateupdate, rec_status
  invimp_code, invoice_number
  ```
- **Kolom penting:**
  ```
  sales_order_number, retailer_code, retailer_name,
  invoice_date, sales_order_date, net_value, line_count,
  branch_code, status
  ```

**2. tgu_tr_invoice_d_import** (Detail)
- **Kolom wajib:**
  ```
  rec_comcode, rec_areacode,
  invimp_code, invimp_no, invoice_number
  ```
- **Kolom penting:**
  ```
  line_number, distributor_stock_keeping_unit,
  unit_quantity, unit_price, gross_value, net_value
  ```

#### ❌ JANGAN SYNC KE SINI:

- **tgu_tr_invoice_h** - Internal RCM, diisi dari proses internal
- **tgu_tr_invoice_d** - AR/Outstanding tracking, diisi dari proses internal

---

## 📋 MAPPING DARI so_invoice_h/d KE RCM

### Header Mapping (so_invoice_h → tgu_tr_invoice_h_import)

| DOME (so_invoice_h) | RCM (tgu_tr_invoice_h_import) | Notes |
|---------------------|-------------------------------|-------|
| `invoice_number` | `invoice_number` | Format: INV-{area}-{YYMMDD}-{seq} |
| `order_code_h` | `invimp_code` | Use as PK |
| `so_number` | `sales_order_number` | SO number |
| `retailer_code` | `retailer_code` | Retailer code |
| `business_name` | `retailer_name` | Store name |
| `invoice_date` | `invoice_date` | Invoice date |
| `so_date` | `sales_order_date` | SO date |
| `grand_total` | `net_value` | Total amount |
| `total_items` | `line_count` | Number of SKUs |
| `rec_areacode` | `rec_areacode` | Area code |
| `rec_areacode` | `branch_code` | Branch code (same as area) |
| `invoice_status` | `status` | Status (GENERATED, SENT, etc.) |
| - | `rec_comcode` | Company code (default: 'TGU') |
| - | `rec_usercreated` | User from auth (e.g., 'DOME_SYSTEM') |
| - | `rec_userupdate` | User from auth |
| - | `rec_datecreated` | now() |
| - | `rec_dateupdate` | now() |
| - | `rec_status` | '1' (active) |

### Detail Mapping (so_invoice_d → tgu_tr_invoice_d_import)

| DOME (so_invoice_d) | RCM (tgu_tr_invoice_d_import) | Notes |
|---------------------|-------------------------------|-------|
| `order_code_h` | `invimp_code` | FK to header |
| `invoice_number` (from header) | `invoice_number` | Invoice number |
| `line_number` | `invimp_no` | Line sequence (PK part) |
| `line_number` | `line_number` | Line number |
| `sku` | `distributor_stock_keeping_unit` | Product SKU |
| `quantity` | `unit_quantity` | Order quantity |
| `unit_price` | `unit_price` | Unit price |
| `line_subtotal` | `gross_value` | Subtotal before discount |
| `line_total` | `net_value` | Total after discount |
| `rec_areacode` (from header) | `rec_areacode` | Area code |
| - | `rec_comcode` | Company code (default: 'TGU') |
| - | `type` | Type (default: 'INVOICE' or similar) |

---

## 🚀 IMPLEMENTASI NEXT STEPS

### 1. Create Sync Service

Buat service baru: `app/Services/SoInvoiceRcmSyncService.php`

**Methods:**
```php
public function syncToRcm(int $invoiceHeaderId): array
public function syncBatch(array $invoiceHeaderIds): array
protected function prepareHeaderData($invoiceHeader): array
protected function prepareDetailData($invoiceDetail, $invoiceHeader): array
```

### 2. Update Workflow

```
so_heads → so_invoice_h/d (MySQL) → tgu_tr_invoice_h/d_import (SQL Server)
```

**Trigger:**
- Setelah invoice berhasil dibuat di `so_invoice_h`
- Bisa manual via action button atau auto

### 3. Status Tracking

Update `so_invoice_h` dengan kolom status sync:
- `sync_status`: NOT_SYNCED, SYNCING, SYNCED, FAILED
- `synced_at`: timestamp
- `sync_message`: error message jika gagal

### 4. Validation Rules

**Before Sync:**
- ✅ Invoice sudah GENERATED
- ✅ Retailer valid di `tgu_ms_retailer`
- ✅ Area code valid
- ✅ Semua detail tersedia

---

## 📌 PENTING!

### Field yang Harus Di-generate

1. **invimp_code** - Gunakan `order_code_h` yang sudah ada
2. **rec_comcode** - Default: 'TGU' atau dari config
3. **rec_usercreated** - User yang login atau 'DOME_SYSTEM'
4. **rec_datecreated** - Current timestamp
5. **rec_status** - '1' (active)

### Field yang Optional tapi Berguna

1. **branch_code** - Sama dengan `rec_areacode`
2. **status** - Map dari `invoice_status` di DOME
3. **type** - Default: 'INVOICE' atau 'SO_INVOICE'

---

**Last Updated:** 3 Februari 2026  
**Version:** 1.0  
**Status:** Analysis Complete - Ready for Implementation
