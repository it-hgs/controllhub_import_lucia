# Sales Order (SO) Approval Workflow

**Created:** 2026-01-26  
**Last Updated:** 2026-02-01  
**Status:** IMPLEMENTED ✅  
**Author:** Development Team

---

## Overview

Dokumen ini menjelaskan alur Sales Order dari import CSV sampai approval di sistem DOME.

**Perubahan Terbaru:**
- ✅ Auto-approve **DINONAKTIFKAN** - Semua SO wajib manual approval
- ✅ Single-level approval (tidak ada multi-level)
- ✅ Semua SO butuh approval (tidak hanya over-credit)
- ✅ SO over-credit ditandai sebagai **URGENT**
- ✅ **Credit Limit = WARNING ONLY** di SO Head (tetap bisa kirim)
- ✅ **AR/Gantungan = BLOCKING** di SO Approval (tidak bisa approve jika ada AR)

---

## Alur Lengkap

```
┌──────────────────────────────────────────────────────────────────────────────────────┐
│                           SALES ORDER APPROVAL WORKFLOW                               │
├──────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                       │
│  ┌─────────────────────────────────────────────────────────────────────────────────┐ │
│  │ STEP 1: IMPORT CSV                                                              │ │
│  │                                                                                  │ │
│  │   CSV File (Heinz/Lucia)                                                        │ │
│  │        │                                                                         │ │
│  │        ▼                                                                         │ │
│  │   ┌──────────────────────────────────────────┐                                  │ │
│  │   │  DOME MySQL: so_heads                    │                                  │ │
│  │   │  ─────────────────────────────────────── │                                  │ │
│  │   │  • so_number, so_date                    │                                  │ │
│  │   │  • retailer_code, sr_code                │                                  │ │
│  │   │  • order_quantity, order_amt             │                                  │ │
│  │   │  • so_status = dari CSV                  │                                  │ │
│  │   │  • upload_status = 'pending'             │                                  │ │
│  │   │  • approval_status = NULL                │                                  │ │
│  │   └──────────────────────────────────────────┘                                  │ │
│  └─────────────────────────────────────────────────────────────────────────────────┘ │
│                                          │                                            │
│                                          ▼                                            │
│  ┌─────────────────────────────────────────────────────────────────────────────────┐ │
│  │ STEP 2: VALIDASI (Di DOME)                                                      │ │
│  │                                                                                  │ │
│  │   ⚠️ Credit Limit Check     - WARNING ONLY (tetap bisa kirim, butuh approval)  │ │
│  │   ✅ Stock Check            - Cek ketersediaan stock                            │ │
│  │   ✅ Gantungan Check        - Cek hutang outstanding (INFO saja di SO Head)     │ │
│  │   ⏳ Blacklist Check        - Cek status retailer                               │ │
│  │   ⏳ Price Check            - Validasi harga                                    │ │
│  │   ✅ Retailer Valid Check   - Cek retailer ada di master                        │ │
│  │   ✅ SKU Valid Check        - Cek SKU ada di master                             │ │
│  │                                                                                  │ │
│  │   📝 NOTE: Credit limit tidak blocking, hanya warning. Keputusan di Approval.   │ │
│  │                                                                                  │ │
│  └─────────────────────────────────────────────────────────────────────────────────┘ │
│                                          │                                            │
│                                          ▼                                            │
│  ┌─────────────────────────────────────────────────────────────────────────────────┐ │
│  │ STEP 3: KIRIM KE RCM + BUAT APPROVAL RECORD                                     │ │
│  │                                                                                  │ │
│  │   DOME MySQL                          RCM SQL Server                            │ │
│  │   ───────────                         ──────────────────────────────────────    │ │
│  │                                                                                  │ │
│  │   so_heads ──────────────────────────► TGU_tr_ordertake_sales_h                │ │
│  │      │                                     │                                     │ │
│  │      │                                     ├─► TGU_tr_ordertake_sales_d          │ │
│  │      │                                     │      (per retailer)                │ │
│  │      │                                     │                                     │ │
│  │      │                                     └─► TGU_tr_ordertake_prod_d           │ │
│  │      │                                            (per SKU)                     │ │
│  │      │                                                                           │ │
│  │      │ Otomatis setelah sync:                                                    │ │
│  │      │ 1. Query credit limit dari tgu_ms_retailer                               │ │
│  │      │ 2. Hitung current AR dari tgu_tr_invoice_d                               │ │
│  │      │ 3. Tentukan is_urgent (over credit = true)                               │ │
│  │      │ 4. Buat record so_approvals dengan data lengkap                          │ │
│  │      │                                                                           │ │
│  │      │ Update status:                                                            │ │
│  │      │ • upload_status = 'sent'                                                 │ │
│  │      │ • approval_status = 'pending_approval'                                   │ │
│  │      │                                                                           │ │
│  │   📝 Note: Data di RCM berfungsi sebagai BACKUP                                 │ │
│  │           Approval dilakukan di DOME via so_approvals                           │ │
│  │                                                                                  │ │
│  └─────────────────────────────────────────────────────────────────────────────────┘ │
│                                          │                                            │
│                                          ▼                                            │
│  ┌─────────────────────────────────────────────────────────────────────────────────┐ │
│  │ STEP 4: APPROVAL (Di DOME - Single Level)                                       │ │
│  │                                                                                  │ │
│  │   ┌─────────────────────────────────────────────────────────────────────────┐   │ │
│  │   │  SO Approvals Resource (Filament)                                       │   │ │
│  │   │  ─────────────────────────────────────────────────────────────────────  │   │ │
│  │   │                                                                          │   │ │
│  │   │  Tab Filters:                                                            │   │ │
│  │   │  ┌─────────┬─────────┬─────────┬──────────┬──────────┐                  │   │ │
│  │   │  │  Semua  │ Pending │  Urgent │ Approved │ Rejected │                  │   │ │
│  │   │  └─────────┴─────────┴─────────┴──────────┴──────────┘                  │   │ │
│  │   │                                                                          │   │ │
│  │   │  Data ditampilkan:                                                       │   │ │
│  │   │  • Info Retailer (kode, nama)                                           │   │ │
│  │   │  • Nilai SO                                                              │   │ │
│  │   │  • Credit Limit & Current AR (sudah terisi otomatis)                    │   │ │
│  │   │  • Over Limit % (sudah terhitung)                                       │   │ │
│  │   │  • Status Urgent/Normal                                                  │   │ │
│  │   │  • Detail Item (SKU, qty, harga)                                        │   │ │
│  │   │                                                                          │   │ │
│  │   │  Actions (Single Level - No Multi-Level):                               │   │ │
│  │   │  ┌──────────────┐   ┌──────────────┐                                    │   │ │
│  │   │  │   APPROVE    │   │    REJECT    │                                    │   │ │
│  │   │  │   ✅         │   │      ❌      │                                    │   │ │
│  │   │  └──────────────┘   └──────────────┘                                    │   │ │
│  │   │                                                                          │   │ │
│  │   │  ⚠️ VALIDASI AR SEBELUM APPROVE:                                        │   │ │
│  │   │  Jika customer punya AR/Gantungan (inv_statuspay='01')                  │   │ │
│  │   │  → TIDAK BISA APPROVE (BLOCKING)                                        │   │ │
│  │   │  → Harus lunasi AR terlebih dahulu                                      │   │ │
│  │   │                                                                          │   │ │
│  │   └─────────────────────────────────────────────────────────────────────────┘   │ │
│  │                                                                                  │ │
│  │   Status Flow (Single Level):                                                    │ │
│  │   ─────────────────────────────                                                  │ │
│  │   'PENDING' ──► 'APPROVED'     (jika di-approve & TIDAK ADA AR)                 │ │
│  │             └──► 'REJECTED'    (jika di-reject via rejectSingle())              │ │
│  │             └──► 'BLOCKED'     (jika ada AR/Gantungan - tidak bisa approve)     │ │
│  │                                                                                  │ │
│  └─────────────────────────────────────────────────────────────────────────────────┘ │
│  │                                                                                  │ │
│  │   Status Flow (Single Level):                                                    │ │
│  │   ─────────────────────────────                                                  │ │
│  │   'PENDING' ──► 'APPROVED'     (jika di-approve via approveSingle())            │ │
│  │             └──► 'REJECTED'    (jika di-reject via rejectSingle())              │ │
│  │                                                                                  │ │
│  └─────────────────────────────────────────────────────────────────────────────────┘ │
│                                          │                                            │
│                                          ▼                                            │
│  ┌─────────────────────────────────────────────────────────────────────────────────┐ │
│  │ STEP 5: SETELAH APPROVAL                                                        │ │
│  │                                                                                  │ │
│  │   Jika APPROVED:                                                                │ │
│  │   ─────────────────                                                             │ │
│  │   • so_approvals.status = 'APPROVED'                                            │ │
│  │   • so_heads.approval_status = 'approved'                                       │ │
│  │   • Data di RCM bisa diproses ke tabel final                                    │ │
│  │   • Lanjut ke Invoice → Dispatch → Delivery                                     │ │
│  │                                                                                  │ │
│  │   Jika REJECTED:                                                                │ │
│  │   ─────────────────                                                             │ │
│  │   • so_approvals.status = 'REJECTED'                                            │ │
│  │   • so_approvals.rejection_reason = alasan                                      │ │
│  │   • so_heads.approval_status = 'rejected'                                       │ │
│  │   • Data tidak diproses                                                         │ │
│  │                                                                                  │ │
│  └─────────────────────────────────────────────────────────────────────────────────┘ │
│                                                                                       │
└──────────────────────────────────────────────────────────────────────────────────────┘
```

---

## Database Tables

### DOME MySQL (Local)

#### `so_heads` - Main SO data dari CSV import
| Column | Type | Description |
|--------|------|-------------|
| `so_status` | varchar | Status dari CSV (Closed/Rejected/etc) |
| `upload_status` | varchar | Status sync ke RCM (pending/sent/failed) |
| `approval_status` | varchar | Status approval (pending_approval/approved/rejected) |
| `so_approval_id` | bigint | FK ke so_approvals |
| `approved_by` | bigint | User ID yang approve |
| `approved_at` | timestamp | Waktu approval |
| `rejection_reason` | text | Alasan reject (jika ada) |

#### `so_approvals` - Approval records
| Column | Type | Description |
|--------|------|-------------|
| `approval_code` | varchar | Kode approval (APR-YYYYMMDD-XXXX) |
| `so_code` | varchar | Nomor SO |
| `retailer_code` | varchar | Kode retailer |
| `retailer_name` | varchar | Nama toko |
| `so_date` | date | Tanggal SO |
| `so_value` | decimal | Nilai total SO |
| `credit_limit` | decimal | Limit kredit (dari master) |
| `current_ar` | decimal | Saldo piutang saat ini |
| `over_limit_amount` | decimal | Jumlah over limit |
| `over_limit_percent` | decimal | Persentase over limit |
| `status` | varchar | PENDING/APPROVED/REJECTED |
| `is_urgent` | boolean | Flag SO over credit |
| `approved_by` | bigint | User ID approver |
| `approved_at` | timestamp | Waktu approval |
| `rejection_reason` | text | Alasan reject |

#### `so_approval_items` - Detail item per approval
| Column | Type | Description |
|--------|------|-------------|
| `so_approval_id` | bigint | FK ke so_approvals |
| `sku_code` | varchar | Kode SKU |
| `sku_name` | varchar | Nama produk |
| `qty_order` | int | Quantity order |
| `unit_price` | decimal | Harga satuan |
| `line_total` | decimal | Total per baris |

### RCM SQL Server (Remote)

| Table | Purpose |
|-------|---------|
| `TGU_tr_ordertake_sales_h` | SO Header (staging/backup) |
| `TGU_tr_ordertake_sales_d` | SO Detail per retailer |
| `TGU_tr_ordertake_prod_d` | SO Product per SKU |
| `tgu_ms_retailer` | Master retailer (credit_limit) |
| `tgu_tr_invoice_d` | Invoice data (untuk hitung AR) |

---

## Credit Check Logic

### Otomatis saat "Kirim ke Approval"

```php
// SoSyncService::getRetailerCreditInfo()

// 1. Ambil credit limit dari master retailer
$creditLimit = tgu_ms_retailer.credit_limit

// 2. Hitung current AR dari invoice belum lunas
$currentAr = SUM(tgu_tr_invoice_d.inv_value - inv_valuepay)
           WHERE inv_statuspay = '01'

// 3. Hitung available & over limit
$availableLimit = $creditLimit - $currentAr
$overLimitAmount = max(0, $soValue - $availableLimit)
$overLimitPercent = ($overLimitAmount / $creditLimit) * 100

// 4. Tentukan is_urgent
$isUrgent = $overLimitAmount > 0
```

### Contoh Kalkulasi
```
Retailer: TOKO ABC
─────────────────────────────────────────────
Credit Limit     :  Rp 100.000.000  (dari Master)
Invoice Unpaid   :  Rp  70.000.000  (dari Invoice)
Available        :  Rp  30.000.000  (sisa limit)
─────────────────────────────────────────────
SO Value         :  Rp  50.000.000  (dari SO)
─────────────────────────────────────────────
Over Limit       :  Rp  20.000.000  (50jt - 30jt)
Over Percent     :  20%             (20jt / 100jt)
─────────────────────────────────────────────
Status           :  PENDING + URGENT ⚠️
```

---

## Status Values

### upload_status (Sync ke RCM)
| Value | Description |
|-------|-------------|
| `pending` | Belum dikirim ke RCM |
| `sent` | Berhasil dikirim ke RCM |
| `failed` | Gagal kirim ke RCM |

### approval_status (di so_heads)
| Value | Description |
|-------|-------------|
| `NULL` | Belum di-sync ke RCM |
| `pending_approval` | Menunggu approval |
| `approved` | Sudah di-approve |
| `rejected` | Ditolak |

### status (di so_approvals)
| Value | Description |
|-------|-------------|
| `PENDING` | Menunggu approval |
| `APPROVED` | Sudah di-approve |
| `REJECTED` | Ditolak |

### is_urgent (di so_approvals)
| Value | Description |
|-------|-------------|
| `true` | SO melebihi credit limit (perlu perhatian) |
| `false` | SO dalam batas credit limit normal |

---

## Implementation Files

### Models
- `app/Models/SoHead.php` - SO data model dengan approval columns
- `app/Models/SoApproval.php` - Approval record model
- `app/Models/SoApprovalItem.php` - Approval item model
- `app/Models/SqlServer/Retailer.php` - Master retailer (credit_limit)

### Services
- `app/Services/SoSyncService.php` - Sync SO ke RCM + create approval
- `app/Services/SoApprovalService.php` - Approval business logic

### Filament Resources
- `app/Filament/Resources/SoApprovalResource.php` - Resource definition
- `app/Filament/Resources/SoApprovals/Pages/ListSoApprovals.php` - List dengan tab filters
- `app/Filament/Resources/SoApprovals/Pages/ViewSoApproval.php` - View dengan approve/reject buttons
- `app/Filament/Resources/SoApprovals/Tables/SoApprovalsTable.php` - Table columns
- `app/Filament/Resources/SoApprovals/Schemas/SoApprovalInfolist.php` - Detail infolist

### Dashboard
- `app/Filament/Pages/SoApprovalDashboard.php` - Approval dashboard
- `resources/views/filament/pages/so-approval-dashboard.blade.php` - Dashboard view

---

## Implementation Checklist

- [x] Migration untuk approval columns di so_heads
- [x] Model SoApproval dengan approveSingle() & rejectSingle()
- [x] Model SoApprovalItem untuk detail produk
- [x] Service SoApprovalService dengan createApprovalFromSoAlways()
- [x] SoSyncService dengan processApprovalAfterSync()
- [x] Filament Resource SoApprovalResource
- [x] ListSoApprovals dengan tab filters (Semua, Pending, Urgent, Approved, Rejected)
- [x] ViewSoApproval dengan Approve/Reject buttons
- [x] SoApprovalInfolist dengan detail item
- [x] SoApprovalDashboard dengan stats ringkasan
- [x] Auto-approve DINONAKTIFKAN
- [x] Single-level approval (tanpa multi-level)
- [x] Semua SO wajib approval (tidak hanya over-credit)

---

*Last Updated: 2026-02-01*
*Documentation includes latest SQL Server table structures for SO Head workflow*
