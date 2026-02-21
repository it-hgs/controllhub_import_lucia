# DOME - Catatan Serah Terima Project

**Tanggal**: 21 Februari 2026  
**Project**: DOME (Distribution Operation Management Extension)  
**Stack**: Laravel 12 + Filament 4 + SQL Server + MySQL

---

## 1. Ringkasan Project

DOME adalah aplikasi **on-top layer** untuk sistem distribusi yang terintegrasi dengan sistem RCM (Retail Chain Management) yang sudah berjalan. DOME **BUKAN** pengganti RCM, melainkan layer tambahan yang menangani:

- Import Sales Order (SO) dari CSV
- Validasi & Approval SO
- Sinkronisasi data ke database RCM (SQL Server)
- Dashboard & Analytics
- Manajemen master data (read-only dari RCM)

```
┌─────────────────────────────────────────┐
│            DOME Application             │
│          (Laravel + Filament)           │
│                                         │
│  SO Import │ Invoice Sync │ Dashboard   │
│  SKU Track │ Finance/AR   │ Warehouse   │
└──────────────────┬──────────────────────┘
                   │
      ┌────────────┼────────────┐
      ▼            ▼            ▼
┌──────────┐ ┌──────────┐ ┌──────────┐
│  MySQL   │ │SQL Server│ │  MySQL   │
│ (Local)  │ │  (RCM)   │ │  (HR)    │
│ Staging  │ │ Transaksi│ │ Auth     │
└──────────┘ └──────────┘ └──────────┘
```

---

## 2. Tech Stack

| Layer | Technology | Version |
|-------|-----------|---------|
| Framework | Laravel | 12.x |
| Admin Panel | Filament | 4.x |
| PHP | PHP | 8.2+ |
| Database Local | MySQL | 8.0+ |
| Database RCM | SQL Server | 2019 |
| Frontend | Livewire 3 + Tailwind CSS 3 |
| Realtime | Laravel Reverb |
| PDF | DomPDF |
| Auth | Filament Shield (Spatie Permission) |

### PHP Extensions Wajib
```
pdo_mysql       # MySQL connection
pdo_sqlsrv      # SQL Server connection (WAJIB!)
sqlsrv          # SQL Server native driver (WAJIB!)
mbstring, openssl, fileinfo, bcmath
```

> ⚠️ **PENTING**: Tanpa `pdo_sqlsrv` dan `sqlsrv`, aplikasi tidak bisa konek ke RCM.
> Install ODBC Driver for SQL Server dari Microsoft.

---

## 3. Koneksi Database

### 3 Koneksi yang Digunakan:

| Koneksi | Driver | Fungsi | Mode |
|---------|--------|--------|------|
| `mysql` (default) | MySQL | Staging, sessions, queue, cache, local data | READ/WRITE |
| `sqlsrv_tgu` | SQL Server | Database RCM (master data + transaksi) | READ + INSERT (tabel tertentu) |
| `mysql_hr` | MySQL | Autentikasi user, data karyawan | READ |

### Environment Variables Penting (.env)
```env
# MySQL Local
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=dome

# SQL Server RCM (KRITIS!)
SQLSRV_TGU_HOST=rcm.hgs.co.id
SQLSRV_TGU_PORT=26452
SQLSRV_TGU_DATABASE=RCM_DUMMT_TGU_2505   # Dev
# SQLSRV_TGU_DATABASE=RCM_OL_TGU          # Prod
SQLSRV_TGU_USERNAME=hagi_tgu
SQLSRV_TGU_PASSWORD=********

# MySQL HR
DB_HR_HOST=tirtagroup.net
DB_HR_DATABASE=tirt3038_ERP
```

> ⚠️ **Database RCM tidak punya migration**. Strukturnya dikelola oleh tim RCM.
> DOME hanya READ dan INSERT, TIDAK ALTER/DROP tabel SQL Server.

---

## 4. Cara Setup Local

```bash
# 1. Clone & install
git clone [repo-url] dome
cd dome
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate
# isi .env dengan credential database

# 3. Migration (MySQL local saja!)
php artisan migrate

# 4. Build assets
npm run build

# 5. Jalankan
composer dev
# atau manual:
php artisan serve
npm run dev
php artisan queue:listen --tries=1
```

---

## 5. Struktur Folder Penting

```
app/
├── Filament/
│   ├── Resources/          # 16 CRUD resources (SO, AR, Retailer, dll)
│   ├── Pages/              # 20 custom pages (Dashboard, Tracking, dll)
│   ├── Sales/              # Sales Dashboard panel (terpisah)
│   │   ├── Pages/SalesDashboard.php
│   │   └── Widgets/        # 16 widget (KPI, Chart, Table)
│   ├── Widgets/            # Widget di panel utama
│   ├── Imports/            # CSV import classes
│   └── Exports/            # Export classes
├── Models/
│   ├── SqlServer/          # Model untuk tabel SQL Server
│   └── *.php               # Model untuk tabel MySQL local
├── Services/               # 26 service classes (business logic)
├── Modules/
│   ├── BalanceSheet/       # Modul akuntansi (ISOLATED)
│   └── Sales/              # Modul sales (ISOLATED)
├── Events/                 # Event classes
├── Listeners/              # Event listeners
├── Jobs/                   # Queue jobs
└── Mail/                   # Email templates

docs/                       # 50+ dokumentasi (BACA INI DULU!)
config/
├── database.php            # Konfigurasi 3 koneksi DB
├── rcm.php                 # Konfigurasi khusus RCM
└── warehouse.php           # Konfigurasi warehouse
```

---

## 6. Modul-Modul Utama

### 6.1 Sales Order Import & Approval
- **Lokasi**: `Resources/SalesOrderHS/`, `Resources/SalesOrderDS/`
- **Service**: `SoSyncService.php`, `SoInvoiceService.php`
- **Flow**: CSV Upload → Staging (MySQL) → Validasi → Approval → Sync ke RCM
- **Docs**: `docs/SO_APPROVAL_WORKFLOW_FINAL.md`

### 6.2 Invoice Sync ke RCM
- **Service utama**: 
  - `InvoiceRcmSyncService.php` (base class)
  - `InvoiceReadyRcmSyncService.php` (extends, untuk flow Ready)
  - `SoInvoiceRcmSyncService.php` (standalone, untuk SO Invoice)
  - `SalesInvoiceSyncService.php` (standalone, untuk CSV staging)
- **Tabel target di RCM**: `tgu_tr_invoice_h_import`, `tgu_tr_invoice_d_import`, `tr_inv_draft_main`
- **Docs**: `docs/INVOICE_STAGING_SYSTEM.md`, `docs/SIMPLIFIED_INVOICE_FLOW.md`

### 6.3 Finance / AR Dashboard
- **Lokasi**: `Pages/ArDashboard.php`, `Pages/ArCustomerList.php`
- **Widgets**: AR Summary, AR by Store Type, Top AR Customers, Payment Method, dll
- **Docs**: `docs/FINANCE_UI_DOCUMENTATION.md`

### 6.4 Sales Dashboard (Panel Terpisah)
- **Lokasi**: `Filament/Sales/`
- **16 Widget**: KPI, Trend Chart, Top Customer, Top Product, NOO, Leaderboard, dll
- **Service**: `SalesDashboardService.php`, `SalesAnalyticsService.php`
- **Docs**: `docs/SALES_DASHBOARD_PLANNING.md`

### 6.5 SKU History & Tracking
- **Lokasi**: `Resources/SkuHistories/`, `Pages/SkuTracking.php`
- **Flow**: BKB → Picking → Dispatch → Invoice (full traceability)
- **Docs**: `docs/SKU_HISTORY_DOCUMENTATION.md`

### 6.6 Vendor SO Dashboard
- **Lokasi**: `Pages/VendorSoDashboard.php`, `Pages/VendorAnalyticsDashboard.php`
- **Service**: `VendorSalesOrderImporterService.php`, `VendorSoValidationService.php`
- **Flow**: Import SO dari vendor → Validasi SKU → Convert ke InvoiceReady

### 6.7 Stock/Warehouse
- **Lokasi**: `Pages/StockDashboard.php`, `Pages/StockRealtime.php`
- **Service**: `DirectStockQueryService.php`, `StockSyncService.php`
- **Data Source**: `TGU_tr_inv_main_mutasi_rack` (stok per rak)

### 6.8 Dispatch Monitoring
- **Lokasi**: `Resources/DispatchMonitoring/`, `Pages/DispatchDashboard.php`
- **Service**: `DispatchReconciliationService.php`

### 6.9 Chat System
- **Lokasi**: `Pages/ChatRoom.php`
- **Realtime**: Laravel Reverb (WebSocket)
- **Docs**: `docs/CHAT_SYSTEM_DOCUMENTATION.md`

### 6.10 Balance Sheet Module (ISOLATED)
- **Lokasi**: `Modules/BalanceSheet/` (masih empty, in planning)
- **ATURAN**: Modul ini TERISOLASI. Jangan import class dari/ke modul lain.
- **Docs**: `docs/MODULAR_ARCHITECTURE.md`

---

## 7. Tabel SQL Server (RCM) - Yang Paling Sering Dipakai

### Master Data (READ ONLY)
| Tabel | Fungsi |
|-------|--------|
| `tgu_ms_retailer` | Master toko/outlet (code, business_name, credit_limit, sales_attribute) |
| `tgu_ms_product_Business` | Master produk per unit bisnis |
| `TGU_ms_product_price` | Harga produk per cabang |
| `ms_cabang` | Master cabang/area |
| `lucia_ms_sales_representatives` | Master salesperson |

### Transaksi (READ + WRITE tertentu)
| Tabel | Fungsi | Mode |
|-------|--------|------|
| `tgu_tr_invoice_h_import` | Header invoice import dari DOME | WRITE |
| `tgu_tr_invoice_d_import` | Detail invoice import | WRITE |
| `tr_inv_draft_main` | Draft invoice (picking/packing) | WRITE |
| `Tr_Invoice_Main` | Invoice final (setelah approval RCM) | READ |
| `Tr_Invoice_main_product` | Detail produk invoice final | READ |
| `tgu_tr_invoice_d` | Outstanding/AR tracking | READ |
| `tgu_tr_invsales_pay_d` | Payment history | READ |
| `TGU_tr_inv_out_h` / `_d` | Bukti Keluar Barang (warehouse) | READ |
| `TGU_dispatch_h` | Dispatch header | READ |
| `tgu_pickinglist_rack_h` | Picking list | READ |
| `TGU_tr_inv_main_mutasi_rack` | Stok per rak | READ |

### Flow Invoice di RCM
```
DOME menulis ke:
  tgu_tr_invoice_h/d_import → tr_inv_draft_main

RCM internal process:
  tr_inv_draft_main → Tr_Invoice_Main → Tr_Invoice_main_product
                                     → tgu_tr_invoice_d (AR)
                                     → tgu_tr_invsales_pay_d (Payment)
```

---

## 8. Aturan Development WAJIB

### 8.1 Workflow Wajib
```
1. PLANNING → 2. DOCUMENT → 3. REVIEW → 4. MIGRATE → 5. CODE
```
- Planning document dulu di `docs/`
- Jangan langsung coding tanpa planning
- Migration MySQL harus diapprove dulu sebelum dijalankan
- **TIDAK ADA migration untuk SQL Server**

### 8.2 Modular Architecture Rules
- Modul di `app/Modules/` bersifat ISOLATED
- Jangan import class antar modul secara langsung
- Komunikasi antar modul via Events & Listeners
- Shared utilities boleh dari `App\Services\*`

### 8.3 Database Rules
- SQL Server RCM: hanya READ dan INSERT
- JANGAN UPDATE/DELETE/ALTER tabel SQL Server
- Semua staging di MySQL local
- Gunakan `DB::connection('sqlsrv_tgu')` untuk query ke RCM

### 8.4 Commit Convention
```
[MODULE] TYPE: Description

Contoh:
[SO] FEAT: Add bulk approval
[Invoice] FIX: Fix duplicate sync
[Dashboard] REFACTOR: Optimize KPI query
```

---

## 9. File Dokumentasi Penting (BACA!)

Urutan baca yang direkomendasikan untuk programmer baru:

| # | File | Isi |
|---|------|-----|
| 1 | `docs/AI_READING_GUIDE.md` | Panduan baca untuk AI/developer baru |
| 2 | `docs/ARCHITECTURE.md` | Arsitektur sistem, koneksi DB, flow |
| 3 | `docs/DEVELOPER_GUIDE.md` | Panduan teknis lengkap (889 baris) |
| 4 | `docs/DEVELOPMENT_RULES.md` | Aturan development WAJIB |
| 5 | `docs/MODULAR_ARCHITECTURE.md` | Aturan modular & isolasi modul |
| 6 | `docs/DATABASE_TABLES.md` | Overview semua tabel |
| 7 | `docs/DATABASE_TABLES_sqlsrv_tgu.md` | Detail tabel SQL Server RCM |
| 8 | `docs/DATABASE_TABLES_mysql.md` | Detail tabel MySQL lokal |
| 9 | `docs/DOC_INDEX.md` | Index semua dokumentasi |

### Dokumentasi Per Modul:
| Modul | Dokumentasi |
|-------|-------------|
| SO Approval | `docs/SO_APPROVAL_WORKFLOW_FINAL.md` |
| Invoice Sync | `docs/INVOICE_STAGING_SYSTEM.md`, `docs/SIMPLIFIED_INVOICE_FLOW.md` |
| Finance/AR | `docs/FINANCE_UI_DOCUMENTATION.md`, `docs/GANTUNGAN_INVOICE_FEATURE.md` |
| SKU History | `docs/SKU_HISTORY_DOCUMENTATION.md` |
| Chat | `docs/CHAT_SYSTEM_DOCUMENTATION.md` |
| Sales Dashboard | `docs/SALES_DASHBOARD_PLANNING.md`, `docs/CRITICAL_INSIGHTS_PLANNING.md` |
| CSV Compare | `docs/COMPARE_CSV_IMPORT_DOCUMENTATION.md` |
| Customer Import | `docs/CUSTOMER_IMPORT_SYNC_PLANNING.md` |

---

## 10. Hal-Hal yang Perlu Diperhatikan

### 10.1 Kritis / Hati-hati
- **SQL Server adalah database production RCM yang hidup**. Salah insert bisa mengganggu operasi distribusi.
- **Credit limit & AR check** di SO Approval bersifat BLOCKING. Customer dengan hutang tidak bisa di-approve.
- **Invoice sync** harus ke 3 tabel (`h_import`, `d_import`, `draft_main`). Kalau kurang, warehouse tidak bisa proses picking.
- `SoInvoiceRcmSyncService` saat ini **TIDAK** insert ke `tr_inv_draft_main` — ini GAP yang perlu dievaluasi.

### 10.2 Gotcha / Jebakan
- Kolom `Inv_Value` di `Tr_Invoice_main_product` adalah **harga per unit**, bukan total. Total = `Inv_Value × Qty_in`.
- `inv_out_price` di `TGU_tr_inv_out_d` sudah **total per line** (bukan per unit).
- Tabel RCM case-sensitive di beberapa tempat (`Ms_Costumer` bukan `ms_customer`).
- `sales_attribute` di `tgu_ms_retailer` nilainya bervariasi: `Cash`, `Credit`, `0`, `CASH/ TRANSFER`, `Tempo`, dll.
- Filament 4 menggunakan view baru `filament-widgets::widget` (bukan `filament::widget`).

### 10.3 Status Pengerjaan (per Feb 2026)

> ⚠️ **Semua modul masih perlu QA/testing sebelum go production.**
> Belum ada modul yang sudah dirilis ke production.

| Modul | Status |
|-------|--------|
| SO Import & Approval | 🟡 Perlu QA |
| Invoice Sync (CSV Compare) | 🟡 Perlu QA |
| Invoice Ready (Vendor SO) | 🟡 Perlu QA |
| Finance/AR Dashboard | 🟡 Perlu QA |
| SKU History | 🟡 Perlu QA |
| Stock Dashboard | 🟡 Perlu QA |
| Dispatch Monitoring | 🟡 Perlu QA |
| Chat System | 🟡 Perlu QA |
| Vendor SO Dashboard | 🟡 Perlu QA |
| Sales Dashboard | 🔧 In Progress (sebagian widget aktif) |
| Critical Insights | 📋 Planning (belum dikerjakan) |
| Balance Sheet Module | 📋 Planning (belum dikerjakan) |
| PJP (Plan Journey Plan) | 📋 Planning |

---

## 11. Kontak & Akses

| Item | Detail |
|------|--------|
| Repository | Git (branch: `main`) |
| Remote | `kantor` (internal) |
| Server Dev | Lihat `.env` |
| Server Prod | RCM_OL_TGU |
| Dokumentasi | Folder `docs/` (50+ file markdown) |

---

## 12. Tips untuk Programmer Baru

1. **Baca `docs/` dulu** sebelum mulai coding. Minimal ARCHITECTURE.md dan DEVELOPER_GUIDE.md.
2. **Jangan langsung query SQL Server** tanpa paham konteks tabelnya. Baca DATABASE_TABLES_sqlsrv_tgu.md.
3. **Gunakan `composer dev`** untuk start server + queue + vite sekaligus.
4. **Filament 4 docs**: https://filamentphp.com/docs — semua CRUD dan widget dibuat via Filament.
5. **Test di database dev** (`RCM_DUMMT_TGU_2505`), JANGAN langsung di production (`RCM_OL_TGU`).
6. **Setiap fitur baru**: buat planning doc di `docs/` dulu, sebelum coding.
7. **Service layer**: business logic ada di `app/Services/`, bukan di Controller/Resource.
8. **Cek docs sebelum tanya**: kemungkinan besar sudah ada dokumentasinya di folder `docs/`.

---

*Dokumen ini dibuat sebagai catatan serah terima project DOME untuk programmer baru.*
