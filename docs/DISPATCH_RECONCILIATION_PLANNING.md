# DISPATCH RECONCILIATION DASHBOARD PLANNING

**Date:** 2026-02-09
**Purpose:** Dashboard untuk monitoring dan cross-check 3 serah terima (Dispatching, Kasir, Gudang)

---

## 📊 KONSEP DASHBOARD

### Business Logic

Pengiriman **SELESAI** jika sudah melewati 3 pos serah terima:

```
┌─────────────────────────────────────────────────────────────────────────────────┐
│                    ALUR SERAH TERIMA LENGKAP                                    │
├─────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│  DISPATCH BERANGKAT                                                             │
│        │                                                                        │
│        ▼                                                                        │
│  ┌─────────────────┐                                                            │
│  │ 🚚 DELIVERY     │ Driver mengirim ke customer                               │
│  └────────┬────────┘                                                            │
│           │                                                                     │
│           ▼                                                                     │
│  ╔═════════════════════════════════════════════════════════════════════════╗   │
│  ║                    3 POS SERAH TERIMA                                    ║   │
│  ╠═════════════════════════════════════════════════════════════════════════╣   │
│  ║                                                                          ║   │
│  ║  ┌─────────────────────┐  ┌─────────────────────┐  ┌──────────────────┐ ║   │
│  ║  │ 1️⃣ DISPATCHING      │  │ 2️⃣ KASIR            │  │ 3️⃣ GUDANG        │ ║   │
│  ║  │                     │  │                     │  │                  │ ║   │
│  ║  │ Status Pengiriman:  │  │ Status Pembayaran:  │  │ Status Barang:   │ ║   │
│  ║  │ • Delivered ✅      │  │ • Cash 💵           │  │ • Retur Cancel ❌│ ║   │
│  ║  │ • Cancel ❌         │  │ • Giro 🏦           │  │ • Reschedule 🔄  │ ║   │
│  ║  │ • Reschedule 🔄     │  │ • Transfer 📲       │  │                  │ ║   │
│  ║  │ • Partial 🟡        │  │ • Credit 💳         │  │                  │ ║   │
│  ║  │                     │  │ • E-Wallet 📱       │  │                  │ ║   │
│  ║  └─────────────────────┘  └─────────────────────┘  └──────────────────┘ ║   │
│  ║                                                                          ║   │
│  ╚═════════════════════════════════════════════════════════════════════════╝   │
│           │                                                                     │
│           ▼                                                                     │
│  ┌─────────────────────────────────────────────────────────────────────────┐   │
│  │                    ✅ PENGIRIMAN SELESAI (RECONCILED)                   │   │
│  │                                                                          │   │
│  │ Kondisi:                                                                 │   │
│  │ 1. Semua invoice sudah ada status pengiriman (Dispatching) ✓            │   │
│  │ 2. Semua invoice delivered sudah ada pembayaran (Kasir) ✓               │   │
│  │ 3. Semua invoice cancel/reschedule sudah retur barang (Gudang) ✓        │   │
│  └─────────────────────────────────────────────────────────────────────────┘   │
│                                                                                  │
└─────────────────────────────────────────────────────────────────────────────────┘
```

---

## 🔍 CROSS-CHECK LOGIC

### Aturan Reconciliation

| Dispatch Status | Harus ada di Kasir? | Harus ada di Gudang? |
|-----------------|---------------------|----------------------|
| Delivered ✅ | ✅ Ya (Pembayaran) | ❌ Tidak |
| Cancel ❌ | ❌ Tidak | ✅ Ya (Retur Barang) |
| Reschedule 🔄 | ❌ Tidak | ✅ Ya (Retur Barang) |
| Partial 🟡 | ✅ Ya (Sebagian) | ✅ Ya (Sisa Barang) |

### Formula Cross-Check

```
Per Invoice:
├── IF status = 'Delivered'
│   ├── CHECK: Ada payment di kasir? 
│   │   ├── Ya → ✅ Reconciled
│   │   └── Tidak → ⚠️ Pending Kasir
│   └── CHECK: Jumlah payment = invoice value?
│       ├── Ya → ✅ Match
│       └── Tidak → ⚠️ Selisih
│
├── IF status = 'Cancel' OR 'Reschedule'
│   └── CHECK: Ada di gudang retur?
│       ├── Ya → ✅ Reconciled
│       └── Tidak → ⚠️ Pending Gudang
│
└── IF status = 'Partial'
    ├── CHECK: Ada partial payment di kasir?
    └── CHECK: Ada partial retur di gudang?
```

---

## 📋 DASHBOARD COMPONENTS

### 1. Summary Stats Widget

```
┌────────────────────────────────────────────────────────────────────────────┐
│                         DISPATCH RECONCILIATION SUMMARY                     │
├────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐  ┌─────────────────────┐│
│  │ 📋 TOTAL    │  │ ✅ SELESAI  │  │ ⏳ PROSES   │  │ ⚠️ SELISIH         ││
│  │   DISPATCH  │  │ RECONCILED  │  │  PENDING    │  │  MISMATCH          ││
│  │             │  │             │  │             │  │                     ││
│  │    1,234    │  │    1,100    │  │     120     │  │       14           ││
│  │             │  │    89.1%    │  │    9.7%     │  │      1.2%          ││
│  └─────────────┘  └─────────────┘  └─────────────┘  └─────────────────────┘│
│                                                                             │
└────────────────────────────────────────────────────────────────────────────┘
```

### 2. Pending Handover Table (Belum Selesai)

| Dispatch Code | Date | Driver | Status Dispatch | Status Kasir | Status Gudang | Action |
|---------------|------|--------|-----------------|--------------|---------------|--------|
| DPC-001 | 05 Feb | Budi | ✅ Complete | ⏳ Pending | ✅ Complete | View |
| DPC-002 | 05 Feb | Andi | ✅ Complete | ✅ Complete | ⏳ Pending | View |
| DPC-003 | 04 Feb | Rudi | ⏳ Pending | - | - | View |

### 3. Mismatch Alert Table (Selisih)

| Invoice | Dispatch | Kasir | Gudang | Selisih | Keterangan |
|---------|----------|-------|--------|---------|------------|
| INV-001 | Rp 1.000.000 | Rp 950.000 | - | Rp 50.000 | Kurang bayar |
| INV-002 | Rp 500.000 | - | Rp 450.000 | Rp 50.000 | Kurang retur |

### 4. Timeline Progress per Dispatch

```
DPC-TGU0011-202504-0228
├── 📦 Dispatch: 05 Feb 06:00 ✅
│   └── 10 invoice berangkat
├── 🚚 Delivery: 05 Feb 08:00-16:00 ✅
│   ├── 8 delivered
│   ├── 1 cancel
│   └── 1 reschedule
├── 💰 Kasir: 05 Feb 18:00 ✅
│   └── 8 invoice dibayar (Rp 12.5M)
└── 📦 Gudang: ⏳ Pending
    └── 2 invoice menunggu retur barang
```

---

## 🗄️ DATABASE QUERIES

### Query 1: Get Dispatch Reconciliation Status

```sql
SELECT 
    dm.Dpcth_code_h,
    dm.Dptch_date,
    dm.Dpcth_Drv_code,
    dm.Dpch_status as dispatch_status,
    dm.Dpch_dispach_inv_total as total_invoice,
    dm.Dpch_dispach_inv_cash as delivered_count,
    dm.Dpch_dispach_inv_cancel as cancel_count,
    
    -- Dispatching Status
    CASE WHEN dm.Dpch_status = 'Close' THEN 'Complete' ELSE 'Pending' END as dispatching_status,
    
    -- Kasir Status (check if all delivered have payment)
    CASE 
        WHEN h.inv_statuspay = '02' THEN 'Complete'
        WHEN h.inv_statuspay = '01' THEN 'Partial'
        ELSE 'Pending'
    END as kasir_status,
    h.inv_totalbayar,
    h.inv_totalsisa,
    
    -- Gudang Status (check if cancel/reschedule have return)
    CASE 
        WHEN dm.Dpch_dispach_inv_cancel = 0 AND dm.Dpch_dispach_inv_reschedule = 0 THEN 'N/A'
        -- TODO: Check retur table
        ELSE 'Pending'
    END as gudang_status

FROM TGU_dispatch_main dm
LEFT JOIN TGU_tr_invoice_h_driver h ON h.inv_Dpcthcodeh = dm.Dpcth_code_h
WHERE dm.rec_status = '1'
ORDER BY dm.Dptch_date DESC
```

### Query 2: Invoice-Level Reconciliation

```sql
SELECT 
    d.inv_invoice_number,
    d.inv_value as dispatch_value,
    d.inv_status_pengiriman as delivery_status,
    
    -- Kasir Payment
    COALESCE(k_cash.kasirbranchclosing_value, 0) + 
    COALESCE(k_tf.kasirbranchclosing_value, 0) +
    COALESCE(k_giro.kasirbranchclosing_value, 0) as kasir_value,
    
    -- Calculate Difference
    d.inv_value - (
        COALESCE(k_cash.kasirbranchclosing_value, 0) + 
        COALESCE(k_tf.kasirbranchclosing_value, 0)
    ) as selisih

FROM TGU_tr_invoice_d_driver d
LEFT JOIN tr_acc_transaksi_kasirbranchclosing_invoice_in_driver_cash k_cash 
    ON k_cash.kasirbranchclosing_invinvoicenumber = d.inv_invoice_number
LEFT JOIN tr_acc_transaksi_kasirbranchclosing_invoice_in_driver_TF k_tf 
    ON k_tf.kasirbranchclosing_invinvoicenumber = d.inv_invoice_number
LEFT JOIN tr_acc_transaksi_kasirbranchclosing_invoice_in_driver_giro k_giro 
    ON k_giro.kasirbranchclosing_invinvoicenumber = d.inv_invoice_number
WHERE d.inv_Dpcthcodeh = @dispatch_code
```

---

## 📊 DASHBOARD TABS

### Tab 1: Overview
- Stats widget (Total, Selesai, Proses, Selisih)
- Chart: Trend reconciliation harian/mingguan
- Top 5 pending dispatch

### Tab 2: Pending Handover
- Table dispatch yang belum selesai di salah satu pos
- Filter by: Pos (Dispatching/Kasir/Gudang), Date, Area, Driver

### Tab 3: Mismatch / Selisih
- Table invoice dengan selisih nilai
- Highlight: Kurang bayar, Lebih bayar, Kurang retur, Lebih retur

### Tab 4: Detail per Dispatch
- Timeline progress setiap dispatch
- Cross-check table per invoice

---

## 🛠️ IMPLEMENTATION PLAN

### Phase 1: Create Service Class
```
app/Services/DispatchReconciliationService.php
├── getReconciliationSummary()
├── getPendingHandovers()
├── getMismatchInvoices()
├── getDispatchReconciliationDetail($dispatchCode)
├── calculateReconciliationStatus($dispatchCode)
└── crossCheckInvoice($invoiceNumber)
```

### Phase 2: Create Dashboard Page
```
app/Filament/Pages/DispatchReconciliationDashboard.php
├── Header Stats Widget
├── Pending Handover Table
├── Mismatch Alert Table
└── Export functionality
```

### Phase 3: Create Detail Resource/Page
```
Integration with existing DispatchMonitoringResource
├── Add "Reconciliation Status" column
├── Add "Cross-Check" action
└── Add Reconciliation tab in ViewDispatch
```

### Phase 4: Alerts & Notifications
```
├── Daily report: Pending handover > 24 hours
├── Alert: Mismatch detected
└── Weekly summary email
```

---

## 📁 FILES TO CREATE

1. **Service Class**
   - `app/Services/DispatchReconciliationService.php`

2. **Dashboard Page**
   - `app/Filament/Pages/DispatchReconciliationDashboard.php`

3. **Widgets**
   - `app/Filament/Widgets/ReconciliationStatsWidget.php`
   - `app/Filament/Widgets/PendingHandoverWidget.php`
   - `app/Filament/Widgets/MismatchAlertWidget.php`

4. **Views**
   - `resources/views/filament/pages/dispatch-reconciliation.blade.php`
   - `resources/views/filament/widgets/reconciliation-timeline.blade.php`

---

## 🎯 SUCCESS METRICS

| Metric | Target |
|--------|--------|
| Reconciliation Rate | > 95% dalam 24 jam |
| Mismatch Rate | < 2% |
| Pending > 48 hours | 0% |
| False Mismatch | < 0.5% |

---

## ⚠️ EDGE CASES

1. **Invoice Partial** - Sebagian delivered, sebagian cancel
   - Harus ada payment untuk yang delivered
   - Harus ada retur untuk yang cancel

2. **Multiple Payment** - 1 invoice dibayar beberapa kali
   - Sum semua payment harus = invoice value

3. **Retur Sebagian** - Tidak semua barang dalam invoice diretur
   - Perlu tracking per SKU, bukan per invoice

4. **Reschedule** - Barang kembali tapi akan dikirim ulang
   - Temporary di gudang, lalu dispatch ulang

---

## 🚀 NEXT STEPS

1. [ ] Buat DispatchReconciliationService.php
2. [ ] Buat query untuk reconciliation status
3. [ ] Buat dashboard page dengan stats widget
4. [ ] Implementasi pending handover table
5. [ ] Implementasi mismatch detection
6. [ ] Integration dengan DispatchMonitoringResource
7. [ ] Testing dengan data real
8. [ ] Alert untuk pending > 24 jam
