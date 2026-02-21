# 📚 DOME System - Dokumentasi Ringkasan

**Last Updated:** 2026-02-18

> Dokumen ini merupakan ringkasan dari seluruh dokumentasi DOME System

---

## 🎯 QUICK START FOR AI/DEVELOPERS

**New to this project?** Start here:

📖 **[AI_READING_GUIDE.md](AI_READING_GUIDE.md)** - Panduan lengkap dokumen mana yang harus dibaca:
- ✅ **Priority 1:** Documents to ALWAYS read (4 docs, ~15 min)
- ✅ **Priority 2:** Module-specific docs (read when needed)
- ✅ **Priority 3:** Optional/historical references

**Essential Reading:**
1. [DEVELOPMENT_RULES.md](DEVELOPMENT_RULES.md) ⚠️ - Development workflow (Planning → Code)
2. [DATABASE_TABLES.md](DATABASE_TABLES.md) 📊 - Complete database reference (58+ tables)
3. [ARCHITECTURE.md](ARCHITECTURE.md) 🏗️ - System architecture
4. [DEVELOPER_GUIDE.md](DEVELOPER_GUIDE.md) 👨‍💻 - Technical implementation guide

---

## 1. SYSTEM OVERVIEW

### Apa itu DOME?
**DOME (Distribution Operation Management Extension)** adalah aplikasi on-top layer untuk sistem sales dan distribusi yang terintegrasi dengan sistem RCM (Retail Chain Management) yang sudah ada.

### Technology Stack
| Layer | Technology |
|-------|------------|
| Framework | Laravel 12.x |
| Admin Panel | Filament 4.x |
| PHP | 8.2+ |
| Database (Local) | MySQL 8.0+ |
| Database (RCM) | SQL Server 2019 |
| Frontend | Livewire 3.x + Tailwind CSS 3.x |
| Real-time | Laravel Reverb (WebSocket) |

### Arsitektur Database
```
┌─────────────────────────────────────────────────────────────┐
│                    DOME Application                         │
│                   (Laravel + Filament)                      │
└──────────────────────────┬──────────────────────────────────┘
         ┌─────────────────┼─────────────────┐
         ▼                 ▼                 ▼
┌─────────────┐    ┌─────────────┐    ┌─────────────┐
│   MySQL     │    │ SQL Server  │    │   MySQL     │
│   (Local)   │    │    (RCM)    │    │    (HR)     │
│ - Staging   │    │ - Master    │    │ - User      │
│ - Sessions  │    │ - Trans     │    │ - Auth      │
│ - Queue     │    │ - Stock     │    │ - Invoice   │
└─────────────┘    └─────────────┘    └─────────────┘
```

---

## 2. MODUL UTAMA

### 2.1 Dual-Path Invoice System (NEW)
📄 *Detail: [DUAL_PATH_INVOICE_SYSTEM.md](DUAL_PATH_INVOICE_SYSTEM.md)*

**Tujuan:** Proses SO ke dua jalur paralel (Ordertake + Invoice) dengan auto-generate invoice number

**Key Features:**
- ✅ Dual-path processing (Ordertake ke SQL Server + Invoice ke MySQL)
- ✅ Auto-generate invoice number (INV-{area}-{YYMMDD}-{seq})
- ✅ Real-time invoice tracking
- ✅ Backward compatible dengan sistem RCM existing

**Database:**
- Local: `so_invoice_h`, `so_invoice_d`
- Remote: `tgu_tr_ordertake_*` (SQL Server)

**RCM Invoice Sync Analysis:**
📄 *Analysis Documents:*
- [INVOICE_TABLES_ANALYSIS.md](INVOICE_TABLES_ANALYSIS.md) - RCM table structure analysis
- [INVOICE_FIELD_MAPPING_ANALYSIS.md](INVOICE_FIELD_MAPPING_ANALYSIS.md) - Field compatibility (95% score)
- [VISUAL_FIELD_COMPARISON.md](VISUAL_FIELD_COMPARISON.md) - Visual field comparison tables
- [INVOICE_DATA_MAPPING_EXAMPLE.md](INVOICE_DATA_MAPPING_EXAMPLE.md) - 🆕 Real data example mapping

**Target RCM Tables:**
- `tgu_tr_invoice_h_import` (52 fields, 1M+ records) - Header import target
- `tgu_tr_invoice_d_import` (31 fields, 8M+ records) - Detail import target

**rec_comcode Logic:**
```php
// Lookup from ms_cabang based on areacode
$cabang = MsCabang::where('cab_code', $areacode)->first();
$rec_comcode = $cabang->cab_desc; // e.g., 'TGU SUNTER 008'
```

### 2.2 SO Sync Module (Sinkronisasi Sales Order)
📄 *Detail: [so_sync_documentation.md](so_sync_documentation.md)*

**Tujuan:** Sync Sales Orders dari CSV import ke RCM SQL Server

**Tabel Utama (RCM):**
| Table | Description |
|-------|-------------|
| `TGU_tr_ordertake_sales_h` | Header Taking Order (1 per SO) |
| `TGU_tr_ordertake_sales_d` | Detail per Retailer |
| `TGU_tr_ordertake_prod_d` | Detail per SKU |

**Flow:**
```
CSV Import → DOME (Staging) → Validation → Approval → RCM (3 tables)
```

**Perhitungan Harga:**
- Source: `tgu_ms_product_price.Price_pcs` atau `tgu_ms_product_Business.SKU_Hargajual_pcs`
- Formula: `(price × qty - discount) + PPN 11%`

**Payment Method:**
- Source: `tgu_ms_retailer.sales_attribute` → `'0'` (Cash) atau `'1'` (Credit)
- Validasi 3 lapis: Frontend (disabled), Backend (rules), Auto-reset (Validasi Retailer)
- 📄 *Detail: [PAYMENT_METHOD_FEATURE.md](PAYMENT_METHOD_FEATURE.md)*

### 2.2 SO Approval Module
📄 *Detail: [SO_APPROVAL_WORKFLOW_FINAL.md](SO_APPROVAL_WORKFLOW_FINAL.md)*

**Tujuan:** Approval manual untuk semua Sales Orders sebelum diproses

**Fitur Utama:**
- ✅ Auto-approve DISABLED - Semua SO butuh approval manual
- ✅ Single-level approval (tidak multi-level)
- ✅ Credit Limit = **WARNING ONLY** (tetap bisa kirim)
- ✅ AR/Gantungan = **BLOCKING** (tidak bisa approve jika ada AR)

**Status Flow:**
```
PENDING → APPROVED (jika disetujui & tidak ada AR)
       → REJECTED (jika ditolak)
       → BLOCKED (jika ada AR/Gantungan)
```

**Rumus Credit Check:**
```
Available Limit = Credit Limit - Current AR
Over Limit = max(0, SO Value - Available Limit)
is_urgent = Over Limit > 0
```

### 2.3 Warehouse Module
📄 *Detail: [WAREHOUSE_WORKFLOW_ANALYSIS.md](WAREHOUSE_WORKFLOW_ANALYSIS.md)*

**Tujuan:** Manajemen stok dan visibilitas stok real-time

**Referensi Stok:**
- **Current:** Menggunakan `Stock_akhir` dari record terbaru per rak
- **Query Method:** `ROW_NUMBER() OVER (PARTITION BY sku, rack ORDER BY rec_dateupdate DESC)`
- **Exclude:** Rak Transit (`%Transit%`)

**Tabel Utama:**
| Table | Records | Description |
|-------|---------|-------------|
| `TGU_tr_inv_main_mutasi_rack` | 5.7M | Mutasi stok per rak |
| `tgu_ms_product_Business` | 11,712 | Master produk |

**Performance:**
| Operation | Time |
|-----------|------|
| Single SKU Stock | 300-700ms |
| Multiple SKUs | 600-1400ms |
| Stock by Area | 300-1000ms |

### 2.4 Finance Module (AR Dashboard)
📄 *Detail: [FINANCE_UI_DOCUMENTATION.md](FINANCE_UI_DOCUMENTATION.md)*

**Tujuan:** Monitoring Account Receivable dan history pembayaran

**Fitur Utama:**
- AR Dashboard dengan 6 widget
- AR per Customer dengan tabs/sort/filter
- Payment History berdasarkan source (Driver/Sales/Direct)

**Perhitungan Outstanding:**
```sql
SELECT SUM(inv_value - ISNULL(inv_valuepay, 0)) as outstanding
FROM tgu_tr_invoice_d
WHERE inv_statuspay = '01'  -- Belum lunas
```

**Payment Sources:**
| Source | Records | Total Value |
|--------|---------|-------------|
| NONE (Direct) | 853K | Rp 421.9B |
| Driver | 147K | Rp 23.6B |
| Sales | 60K | Rp 64.5B |

### 2.5 Chat System
📄 *Detail: [CHAT_SYSTEM_DOCUMENTATION.md](CHAT_SYSTEM_DOCUMENTATION.md)*

**Tujuan:** Real-time chat dengan group dan private messaging

**Fitur:**
- Group chat & private messages
- File attachments (image, PDF)
- Message replies & forwarding
- Read receipts
- WebSocket via Laravel Reverb

**Tabel Utama:**
| Table | Purpose |
|-------|---------|
| `chat_groups` | Definisi group |
| `chat_group_members` | Keanggotaan group |
| `chat_messages` | Pesan (dengan soft delete) |
| `message_reads` | Tracking baca |

### 2.6 Gantungan/AR Feature
📄 *Detail: [GANTUNGAN_INVOICE_FEATURE.md](GANTUNGAN_INVOICE_FEATURE.md), [ar-gantungan-feature.md](ar-gantungan-feature.md)*

**Definisi Gantungan:**
Invoice yang ada di `tgu_tr_invoice_h_import` TAPI TIDAK ada di `TGU_tr_invoice_d_driver`

**Logic:**
```sql
-- Gantungan = Invoice Import yang TIDAK ada di Driver
SELECT h.* FROM tgu_tr_invoice_h_import h
LEFT JOIN TGU_tr_invoice_d_driver d ON h.invoice_number = d.inv_invoice_number
WHERE d.inv_invoice_number IS NULL  -- Gantungan
  AND h.invoice_date >= '2022-01-01'
```

---

## 3. BUSINESS RULES SUMMARY

### 3.1 Aturan Sales Order
| Rule | Type | Description |
|------|------|-------------|
| Credit Limit | WARNING | Melebihi limit hanya tampilkan warning, tetap bisa lanjut |
| AR/Gantungan | BLOCKING | Tidak bisa approve jika customer punya invoice belum lunas |
| Minimum Order | Per-SO | Minimum Rp 55.000 per total SO |
| Special Retailer | SKIP | Tidak ada validasi, hanya record |
| Duplicate SO | BLOCK | Tidak bisa sync jika sudah ada di RCM |

### 3.2 Aturan Stok
| Rule | Description |
|------|-------------|
| Transit Excluded | Stok di rak Transit tidak dihitung |
| Unit Bisnis | Query SEMUA business unit (tanpa filter) |
| Positive Only | Hanya hitung rak dengan `Stock_akhir > 0` |

### 3.3 Aturan Invoice/Payment
| Status | Code | Description |
|--------|------|-------------|
| Belum Lunas | `01` | Invoice belum dibayar |
| Lunas | `02` | Invoice sudah lunas |

**Perhitungan AR mengecualikan invoice yang sudah "lunas" di Driver table**

---

## 4. DATABASE TABLES OVERVIEW

📄 *Detail: [DATABASE_TABLES.md](DATABASE_TABLES.md)*

### 4.1 Master Data Tables
| Table | Records | Description |
|-------|---------|-------------|
| `tgu_ms_retailer` | 12,934 | Master customer |
| `tgu_ms_product_Business` | 11,712 | Master produk |
| `TGU_ms_product_price` | 15,934 | Harga produk |
| `ms_cabang` | 24 | Master cabang |
| `TGU_ms_gudang` | 16 | Master gudang |

### 4.2 Transaction Tables
| Table | Records | Description |
|-------|---------|-------------|
| `tgu_tr_invoice_h_import` | 1,066,675 | Invoice import header |
| `tgu_tr_invoice_d_import` | 8,342,469 | Invoice import detail |
| `tgu_tr_invoice_d` | 347,142 | Sumber outstanding |
| `Tr_Invoice_Main` | 409,389 | Invoice final |
| `Tr_Invoice_main_product` | 3,293,322 | Produk invoice |
| `TGU_tr_inv_main_mutasi_rack` | 5,761,351 | Mutasi stok |

### 4.3 Relasi Utama
```
tgu_ms_retailer ──┬── TGU_tr_ordertake_sales_h (retailer_code)
                  ├── tgu_tr_invoice_d (inv_retailer_code)
                  └── so_heads (retailer_code)

TGU_tr_ordertake_sales_h ──┬── TGU_tr_ordertake_sales_d (order_code_h)
                           └── TGU_tr_ordertake_prod_d (order_code_h)

so_heads ──── so_invoice_h (so_number) ──── so_invoice_d (so_invoice_h_id)
```

---

## 5. VALIDATION RULES

### 5.1 Validasi SO Import
| Validation | Status | Description |
|------------|--------|-------------|
| Retailer Valid | ✅ | Cek retailer ada di master |
| SKU Valid | ✅ | Cek SKU ada di master |
| Stock Available | ✅ | Cek ketersediaan stok |
| Credit Limit | ⚠️ | Warning only, tidak blocking |
| Gantungan | ℹ️ | Info only di level SO |

### 5.2 Validasi Invoice Approval (New Path)
| Validation | Status | Description |
|------------|--------|-------------|
| SO Valid | ✅ | SO harus sudah tervalidasi |
| Approval Required | ⚠️ | Butuh approval sebelum generate invoice |
| Invoice Generation | ✅ | Generate invoice number setelah approved |

### 5.3 Validasi Kirim ke RCM
| Validation | Status | Action |
|------------|--------|--------|
| Gantungan | BLOCKING | Skip SO dengan gantungan |
| Credit Limit | WARNING | Tampilkan warning, tetap kirim |
| Minimum Order < Rp 55rb | BLOCKING | Tidak bisa kirim |
| Duplicate SO di RCM | BLOCKING | Tidak bisa kirim |

### 5.4 Credit Limit Sources
| Priority | Source | Column |
|----------|--------|--------|
| 1 | `retailer_company_principal` | `credit_limit` |
| 2 | `tgu_ms_retailer` | `credit_limit` |

---

## 6. WAREHOUSE WORKFLOW

📄 *Detail: [WAREHOUSE_WORKFLOW_ANALYSIS.md](WAREHOUSE_WORKFLOW_ANALYSIS.md), [WAREHOUSE_MODULE_PLANNING.md](WAREHOUSE_MODULE_PLANNING.md)*

### Flow Lengkap
```
SO Import → Validation → Approval → Invoice Draft → Final Invoice
                                           ↓
                                    PICKING (Ambil dari rak)
                                           ↓
                                    PACKING (Pack ke dalam box)
                                           ↓
                                    DISPATCH (Load ke truk)
                                           ↓
                                    DELIVERY (Kirim ke customer)
                                           ↓
                                    INVOICE OUT (Konfirmasi pengiriman)
                                           ↓
                                    PAYMENT (Cash/Giro/Transfer)
```

### Tabel Warehouse
| Phase | Table | Records |
|-------|-------|---------|
| Picking | `tgu_pickinglist_rack_h` | 87,505 |
| Picking | `tgu_pickinglist_rack_d` | 4,259,444 |
| Packing | `tgu_packing_list_tracking` | 459,203 |
| Dispatch | `TGU_dispatch_main` | 66,883 |
| Dispatch | `TGU_dispatch_h` | 575,989 |
| Invoice Out | `TGU_tr_invoice_out_h` | 11,977 |

---

## 7. QUICK REFERENCE

### 7.1 Query Umum

**Outstanding per Customer:**
```sql
SELECT inv_retailer_code, 
       SUM(inv_value - ISNULL(inv_valuepay, 0)) as outstanding
FROM tgu_tr_invoice_d
WHERE inv_statuspay = '01'
GROUP BY inv_retailer_code
```

**Stok per SKU:**
```sql
SELECT ms_product_business_order_code, SUM(Stock_akhir)
FROM (
    SELECT *, ROW_NUMBER() OVER (
        PARTITION BY ms_product_business_order_code, ms_rack_code
        ORDER BY rec_dateupdate DESC
    ) AS RN
    FROM TGU_tr_inv_main_mutasi_rack
    WHERE ms_rack_code NOT LIKE '%Transit%'
) sub
WHERE RN = 1 AND Stock_akhir > 0
GROUP BY ms_product_business_order_code
```

**Gantungan per Retailer:**
```sql
SELECT h.retailer_code, h.business_name, SUM(h.net_value) as gantungan
FROM tgu_tr_invoice_h_import h
LEFT JOIN TGU_tr_invoice_d_driver d ON h.invoice_number = d.inv_invoice_number
WHERE d.inv_invoice_number IS NULL
  AND h.invoice_date >= '2022-01-01'
GROUP BY h.retailer_code, h.business_name
```

### 7.2 Lokasi File Penting
| Purpose | Location |
|---------|----------|
| SO Sync Service | `app/Services/SoSyncService.php` |
| SO Invoice Service | `app/Services/SoInvoiceService.php` |
| Stock Query Service | `app/Services/StockService.php` |
| SO Import | `app/Filament/Imports/SoHeadImporter.php` |
| SO Table | `app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php` |
| Finance Pages | `app/Filament/Pages/Ar*.php` |
| Warehouse Pages | `app/Filament/Pages/Stock*.php` |

### 7.3 Status Codes
| Field | Value | Meaning |
|-------|-------|---------|
| `so_heads.upload_status` | `pending` | Belum dikirim ke RCM |
| | `sent` | Berhasil dikirim |
| | `failed` | Gagal kirim |
| `so_heads.approval_status` | `NULL` | Belum di-sync |
| | `pending_approval` | Menunggu approval |
| | `approved` | Disetujui |
| | `rejected` | Ditolak |
| `so_invoice_h.approval_status` | `PENDING` | Menunggu approval |
| | `APPROVED` | Disetujui |
| | `REJECTED` | Ditolak |
| `so_invoice_h.invoice_status` | `NOT_GENERATED` | Belum generate invoice |
| | `GENERATED` | Invoice sudah dibuat |
| `so_invoice_h.sync_status` | `NOT_SYNCED` | Belum sync ke external |
| | `SYNCED` | Berhasil sync |
| | `FAILED` | Gagal sync |
| `inv_statuspay` | `01` | Belum lunas |
| | `02` | Lunas |

### 7.4 Format Code
| Code Type | Format | Example |
|-----------|--------|---------|
| SO Header (Ordertake) | `{area}-TOr-{YYYYMM}-{XXXX}` | `TGU0011-TOr-202512-0062` |
| SO Detail (Ordertake) | `TransOrder-{area}-{YYMMDD}-{head}-{detail}` | `TransOrder-TGU0011-251215-0062-0000` |
| Order Code H (Invoice Path) | `{area}-TOr-{YYYYMM}-{XXXX}` | `TGU0011-TOr-202602-0001` |
| Invoice Number (New) | `INV-{area}-{YYYYMMDD}-{XXXX}` | `INV-TGU0011-20260203-0001` |
| Invoice | `IN/{AREA}/20/{XXXXXX}` | `IN/CRC/20/123456` |
| Draft Invoice | `DPC-TGU00XX-YYYYMM-XXXX` | `DPC-TGU0002-202512-0123` |
| Final Invoice | `GRC-TGU00XX-YYYYMMDD-XXXXX` | `GRC-TGU0002-20251215-00456` |
| Dispatch | `DPC-TGU00XX-YYYYMM-XXXX` | `DPC-TGU0008-202504-0333` |

---

## 8. ENVIRONMENT SETUP

### Database Connections
```env
# MySQL (DOME local)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=dome

# SQL Server (RCM)
SQLSRV_TGU_HOST=rcm.hgs.co.id
SQLSRV_TGU_PORT=26452
SQLSRV_TGU_DATABASE=RCM_DUMMT_TGU_2505  # Dev
# SQLSRV_TGU_DATABASE=RCM_OL_TGU        # Prod

# MySQL HR (untuk autentikasi)
DB_HR_HOST=tirtagroup.net
DB_HR_DATABASE=tirt3038_ERP
```

### Queue Worker
```bash
# Development
php artisan queue:work

# Production (Supervisor)
command=php /var/www/dome/artisan queue:work --sleep=3 --tries=3 --max-time=3600
```

### WebSocket (Chat)
```bash
# Development
php artisan reverb:start

# Production
php artisan reverb:start --host=0.0.0.0 --port=8080
```

---

## 9. DAFTAR DOKUMENTASI

| No | File | Deskripsi |
|----|------|-----------|
| 1 | [ARCHITECTURE.md](ARCHITECTURE.md) | Arsitektur sistem keseluruhan |
| 2 | [DATABASE_TABLES.md](DATABASE_TABLES.md) | Struktur database lengkap |
| 3 | [DEVELOPER_GUIDE.md](DEVELOPER_GUIDE.md) | Panduan developer |
| 4 | [DOC_DOME_RULES.md](DOC_DOME_RULES.md) | Business rules DOME |
| 5 | [USER_MANUAL.md](USER_MANUAL.md) | Manual pengguna |
| 6 | [so_sync_documentation.md](so_sync_documentation.md) | Dokumentasi SO Sync ke RCM |
| 7 | [so_sync_flow.md](so_sync_flow.md) | Flow diagram SO Sync |
| 8 | [so_sync_logic.md](so_sync_logic.md) | Logic SO Sync |
| 9 | [so_sync_schema.dbml](so_sync_schema.dbml) | Schema DBML SO Sync |
| 10 | [SO_APPROVAL_WORKFLOW.md](SO_APPROVAL_WORKFLOW.md) | Workflow SO Approval |
| 11 | [SO_APPROVAL_WORKFLOW_FINAL.md](SO_APPROVAL_WORKFLOW_FINAL.md) | Final SO Approval Workflow |
| 12 | [SO_APPROVAL_FLOW_ANALYSIS.md](SO_APPROVAL_FLOW_ANALYSIS.md) | Analisis flow SO Approval |
| 13 | [SO_APPROVAL_VALIDATION_DATA_SOURCES.md](SO_APPROVAL_VALIDATION_DATA_SOURCES.md) | Sumber data validasi |
| 14 | [CHAT_SYSTEM_DOCUMENTATION.md](CHAT_SYSTEM_DOCUMENTATION.md) | Dokumentasi sistem chat |
| 15 | [FINANCE_UI_DOCUMENTATION.md](FINANCE_UI_DOCUMENTATION.md) | Dokumentasi UI Finance |
| 16 | [WAREHOUSE_MODULE_PLANNING.md](WAREHOUSE_MODULE_PLANNING.md) | Planning modul warehouse |
| 17 | [WAREHOUSE_WORKFLOW_ANALYSIS.md](WAREHOUSE_WORKFLOW_ANALYSIS.md) | Analisis workflow warehouse |
| 18 | [ar-gantungan-feature.md](ar-gantungan-feature.md) | Fitur AR Gantungan |
| 19 | [GANTUNGAN_INVOICE_FEATURE.md](GANTUNGAN_INVOICE_FEATURE.md) | Fitur Gantungan Invoice |
| 20 | [GANTUNGAN_INVOICE_UPDATE.md](GANTUNGAN_INVOICE_UPDATE.md) | Update Gantungan Invoice |
| 21 | [STOCK_CALCULATION_ANALYSIS.md](STOCK_CALCULATION_ANALYSIS.md) | Analisis perhitungan stok |
| 22 | [INVOICE_GENERATION_ANALYSIS.md](INVOICE_GENERATION_ANALYSIS.md) | Analisis generate invoice |
| 23 | [ordertake_invoice_flow_report.md](ordertake_invoice_flow_report.md) | Report flow ordertake |
| 24 | [branch-filter-documentation.md](branch-filter-documentation.md) | Dokumentasi filter branch |
| 25 | [SKU_HISTORY_DOCUMENTATION.md](SKU_HISTORY_DOCUMENTATION.md) | Dokumentasi SKU History |
| 26 | [SO_TRACKING_FEATURE.md](SO_TRACKING_FEATURE.md) | 🆕 Dokumentasi SO Tracking dengan Timeline |
| 27 | [INVOICE_READY_UNIT_FIX.md](INVOICE_READY_UNIT_FIX.md) | 🆕 Fix Hardcoded Unit di Invoice Ready |
| 28 | [PAYMENT_METHOD_FEATURE.md](PAYMENT_METHOD_FEATURE.md) | Fitur Payment Method (Cash/Credit) |

---

*Dokumen ini di-generate dari seluruh dokumentasi DOME System*
