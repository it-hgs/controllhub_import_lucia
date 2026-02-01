# DOME - Arsitektur Aplikasi

## Overview

**DOME (Distribution Operation Management Extension)** adalah aplikasi tambahan (on-top layer) untuk sistem sales dan distribusi yang terintegrasi dengan sistem RCM (Retail Chain Management) yang sudah berjalan.

## Sumber Order (SO)

Sales Order dapat masuk dari dua sumber:

| Sumber           | Deskripsi                                                                 | Alur                        |
| ---------------- | ------------------------------------------------------------------------- | --------------------------- |
| **SO Import**    | Import manual via CSV dari berbagai sumber (Excel, sistem lain)           | CSV → DOME → Validasi → RCM |
| **Handheld RCM** | Sales order langsung dari perangkat Handheld yang terintegrasi dengan RCM | Handheld → RCM (langsung)   |

```
┌─────────────────────────────────────────────────────────────┐
│                     SUMBER SALES ORDER                      │
├─────────────────────────────┬───────────────────────────────┤
│                             │                               │
│      ┌─────────────┐        │        ┌─────────────┐        │
│      │  SO Import  │        │        │  Handheld   │        │
│      │   (CSV)     │        │        │    RCM      │        │
│      └──────┬──────┘        │        └──────┬──────┘        │
│             │               │               │               │
│             ▼               │               │               │
│      ┌─────────────┐        │               │               │
│      │    DOME     │        │               │               │
│      │  (Staging)  │        │               │               │
│      └──────┬──────┘        │               │               │
│             │               │               │               │
│             │ Validasi      │               │               │
│             │ & Sync        │               │               │
│             │               │               │               │
│             ▼               │               ▼               │
│      ┌──────────────────────┴───────────────────────┐       │
│      │                    RCM                       │       │
│      │               (SQL Server)                   │       │
│      └──────────────────────────────────────────────┘       │
└─────────────────────────────────────────────────────────────┘
```

> **Note**: Handheld RCM langsung menulis ke database RCM.
> DOME menangani SO yang masuk via import CSV.

## Arsitektur On-Top

```
┌─────────────────────────────────────────────────────────┐
│                    DOME Application                     │
│                   (Laravel + Filament)                  │
│                                                         │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐     │
│  │  SO Import  │  │  Invoice    │  │   Master    │     │
│  │   Module    │  │   Sync      │  │   Data      │     │
│  └─────────────┘  └─────────────┘  └─────────────┘     │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐     │
│  │ SKU History │  │   Finance   │  │  Warehouse  │     │
│  │   & Export  │  │  Dashboard  │  │  Planning   │     │
│  └─────────────┘  └─────────────┘  └─────────────┘     │
└──────────────────────────┬──────────────────────────────┘
                           │
         ┌─────────────────┼─────────────────┐
         │                 │                 │
         ▼                 ▼                 ▼
┌─────────────┐    ┌─────────────┐    ┌─────────────┐
│   MySQL     │    │ SQL Server  │    │   MySQL     │
│   (Local)   │    │    (RCM)    │    │    (HR)     │
│             │    │             │    │             │
│ - Staging   │    │ - Master    │    │ - User      │
│ - Sessions  │    │ - Trans     │    │ - Auth      │
│ - Queue     │    │ - Stock     │    │             │
└─────────────┘    └─────────────┘    └─────────────┘
```

## Koneksi Database

### 1. MySQL Local (`mysql` - default)

- **Host**: 127.0.0.1:3306
- **Database**: dome
- **Fungsi**: Staging data import, sessions, queue jobs, cache

### 2. SQL Server RCM (`sqlsrv_tgu`)

- **Host**: rcm.hgs.co.id:26452
- **Database**: RCM_DUMMT_TGU_2505 (Dev) / RCM_OL_TGU (Prod)
- **Fungsi**: Database utama sistem distribusi
- **Mode**: READ & WRITE (insert ke tabel transaksi)

### 3. MySQL HR (`mysql_hr`)

- **Host**: tirtagroup.net:3306
- **Database**: tirt3038_ERP
- **Fungsi**: Autentikasi user, data karyawan

---

## Tabel SQL Server (RCM) yang Digunakan

### Master Data

| Tabel                     | Deskripsi                     | Mode |
| ------------------------- | ----------------------------- | ---- |
| `tgu_ms_retailer`         | Master toko/outlet            | READ |
| `tgu_ms_product_Business` | Master produk per unit bisnis | READ |
| `TGU_ms_product_price`    | Harga produk per cabang       | READ |
| `ms_cabang`               | Master cabang/area            | READ |
| `TGU_ms_gudang`           | Master gudang/client          | READ |
| `tgu_ms_rack_internal`    | Master rak gudang             | READ |

### Transaksi Taking Order (DOME Import)

| Tabel                          | Deskripsi            | Mode       | Key Columns |
| ------------------------------ | -------------------- | ---------- | ----------- |
| `TGU_tr_ordertake_sales_h`     | Header Taking Order  | READ/WRITE | order_code_h (PK), retailer_code, sr_code, order_date |
| `TGU_tr_ordertake_sales_d`     | Detail TO per toko   | READ/WRITE | order_code_h + order_code_d (PK), retailer_code |
| `TGU_tr_ordertake_prod_d`      | Detail TO per produk | READ/WRITE | order_code_h + order_code_d + order_prod_code (PK), order_ms_prod, order_qty_pcs |

#### MySQL DOME (Staging & Approval)

| Tabel           | Deskripsi                      | Mode       | Key Columns |
| --------------- | ------------------------------ | ---------- | ----------- |
| `so_heads`      | SO Header Staging              | READ/WRITE | id (PK), so_number (UK), retailer_code, upload_status, approval_status |
| `so_approvals`  | SO Approval Records            | READ/WRITE | id (PK), so_head_id (FK), status, credit_limit, current_ar, is_urgent |

**Workflow Status:**
- `so_heads.upload_status`: `pending` → `sent` → `failed`
- `so_heads.approval_status`: `NULL` → `pending_approval` → `approved`/`rejected`
- `so_approvals.status`: `PENDING` → `APPROVED`/`REJECTED`/`BLOCKED`

**Approval Logic:**
- Credit Limit Check: WARNING only (tetap bisa kirim ke RCM)
- AR/Gantungan Check: BLOCKING (tidak bisa approve jika ada AR dengan `inv_statuspay='01'`)
- All SO require manual approval (no auto-approve)
- SO over credit limit marked as `is_urgent=true`

### Transaksi Invoice

| Tabel                     | Deskripsi                            | Mode       | Records   |
| ------------------------- | ------------------------------------ | ---------- | --------- |
| `tgu_tr_invoice_h_import` | Header invoice import (dari DOME)    | READ/WRITE | -         |
| `tgu_tr_invoice_d_import` | Detail invoice import                | READ/WRITE | -         |
| `tgu_tr_invoice_d`        | Invoice master Lucia (Outstanding)   | READ       | 347,142   |
| `tr_inv_draft_main`       | Draft invoice (Picking/Packing)      | READ/WRITE | -         |
| `Tr_Invoice_Main`         | **Invoice Final (setelah approval)** | READ       | 409,389   |
| `Tr_Invoice_main_product` | Detail produk invoice final          | READ       | 3,293,322 |

### Transaksi Invoice Out (Driver/Sales)

| Tabel                         | Deskripsi                    | Mode | Records |
| ----------------------------- | ---------------------------- | ---- | ------- |
| `TGU_tr_invoice_out_h`        | Header invoice keluar        | READ | 11,803+ |
| `TGU_tr_invoice_out_d`        | Detail SKU per invoice out   | READ | -       |
| `TGU_tr_invoice_out_d_invoice`| Detail invoice reference     | READ | 11,803+ |

> **Relasi**: `tgu_tr_invoice_d.inv_invoice_number` = `TGU_tr_invoice_out_h.invoice_number`

### Transaksi SKU History & Distribution Flow

| Tabel                         | Deskripsi                           | Mode | Primary Key      |
| ----------------------------- | ----------------------------------- | ---- | ---------------- |
| `TGU_tr_inv_out_h`            | BKB (Bukti Keluar Barang) Header    | READ | inv_out_code     |
| `tgu_pickinglist_rack_h`      | Picking List Header                 | READ | pl_rack_code     |
| `TGU_dispatch_h`              | Dispatch Header                     | READ | Dpcth_code_h     |
| `tgu_tr_invoice_h_import`     | Invoice Header (from import/DOME)   | READ | invoice_number   |
| `tgu_tr_invoice_d_import`     | Invoice Detail (SKU level)          | READ | composite        |
| `tgu_ms_product_Business`     | Product Master (pricing, description)| READ | SKU_Business    |

> **Complete Flow**: BKB → Picking List → Dispatch → Invoice Header → Invoice Detail → Product Master  
> **Used in**: SKU History Module for tracking and margin analysis

### Transaksi Payment (Kasir Closing)

| Tabel                                                    | Deskripsi        | Mode | Records |
| -------------------------------------------------------- | ---------------- | ---- | ------- |
| `tr_acc_transaksi_kasir_branch_closing_d_invoice_lucia_cash` | Pembayaran tunai | READ | 85,645+ |
| `tr_acc_transaksi_kasir_branch_closing_d_invoice_lucia_giro` | Pembayaran giro  | READ | -       |
| `tr_acc_transaksi_kasir_branch_closing_d_invoice_lucia_TF`   | Pembayaran transfer | READ | -     |

### Flow Invoice dalam Database

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                         FLOW INVOICE DI DATABASE                            │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌──────────────────┐    ┌──────────────────┐    ┌──────────────────┐      │
│  │ tgu_tr_invoice_  │───▶│ tr_inv_draft_    │───▶│ Tr_Invoice_Main  │      │
│  │ h_import (DOME)  │    │ main (Draft)     │    │ (Invoice Final)  │      │
│  └──────────────────┘    └──────────────────┘    └────────┬─────────┘      │
│                                                           │                 │
│                                                           ▼                 │
│                                                  ┌──────────────────┐       │
│                                                  │ Tr_Invoice_main_ │       │
│                                                  │ product (Detail) │       │
│                                                  └──────────────────┘       │
│                                                                             │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │                     INVOICE OUT (Driver/Sales)                      │   │
│  │                                                                     │   │
│  │  tgu_tr_invoice_d ──(inv_invoice_number)──▶ TGU_tr_invoice_out_h   │   │
│  │        │                                            │               │   │
│  │   Outstanding                              ┌────────┴────────┐      │   │
│  │   Calculation                              │                 │      │   │
│  │                                  TGU_tr_invoice_   TGU_tr_invoice_  │   │
│  │                                  out_d (SKU)       out_d_invoice   │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────────────────────┘
```

### Kolom Penting di Tr_Invoice_Main

| Kolom               | Tipe        | Deskripsi                            |
| ------------------- | ----------- | ------------------------------------ |
| `Tr_Inv_Main_Code`  | varchar(50) | Primary Key invoice                  |
| `Tr_Inv_draft_Code` | varchar(50) | Link ke draft invoice                |
| `Tr_SO_Main_Code`   | varchar(50) | Link ke SO                           |
| `Date_Inv_Main`     | date        | Tanggal invoice                      |
| `Value_Inv_Main`    | money       | Nilai invoice                        |
| `Ms_Inv_Bisnis`     | varchar(50) | Unit bisnis (Heinz, Bukalapak)       |
| `Ms_Inv_Term`       | int         | Terms pembayaran (0=Cash, 12=Credit) |
| `Ms_Inv_Type`       | varchar(50) | Tipe (CS=Cash)                       |
| `Ms_Costumer`       | varchar(50) | Kode customer/retailer               |
| `Value_paid`        | money       | Nilai yang sudah dibayar             |

### Inventory

| Tabel                         | Deskripsi    | Mode |
| ----------------------------- | ------------ | ---- |
| `TGU_tr_inv_main_mutasi_rack` | Stok per rak | READ |

---

## Struktur Tabel Penting

### tgu_ms_retailer (Master Toko)

```sql
-- Kolom yang sering digunakan
code                VARCHAR(500)   -- PK, kode toko
business_name       VARCHAR(500)   -- Nama toko
sales_attribute     VARCHAR(500)   -- Tipe: Cash, Credit, 0, CASH/ TRANSFER
credit_limit        MONEY          -- Limit kredit toko
special_retail      BIT            -- 1 = Special Retailer, 0 = Regular
latitude            VARCHAR(100)
longitude           VARCHAR(100)
Branch              VARCHAR(50)    -- Cabang toko
```

**Nilai `sales_attribute`:**
| Nilai | Arti | Validasi Terms |
|-------|------|----------------|
| `Cash`, `Tunai`, `0`, `CASH/ TRANSFER` | Toko Cash | Terms harus = 0 |
| `Credit`, `Kredit`, `Tempo`, `1-12` | Toko Credit | Terms boleh >= 0, cek Credit Limit |

**Special Retailer (`special_retail`):**
| Nilai | Arti | Validasi |
|-------|------|----------|
| `1` | Special Retailer | Skip semua validasi, record only |
| `0` | Regular Retailer | Full validation |

---

## Credit Limit & Outstanding

### Credit Limit Calculation

Untuk toko Credit, sistem harus validasi credit limit sebelum order diproses.

```sql
-- Credit Limit dari Master Retailer
SELECT credit_limit FROM tgu_ms_retailer WHERE code = @retailer_code

-- Outstanding (Piutang Belum Lunas) - untuk AR Check
SELECT SUM(ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0)) as outstanding
FROM tgu_tr_invoice_d
WHERE inv_retailer_code = @retailer_code
  AND inv_statuspay = '01'  -- Belum Lunas

-- Credit Check Formula (WARNING ONLY di SO Head)
IF (credit_limit - outstanding - new_order_value) >= 0 THEN
    -- Normal: Tetap bisa kirim ke RCM, butuh approval
    is_urgent = FALSE
ELSE
    -- Over Limit: Ditandai URGENT, tetap bisa kirim, butuh approval
    is_urgent = TRUE
    over_limit_amount = (outstanding + new_order_value) - credit_limit
    over_limit_percentage = (over_limit_amount / credit_limit) * 100
END

-- AR/Gantungan Check (BLOCKING di SO Approval)
SELECT COUNT(*) as has_ar
FROM tgu_tr_invoice_d
WHERE inv_retailer_code = @retailer_code
  AND inv_statuspay = '01'  -- Belum Lunas
  AND (ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0)) > 0

IF has_ar > 0 THEN
    -- Customer punya hutang/gantungan
    -- TIDAK BISA APPROVE sampai AR dilunasi
    approval_blocked = TRUE
ELSE
    -- Bisa approve (jika memenuhi syarat lain)
    approval_blocked = FALSE
END
```

### Status Pembayaran (`inv_statuspay`)
| Nilai | Arti |
|-------|------|
| `01` | Belum Lunas (included in Outstanding) |
| `02` | Lunas (excluded from Outstanding) |

---

## Alur Bisnis (Business Flow)

### Flow Lengkap: SO → Approval → Invoice

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         BUSINESS FLOW                                   │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  ┌──────────┐    ┌──────────┐    ┌──────────┐    ┌──────────────────┐  │
│  │    SO    │───▶│ Validasi │───▶│ APPROVAL │───▶│ Invoice/Proforma │  │
│  │  Import  │    │   Data   │    │ (WAJIB)  │    │                  │  │
│  └──────────┘    └──────────┘    └──────────┘    └──────────────────┘  │
│       │                               │                   │             │
│       │                               │                   │             │
│       ▼                               │                   ▼             │
│  ┌──────────┐                         │             ┌──────────┐       │
│  │  DOME    │                         │             │   RCM    │       │
│  │ Staging  │                         │             │ Database │       │
│  └──────────┘                         │             └──────────┘       │
│                                       │                                 │
│                              SO HARUS DIAPPROVE                         │
│                              SEBELUM MENJADI INVOICE                    │
└─────────────────────────────────────────────────────────────────────────┘
```

### Tahapan Detail

| No  | Tahap                | Deskripsi                                        | Lokasi | Status    |
| --- | -------------------- | ------------------------------------------------ | ------ | --------- |
| 1   | **SO Input**         | SO masuk via import CSV (dari Excel/sistem lain) | DOME   | Draft     |
| 2   | **Validasi**         | Cek retailer, terms, SKU, stok                   | DOME   | Pending   |
| 3   | **Sync ke RCM**      | Data SO dikirim ke database RCM                  | RCM    | Submitted |
| 4   | **Approval**         | SO **WAJIB** disetujui oleh supervisor/manager   | RCM    | Approved  |
| 5   | **Invoice/Proforma** | Setelah approval, SO menjadi Invoice (Proforma)  | RCM    | Invoiced  |

> ⚠️ **PENTING**: SO tidak bisa menjadi Invoice sebelum melalui proses Approval.
> Approval dilakukan di sistem RCM oleh pihak yang berwenang.

### 1. Import SO (Sales Order)

```
CSV Upload → Staging (MySQL) → Validasi → Sync ke RCM (SQL Server)
```

### 2. Import Invoice

```
CSV Upload → Staging (MySQL) → Validasi → Sync ke RCM (SQL Server)
```

### 3. Validasi Data

- **Retailer Check**: Cek kode toko di `tgu_ms_retailer`
- **Terms Check**: Validasi terms vs `sales_attribute` (Cash/Credit)
- **SKU Check**: Cek ketersediaan stok di `TGU_tr_inv_main_mutasi_rack`
- **Duplicate Check**: Cek invoice/SO sudah ada di RCM

### 4. SO Approval → Invoice

```
SO (di RCM) → Approval Process → Invoice/Proforma
```

> **Note**: Proses approval dan konversi SO ke Invoice dilakukan di sistem RCM,
> bukan di DOME.

---

## Environment Variables

```env
# SQL Server RCM
SQLSRV_TGU_HOST=rcm.hgs.co.id
SQLSRV_TGU_PORT=26452
SQLSRV_TGU_DATABASE=RCM_DUMMT_TGU_2505
SQLSRV_TGU_USERNAME=hagi_tgu
SQLSRV_TGU_PASSWORD=********
SQLSRV_TGU_TRUST_SERVER_CERTIFICATE=true
SQLSRV_TGU_ENCRYPT=no
```

---

## Requirements

### PHP Extensions

- `pdo_sqlsrv` - PDO driver untuk SQL Server
- `sqlsrv` - Native SQL Server driver

---

## Key Modules

### 1. SO Import & Approval Module
- **Location**: `app/Filament/Resources/SoHead/`
- **Purpose**: Import Sales Order from CSV, validate, sync to RCM
- **Features**: Approval workflow, credit limit check, AR/Gantungan validation
- **Documentation**: [SO_APPROVAL_WORKFLOW_FINAL.md](SO_APPROVAL_WORKFLOW_FINAL.md)

### 2. Finance Dashboard Module
- **Location**: `app/Filament/Pages/Finance/`
- **Purpose**: AR tracking, payment history, customer outstanding analysis
- **Features**: 6 widgets, customer list, payment tabs
- **Documentation**: [FINANCE_UI_DOCUMENTATION.md](FINANCE_UI_DOCUMENTATION.md)

### 3. SKU History Module
- **Location**: `app/Filament/Resources/SkuHistories/`
- **Purpose**: Track SKU movement from BKB to Invoice with pricing and margin analysis
- **Features**: Hierarchy view, CSV export with margin calculation
- **Documentation**: [SKU_HISTORY_DOCUMENTATION.md](SKU_HISTORY_DOCUMENTATION.md)

### 4. Master Data Module
- **Location**: `app/Filament/Resources/Retailer/`
- **Purpose**: Customer/retailer master data management
- **Features**: List view, detail view, filters, WhatsApp integration
- **Documentation**: [DATABASE_TABLES.md](DATABASE_TABLES.md)

### 5. Warehouse Module (Planned)
- **Status**: Under Development
- **Documentation**: [WAREHOUSE_MODULE_PLANNING.md](WAREHOUSE_MODULE_PLANNING.md)

---

**Last Updated**: February 1, 2026  
**Version**: 3.0
- `pdo_mysql` - PDO driver untuk MySQL

### System

- ODBC Driver for SQL Server (Microsoft)
- PHP 8.1+

---

## Catatan Penting

> ⚠️ **On-Top Architecture**: Aplikasi ini TIDAK mengelola skema database RCM.
> Semua struktur tabel di SQL Server dikelola oleh sistem RCM utama.
> DOME hanya melakukan READ dan INSERT ke tabel yang sudah ada.

> ⚠️ **Tidak ada Migration untuk SQL Server**: Karena database RCM sudah berjalan,
> kita tidak membuat migration untuk tabel SQL Server.
