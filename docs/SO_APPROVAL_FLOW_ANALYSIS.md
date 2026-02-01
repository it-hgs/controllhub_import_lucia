# Sales Order Approval Flow - Analysis Update

**Date:** 2026-01-26
**Purpose:** Klarifikasi alur approval Sales Order berdasarkan analisis database RCM

---

## Hasil Analisis

### 1. Pertanyaan Awal
> "Approval Sales Order itu didapat dari hasil pengiriman setelah import ke RCM"

### 2. Temuan Database

#### A. Tabel Approval di RCM (`tr_approval_main_h`)
- **BUKAN untuk approval Sales Order!**
- Ini adalah approval untuk **Request Kasir (RK-xxx)**
- Format kode: `APR-yyyymm-xxxx`
- Multi-level approval: Division → GM → Director → Finance
- Status: 'Approved BOD', 'Pending', dll
- Total: 65,483 records

#### B. SO Import Flow (Heinz/Lucia)
```
Tr_SO_Import_Main (376,737 records)
     ↓
     [RCM Internal Process - AUTOMATIC]
     ↓
tgu_tr_invoice_d (Invoice dibuat)
     ↓
TGU_dispatch_h/d (Dispatch)
     ↓
API_TR_Delivery_Order_H (Delivery Confirmation)
```

#### C. Dispatch Status Values
| Status | Count | Description |
|--------|-------|-------------|
| **Delivered** | 362,088 | Sudah dikirim & dikonfirmasi |
| Open | 135,123 | Belum dikirim |
| Close | 39,731 | Selesai/ditutup |
| Reschedule | 15,119 | Dijadwal ulang |
| Cancel | 12,322 | Dibatalkan |
| PLANING | 11,304 | Dijadwalkan |

#### D. Ordertake Import Lucia
- `TGU_tr_ordertake_sales_h_import_lucia`: **0 records (KOSONG)**
- Artinya: SO dari staging langsung diproses ke final table

---

## 3. Kesimpulan

### Yang Dimaksud "Approval SO"

**BUKAN** approval manual sebelum SO jadi invoice.
**TAPI** konfirmasi bahwa barang sudah **DIKIRIM** (Dispatch Status = `Delivered`).

### Alur Sebenarnya di RCM

```
┌──────────────────────────────────────────────────────────────────────────┐
│                     CURRENT FLOW (AS-IS)                                  │
├──────────────────────────────────────────────────────────────────────────┤
│                                                                           │
│   [1] CSV Import (Heinz/Lucia)                                           │
│        ↓                                                                  │
│   [2] Tr_SO_Import_Main (Staging) ← rec_status = '1' (Active)            │
│        ↓                                                                  │
│   [3] RCM OTOMATIS buat Invoice (tgu_tr_invoice_d)                       │
│        ↓                                                                  │
│   [4] Invoice di-schedule ke Dispatch (TGU_dispatch_h/d)                 │
│        ↓                                                                  │
│   [5] Driver kirim barang                                                 │
│        ↓                                                                  │
│   [6] Status = 'Delivered' ← INI YANG DIANGGAP "APPROVED"                │
│        ↓                                                                  │
│   [7] Delivery Order (API_TR_Delivery_Order_H) sebagai bukti              │
│                                                                           │
└──────────────────────────────────────────────────────────────────────────┘
```

### Implikasi untuk DOME

1. **SO tidak perlu approval manual di DOME** - karena RCM langsung proses
2. **Monitoring**: DOME bisa monitor status dispatch untuk tracking
3. **Validasi Pre-Sync**: Credit limit, stock, blacklist check SEBELUM sync ke RCM

---

## 4. Rekomendasi

### Opsi A: Pertahankan Flow Saat Ini
- SO dari DOME → Sync ke RCM → Otomatis jadi Invoice
- Validasi (credit limit, stock) dilakukan SEBELUM sync
- Monitor dispatch status untuk tracking

### Opsi B: Tambah Approval Step di DOME
- SO dari DOME → **DOME Approval** → Sync ke RCM
- Approval bisa manual atau auto (rule-based)
- Cocok jika butuh kontrol lebih ketat

### Opsi C: Monitor Dispatch Status
- SO sudah di RCM → Monitor via DOME
- Dashboard untuk tracking: Open → Delivered → Cancel
- Alert untuk dispatch yang pending lama

---

## 5. Status Implementasi Saat Ini

| Feature | Status | Description |
|---------|--------|-------------|
| Credit Limit Check | ✅ Done | Validasi sebelum sync ke RCM |
| Stock Check | 🔄 Partial | Basic check implemented |
| Blacklist Check | ⏳ Planned | Check retailer status |
| Dispatch Monitoring | ❌ Not Yet | Dashboard tracking dispatch status |
| Auto-Approval | ❌ Not Yet | Rule-based auto approve |

---

## 6. Database Tables Reference

### SO Import (Staging)
- `Tr_SO_Import_Main` - 376,737 records (Heinz SO)
- `Tr_SO_Import_Main_d` - Detail per line item

### Ordertake (RCM Processing)
- `TGU_tr_ordertake_sales_h_import_lucia` - Staging (currently empty)
- `TGU_tr_ordertake_sales_h` - Final (480 records from handheld)

### Invoice
- `tgu_tr_invoice_d` - Invoice detail (links to SO via `inv_sales_order_number`)

### Dispatch
- `TGU_dispatch_h` - Dispatch header (576K+ records)
- `TGU_dispatch_d` - Dispatch detail per invoice

### Delivery
- `API_TR_Delivery_Order_H` - Delivery confirmation (744K records)

---

## 7. Pertanyaan untuk Klarifikasi

1. **Apakah benar "Approval SO" = konfirmasi pengiriman (Delivered)?**
2. **Atau butuh approval manual SEBELUM RCM proses jadi invoice?**
3. **Siapa yang akan approve? (DOME user / RCM user / Auto)?**
4. **Bagaimana dengan SO dari Handheld App? Perlu approval juga?**

---

*Generated from database analysis: 2026-01-26*
