# WAREHOUSE WORKFLOW ANALYSIS REPORT

**Date:** 2026-01-23  
**Database:** RCM SQL Server (connection: sqlsrv_tgu)  
**Purpose:** Memahami alur dari SO sampai delivery ke customer

---

## 📊 SUMMARY OF FINDINGS

### Tabel Utama yang Ditemukan

| Phase | Table Name | Records | Description |
|-------|------------|---------|-------------|
| **PICKING** | `tgu_pickinglist_rack_h` | 87,505 | Picking List Header |
| **PICKING** | `tgu_pickinglist_rack_d` | 4,259,444 | Picking List Detail |
| **PICKING** | `tgu_pickinglist_rack_trolley` | 4,141,636 | Trolley tracking |
| **PACKING** | `tgu_packing_list_h` | - | Packing Header |
| **PACKING** | `tgu_packing_list_product` | - | Packing Product |
| **PACKING** | `tgu_packing_list_koli` | - | Koli/Box tracking |
| **PACKING** | `tgu_packing_list_tracking` | 459,203 | Packing tracking |
| **TRANSIT** | `TGU_tr_inv_out_h_transit` | - | Transit Out Header |
| **TRANSIT** | `TGU_tr_inv_out_d_transit` | - | Transit Out Detail |
| **DISPATCH** | `TGU_dispatch_h` | - | Dispatch Header |
| **DISPATCH** | `TGU_dispatch_d` | - | Dispatch Detail |
| **DISPATCH** | `TGU_dispatch_main` | - | Dispatch Main |
| **DISPATCH** | `TGU_dispatch_prod` | - | Dispatch Product |
| **DELIVERY** | `API_TR_Delivery_Order_H` | - | Delivery Order Header |
| **DELIVERY** | `API_TR_Delivery_Order_D` | - | Delivery Order Detail |
| **DRIVER** | `TGU_tr_invoice_h_driver` | - | Driver Invoice Header |
| **DRIVER** | `TGU_tr_invoice_d_driver` | - | Driver Invoice Detail |
| **INVOICE OUT** | `TGU_tr_invoice_out_h` | 11,977 | Invoice Out Header |
| **INVOICE OUT** | `TGU_tr_invoice_out_d` | 18,681 | Invoice Out Detail |
| **STOCK** | `TGU_tr_inv_main_mutasi_rack` | 5,761,351 | Stock Mutation per Rack |

---

## 🔄 WAREHOUSE WORKFLOW DIAGRAM

```
┌─────────────────────────────────────────────────────────────────────────────────┐
│                            WAREHOUSE WORKFLOW                                    │
│                     (SO → Picking → Packing → Delivery → Invoice)               │
├─────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│  ┌─────────────────────────────────────────────────────────────────────────────┐│
│  │ PHASE 1: SALES ORDER (SO)                                                   ││
│  │                                                                              ││
│  │ Tables:                                                                      ││
│  │   • TGU_tr_ordertake_sales_h_import_lucia  - SO Header (DOME Import)        ││
│  │   • TGU_tr_ordertake_sales_d_import_lucia  - SO Detail (per retailer)       ││
│  │   • TGU_tr_ordertake_prod_d_import_lucia   - SO Product (per SKU)           ││
│  │                                                                              ││
│  │ Flow: CSV Upload → Validation → Approval → Create Invoice Draft             ││
│  └──────────────────────────────────────────────────────────┬──────────────────┘│
│                                                              │                   │
│                                                              ▼                   │
│  ┌─────────────────────────────────────────────────────────────────────────────┐│
│  │ PHASE 2: INVOICE CREATION                                                   ││
│  │                                                                              ││
│  │ Tables:                                                                      ││
│  │   • tr_inv_draft_main            - Invoice Draft (414,404 records)          ││
│  │   • Tr_Invoice_Main              - Final Invoice (409,389 records)          ││
│  │   • Tr_Invoice_main_product      - Invoice Products (3,293,322 records)     ││
│  │   • tgu_tr_invoice_d             - Invoice Detail/Outstanding (347,142)     ││
│  │                                                                              ││
│  │ Flow: Draft → Approval → Final Invoice → Outstanding Entry                  ││
│  └──────────────────────────────────────────────────────────┬──────────────────┘│
│                                                              │                   │
│                                                              ▼                   │
│  ┌─────────────────────────────────────────────────────────────────────────────┐│
│  │ PHASE 3: PICKING (Warehouse)                                                ││
│  │                                                                              ││
│  │ Tables:                                                                      ││
│  │   • tgu_pickinglist_rack_h       - Picking Header (87,505 records)          ││
│  │   • tgu_pickinglist_rack_d       - Picking Detail (4,259,444 records)       ││
│  │   • tgu_pickinglist_rack_trolley - Trolley tracking (4,141,636 records)     ││
│  │                                                                              ││
│  │ Key Columns:                                                                 ││
│  │   • pl_rack_code      - Picking list code                                   ││
│  │   • pl_dispaching_h   - Link to dispatch                                    ││
│  │   • pl_invoice        - Link to invoice                                     ││
│  │   • pl_rack_sku       - SKU being picked                                    ││
│  │   • pl_rack_qty       - Quantity to pick                                    ││
│  │   • pl_rack_vehicle   - Assigned vehicle                                    ││
│  │                                                                              ││
│  │ Flow: Generate Pick List → Pick Items from Rack → Update Trolley           ││
│  └──────────────────────────────────────────────────────────┬──────────────────┘│
│                                                              │                   │
│                                                              ▼                   │
│  ┌─────────────────────────────────────────────────────────────────────────────┐│
│  │ PHASE 4: PACKING                                                            ││
│  │                                                                              ││
│  │ Tables:                                                                      ││
│  │   • tgu_packing_list_h           - Packing Header                           ││
│  │   • tgu_packing_list_invoice     - Link to invoices                         ││
│  │   • tgu_packing_list_product     - Products packed                          ││
│  │   • tgu_packing_list_koli        - Koli/Box details                         ││
│  │   • tgu_packing_list_tracking    - Packing tracking (459,203 records)       ││
│  │   • packing_list_validasi        - Packing validation                       ││
│  │                                                                              ││
│  │ Flow: Receive from Picking → Pack into Koli/Boxes → Validate                ││
│  └──────────────────────────────────────────────────────────┬──────────────────┘│
│                                                              │                   │
│                                                              ▼                   │
│  ┌─────────────────────────────────────────────────────────────────────────────┐│
│  │ PHASE 5: DISPATCH / LOADING                                                 ││
│  │                                                                              ││
│  │ Tables:                                                                      ││
│  │   • TGU_dispatch_main            - Trip/Trip Grouping (66,883 records)      ││
│  │   • TGU_dispatch_h               - Invoice per Trip (575,989 records)       ││
│  │   • TGU_dispatch_d               - Detail Products (5,876,094 records)      ││
│  │   • TGU_dispatch_prod            - Dispatch Products                        ││
│  │   • TGU_dispatch_openingclosing_h/d - Opening/Closing tracking             ││
│  │   • ms_vehicle                   - Vehicle Master                           ││
│  │                                                                              ││
│  │ ⭐ GROUPING STRUCTURE (Invoice Grouping per Truck):                         ││
│  │   TGU_dispatch_main (1 Trip)                                                ││
│  │       └── TGU_dispatch_h (Multiple Invoices) - avg 199 invoices/trip        ││
│  │           └── TGU_dispatch_d (Detail Products per Invoice)                  ││
│  │                                                                              ││
│  │ Key Columns dispatch_main:                                                   ││
│  │   • Dpcth_code_h      - Dispatch code (e.g. DPC-TGU0008-202504-0333)        ││
│  │   • Dpcth_Vhcl_code   - Vehicle assignment                                  ││
│  │   • Dpcth_Drv_code    - Driver assignment                                   ││
│  │   • Dpch_status       - Status (Open, Close, PLANING, Reschedule)           ││
│  │   • Dpch_dispach_inv_total - Total invoices in trip                         ││
│  │   • Dpch_KM_Awal/Akhir - KM start/end                                       ││
│  │   • Dpch_Tol_Estimasi/Realisasi - Toll estimate/actual                     ││
│  │                                                                              ││
│  │ Key Columns dispatch_h:                                                      ││
│  │   • Dpcth_code_h      - Link to dispatch_main                               ││
│  │   • Dpcth_SO          - Invoice number (e.g. IN/STR/20/181917)              ││
│  │   • Dpch_retail       - Retailer code                                       ││
│  │   • Dpch_value        - Invoice value                                       ││
│  │   • pod_drv_time      - POD driver time                                     ││
│  │   • driver_delivery_time - Actual delivery time                             ││
│  │                                                                              ││
│  │ Status Values:                                                               ││
│  │   • Close: 53,086 trips (completed)                                         ││
│  │   • Open: 12,843 trips (active)                                             ││
│  │   • PLANING: 896 trips (planned)                                            ││
│  │   • Reschedule: 58 trips                                                    ││
│  │                                                                              ││
│  │ Flow: Group Invoices → Assign Vehicle → Load Items → Dispatch Opening       ││
│  └──────────────────────────────────────────────────────────────────────────────┘│
│                                                              │                   │
│                                                              ▼                   │
│  ┌─────────────────────────────────────────────────────────────────────────────┐│
│  │ PHASE 6: TRANSIT (Temporary Holding)                                        ││
│  │                                                                              ││
│  │ Tables:                                                                      ││
│  │   • TGU_tr_inv_out_h_transit     - Transit Out Header                       ││
│  │   • TGU_tr_inv_out_d_transit     - Transit Out Detail                       ││
│  │   • TGU_tr_inv_main_mutasi_rack  - Rack with ms_rack_code = 'Transit'       ││
│  │                                                                              ││
│  │ Flow: Stock moves to Transit rack → Await vehicle loading                   ││
│  └──────────────────────────────────────────────────────────┬──────────────────┘│
│                                                              │                   │
│                                                              ▼                   │
│  ┌─────────────────────────────────────────────────────────────────────────────┐│
│  │ PHASE 7: DRIVER ASSIGNMENT & DELIVERY                                       ││
│  │                                                                              ││
│  │ Tables:                                                                      ││
│  │   • TGU_tr_invoice_h_driver      - Driver Invoice Header                    ││
│  │   • TGU_tr_invoice_d_driver      - Driver Invoice Detail                    ││
│  │   • TGU_tr_invoice_d_driver_sku  - Driver SKU Details                       ││
│  │   • ms_driver                    - Driver Master                            ││
│  │   • API_TR_Delivery_Order_H      - Delivery Order Header                    ││
│  │   • API_TR_Delivery_Order_D      - Delivery Order Detail                    ││
│  │   • TGU_ms_kurir_delivery        - Courier/Delivery Master                  ││
│  │   • TGU_ms_kurir_delivery_status - Delivery Status Master                   ││
│  │                                                                              ││
│  │ Flow: Assign Driver → Create Delivery Order → Deliver to Customer           ││
│  └──────────────────────────────────────────────────────────┬──────────────────┘│
│                                                              │                   │
│                                                              ▼                   │
│  ┌─────────────────────────────────────────────────────────────────────────────┐│
│  │ PHASE 8: INVOICE OUT (Delivery Confirmation)                                ││
│  │                                                                              ││
│  │ Tables:                                                                      ││
│  │   • TGU_tr_invoice_out_h         - Invoice Out Header (11,977 records)      ││
│  │   • TGU_tr_invoice_out_d         - Invoice Out Detail (18,681 records)      ││
│  │   • TGU_tr_invoice_out_d_invoice - Invoice Link (11,803 records)            ││
│  │                                                                              ││
│  │ Key Columns:                                                                 ││
│  │   • Inv_code                     - Invoice Out code                         ││
│  │   • invoice_number               - Link to tgu_tr_invoice_d                 ││
│  │   • driver_code                  - Assigned driver                          ││
│  │   • delivery_status              - Delivery status                          ││
│  │                                                                              ││
│  │ Flow: Delivery Complete → Update Invoice Out → Update Outstanding           ││
│  └──────────────────────────────────────────────────────────┬──────────────────┘│
│                                                              │                   │
│                                                              ▼                   │
│  ┌─────────────────────────────────────────────────────────────────────────────┐│
│  │ PHASE 9: PAYMENT COLLECTION                                                 ││
│  │                                                                              ││
│  │ Tables:                                                                      ││
│  │   • tgu_tr_invsales_pay_h        - Payment Header (27,030 records)          ││
│  │   • tgu_tr_invsales_pay_d        - Payment Detail (1,061,616 records)       ││
│  │   • tr_acc_transaksi_kasir_*     - Kasir Closing Tables (40+ tables)        ││
│  │                                                                              ││
│  │ Payment Sources:                                                             ││
│  │   • DRIVER - Cash on delivery (147K records)                                ││
│  │   • SALES  - Collection by sales (60K records)                              ││
│  │   • NONE   - Direct payment (853K records)                                  ││
│  │                                                                              ││
│  │ Flow: Collect Payment → Record in Payment Table → Kasir Closing             ││
│  └─────────────────────────────────────────────────────────────────────────────┘│
│                                                                                  │
└─────────────────────────────────────────────────────────────────────────────────┘
```

---

## 📁 FILE REFERENCES

### Existing Analysis Files

| File | Description |
|------|-------------|
| [analyze_rack_transit.php](../analyze_rack_transit.php) | Transit rack analysis |
| [verify_stock_akhir.php](../verify_stock_akhir.php) | Stock_akhir verification |
| [check_warehouse_planning.php](../check_warehouse_planning.php) | Warehouse performance test |
| [track_stock_history.php](../track_stock_history.php) | Stock history tracking |
| [analyze_warehouse_workflow.php](../analyze_warehouse_workflow.php) | **NEW** Full workflow analysis |

### Existing Documentation

| File | Description |
|------|-------------|
| [WAREHOUSE_MODULE_PLANNING.md](WAREHOUSE_MODULE_PLANNING.md) | Warehouse module planning |
| [DATABASE_TABLES.md](DATABASE_TABLES.md) | Database tables reference |
| [ordertake_invoice_flow_report.md](ordertake_invoice_flow_report.md) | SO to Invoice flow |
| [so_sync_flow.md](so_sync_flow.md) | SO sync documentation |

### Config Files

| File | Description |
|------|-------------|
| [config/warehouse.php](../config/warehouse.php) | Area to rack mapping |
| [config/database.php](../config/database.php) | Database connections |

---

## 🗄️ KEY TABLE DETAILS

### 1. Picking List Header (`tgu_pickinglist_rack_h`)

```sql
Key Columns:
- pl_rack_code        -- Primary key (picking list code)
- pl_dispaching_h     -- Link to dispatch header
- pl_invoice          -- Invoice reference
- pl_rack_date        -- Picking date
- pl_rack_vehicle     -- Assigned vehicle
- pl_rack_type        -- Type of picking
- pl_rack_gudang      -- Warehouse
- pl_branch           -- Branch
- pl_client           -- Client (Heinz, etc.)
- packing_list_type   -- Packing list type
```

### 2. Picking List Detail (`tgu_pickinglist_rack_d`)

```sql
Key Columns:
- pl_rack_code        -- Link to header
- pl_rack_sku         -- SKU internal code
- pl_rack_sku_business      -- SKU business code
- pl_rack_sku_business_order -- SKU order code
- pl_rack_qty         -- Quantity to pick
- pl_rack_tracking    -- Rack location
```

### 3. Packing List (`tgu_packing_list_h`)

```sql
Key Columns (estimated):
- packing_code        -- Primary key
- picking_code        -- Link to picking list
- invoice_number      -- Invoice reference
- koli_count          -- Number of boxes
- packing_date        -- Packing date
- status              -- Packing status
```

### 4. Dispatch Main - Trip/Grouping (`TGU_dispatch_main`)

```sql
-- 66,883 records - Merupakan GROUPING invoice per truck/trip
Key Columns:
- Dpcth_code_h          -- Primary key (e.g. DPC-TGU0008-202504-0333)
- Dpcth_Vhcl_code       -- Vehicle code (e.g. B3237TJN)
- Dpcth_Drv_code        -- Driver name
- Dptch_date            -- Dispatch date
- Dpch_status           -- Status: Open, Close, PLANING, Reschedule
- Dpch_type             -- Type: DAI, Gain Yum, etc.
- Dpch_value            -- Total value semua invoice dalam trip
- Dpch_dispach_inv_total   -- Total jumlah invoice dalam 1 trip
- Dpch_dispach_inv_cash    -- Jumlah invoice cash
- Dpch_dispach_inv_cancel  -- Jumlah invoice cancel
- Dpch_dispach_inv_partial -- Jumlah invoice partial
- Dpch_dispach_inv_reschedule -- Jumlah invoice reschedule
- Dpch_KM_Awal          -- KM start
- Dpch_KM_Akhir         -- KM end
- Dpch_Tol_Estimasi     -- Toll estimate
- Dpch_Tol_Realisasi    -- Toll actual
- Dptch_Est_Delivery_date -- Estimated delivery date
```

### 5. Dispatch Header - Per Invoice (`TGU_dispatch_h`)

```sql
-- 575,989 records - Setiap row = 1 Invoice dalam 1 Trip
-- Satu Trip (dispatch_main) bisa punya banyak invoice
Key Columns:
- Dpcth_code_h          -- Link to dispatch_main (same code)
- Dpcth_SO              -- Invoice number (e.g. IN/STR/20/181917)
- Dpcth_Vhcl_code       -- Vehicle code
- Dpcth_Drv_code        -- Driver name
- Dptch_date            -- Dispatch date
- Dpch_status           -- Open, Close
- Dpch_retail           -- Retailer code
- Dpch_salesresentatip  -- Sales code
- Dpch_value            -- Invoice value
- pod_drv_time          -- POD driver time
- driver_delivery_time  -- Actual delivery time
- Dptch_mobile_pod_delivery_time -- Mobile POD time
- Dptch_Est_Delivery_date -- Estimated delivery date
```

### 6. Dispatch Detail - Products (`TGU_dispatch_d`)

```sql
-- 5,876,094 records - Detail produk per invoice
Key Columns:
- Dptch_code_h          -- Link to dispatch_h
- Dptch_code_d          -- Detail code
- Dptch_SO              -- SO/Invoice number
- Dptch_Product         -- Product code
- Dptch_Inv_ref_code    -- Invoice reference
- Dptch_unit_quantity   -- Quantity ordered
- Dptch_unit            -- Unit
- Dptch_unit_price      -- Unit price
- Dptch_qty_terima      -- Quantity received/delivered
- Dptch_status          -- Delivery status
- Dptch_reason          -- Reason (if not delivered)
- Dptch_dest_code       -- Destination code
```

### 7. Invoice Out (`TGU_tr_invoice_out_h`)

```sql
Key Columns:
- Inv_code            -- Primary key
- invoice_number      -- Link to tgu_tr_invoice_d.inv_invoice_number
- driver_code         -- Driver assignment
- delivery_date       -- Delivery date
- delivery_status     -- Status
```

---

## 🔗 RELATIONSHIP DIAGRAM

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                          TABLE RELATIONSHIPS                                 │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                              │
│  TGU_tr_ordertake_sales_h_import_lucia (SO Header)                          │
│           │                                                                  │
│           ├──▶ TGU_tr_ordertake_sales_d_import_lucia (SO Detail)            │
│           │         │                                                        │
│           │         └──▶ TGU_tr_ordertake_prod_d_import_lucia (SO Product)  │
│           │                                                                  │
│           ▼                                                                  │
│  tr_inv_draft_main (Invoice Draft)                                          │
│           │                                                                  │
│           ▼                                                                  │
│  Tr_Invoice_Main ────────────▶ Tr_Invoice_main_product                      │
│           │                                                                  │
│           ▼                                                                  │
│  tgu_tr_invoice_d (Outstanding) ◀───────────────────────────────────┐       │
│           │                                                          │       │
│           │                                                          │       │
│  ┌────────┴────────┐                                                 │       │
│  │                 │                                                 │       │
│  ▼                 ▼                                                 │       │
│  tgu_pickinglist_rack_h ──▶ tgu_pickinglist_rack_d                   │       │
│           │                         │                                │       │
│           │                         ▼                                │       │
│           │                 tgu_pickinglist_rack_trolley             │       │
│           │                                                          │       │
│           ▼                                                          │       │
│  tgu_packing_list_h ───────▶ tgu_packing_list_product                │       │
│           │                         │                                │       │
│           │                         ▼                                │       │
│           │                 tgu_packing_list_koli                    │       │
│           │                                                          │       │
│           ▼                                                          │       │
│  TGU_dispatch_main (Trip/Grouping)                                   │       │
│           │                                                          │       │
│           └──────┬─────────────────┐                                 │       │
│                  │                 │                                 │       │
│                  ▼                 ▼                                 │       │
│  TGU_dispatch_h (Invoice 1)  TGU_dispatch_h (Invoice 2) ... (n)      │       │
│           │                         │                                │       │
│           └────────────┬────────────┘                                │       │
│                        │                                             │       │
│                        ▼                                             │       │
│                TGU_dispatch_d ────────────▶ TGU_dispatch_prod        │       │
│                                                                      │       │
│           ▼                                                          │       │
│  TGU_tr_invoice_out_h ──────▶ TGU_tr_invoice_out_d ─────────────────┘       │
│           │                         │                                        │
│           │                         ▼                                        │
│           │                 TGU_tr_invoice_out_d_invoice                     │
│           │                                                                  │
│           ▼                                                                  │
│  tgu_tr_invsales_pay_h ─────▶ tgu_tr_invsales_pay_d                         │
│           │                                                                  │
│           ▼                                                                  │
│  tr_acc_transaksi_kasir_* (Kasir Closing)                                   │
│                                                                              │
└─────────────────────────────────────────────────────────────────────────────┘
```

---

## 📊 STOCK MUTATION TRACKING

### TGU_tr_inv_main_mutasi_rack (5.7M records)

Key stock tracking table that records every in/out movement:

```sql
Key Columns:
- ms_product_business_order_code  -- SKU code
- ms_rack_code                    -- Rack location (including 'Transit')
- Qty_in                          -- Quantity in
- Qty_out                         -- Quantity out
- Stock_akhir                     -- Running balance
- rec_areacode                    -- Area code (TGU0008, TGU0011, etc.)
- rec_comcode                     -- Company code
- unit_bisnis                     -- Business unit (Heinz, Heinz Project)
- rec_dateupdate                  -- Last update timestamp
```

### Rack Codes

| Rack Prefix | Area | Description |
|-------------|------|-------------|
| CKG | TGU0012 | Cengkareng |
| JGL | TGU0011 | Jonggol |
| PHT | TGU0013 | Permata |
| STR, STRMM | TGU0008 | Sunter |
| Transit | All | Transit/Staging area |

---

## ⚠️ IMPORTANT NOTES

### 1. Transit Rack
- Transit is a **virtual rack** in `TGU_tr_inv_main_mutasi_rack`
- Items move to Transit when picked but not yet loaded
- EXCLUDE Transit from available stock calculations

### 2. Stock Calculation
- Use `Stock_akhir` from latest record per rack per SKU
- Don't sum `Qty_in - Qty_out` (already calculated in Stock_akhir)
- Always exclude Transit rack in stock queries

### 3. Multiple Data Flows
- DOME Import flow (TGU_tr_ordertake_*_import_lucia)
- Lucia Invoice Import flow (tgu_tr_invoice_h/d_import)
- Internal flow (various internal codes)

---

## 🔍 RECOMMENDED NEXT STEPS

1. **Deep dive into Picking tables** - Analyze `tgu_pickinglist_rack_h/d` structure
2. **Map Dispatch flow** - Understand `TGU_dispatch_*` tables
3. **Trace Invoice Out** - Link `TGU_tr_invoice_out_*` to delivery status
4. **Driver assignment** - Analyze `TGU_tr_invoice_*_driver` tables
5. **Build workflow dashboard** - Visualize SO → Delivery status

---

## 📋 SQL QUERIES FOR EXPLORATION

### Check Picking List by Invoice
```sql
SELECT TOP 10 *
FROM tgu_pickinglist_rack_h WITH (NOLOCK)
WHERE pl_invoice IS NOT NULL
ORDER BY rec_dateupdate DESC
```

### Check Dispatch Status
```sql
SELECT TOP 10 *
FROM TGU_dispatch_h WITH (NOLOCK)
ORDER BY rec_dateupdate DESC
```

### Check Invoice Out with Driver
```sql
SELECT TOP 10 *
FROM TGU_tr_invoice_out_h WITH (NOLOCK)
ORDER BY rec_dateadd DESC
```

### Check Transit Stock
```sql
SELECT TOP 20 ms_rack_code, COUNT(*) as cnt
FROM TGU_tr_inv_main_mutasi_rack WITH (NOLOCK)
WHERE ms_rack_code LIKE '%Transit%'
GROUP BY ms_rack_code
ORDER BY cnt DESC
```

---

## 📦 DISPATCH GROUPING DETAIL

### Struktur Grouping Invoice per Truck

Proses grouping invoice di dispatcher menggunakan 3 level tabel:

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                     DISPATCH GROUPING STRUCTURE                              │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                              │
│  TGU_dispatch_main (1 TRIP = 1 Truck Assignment)                            │
│  ┌─────────────────────────────────────────────────────────────────────────┐│
│  │ • 66,883 records total                                                  ││
│  │ • Rata-rata 199 invoice per trip                                        ││
│  │ • Key: Dpcth_code_h (e.g. DPC-TGU0008-202504-0333)                      ││
│  │ • Contains: Vehicle, Driver, Total Value, Trip Status                   ││
│  └────────────────────────────────────────┬────────────────────────────────┘│
│                                           │                                  │
│                  ┌────────────────────────┴────────────────────────┐        │
│                  │ ONE-TO-MANY                                     │        │
│                  ▼                                                 ▼        │
│  ┌──────────────────────────────┐     ┌──────────────────────────────┐     │
│  │ TGU_dispatch_h               │     │ TGU_dispatch_h               │     │
│  │ (Invoice 1)                  │     │ (Invoice 2)                  │ ... │
│  │ • Dpcth_SO: IN/STR/20/181917 │     │ • Dpcth_SO: IN/STR/20/181918 │     │
│  │ • Dpch_retail: BLI001        │     │ • Dpch_retail: BLI001        │     │
│  │ • Dpch_value: 482,121        │     │ • Dpch_value: 482,121        │     │
│  └──────────────────┬───────────┘     └──────────────────┬───────────┘     │
│                     │                                     │                  │
│                     │ ONE-TO-MANY                         │                  │
│                     ▼                                     ▼                  │
│  ┌──────────────────────────────┐     ┌──────────────────────────────┐     │
│  │ TGU_dispatch_d               │     │ TGU_dispatch_d               │     │
│  │ (Products in Invoice 1)      │     │ (Products in Invoice 2)      │     │
│  │ • Product A: 10 pcs          │     │ • Product A: 5 pcs           │     │
│  │ • Product B: 20 pcs          │     │ • Product C: 15 pcs          │     │
│  └──────────────────────────────┘     └──────────────────────────────┘     │
│                                                                              │
│  Total Records:                                                              │
│  • dispatch_main: 66,883 (trips)                                            │
│  • dispatch_h: 575,989 (invoices)                                           │
│  • dispatch_d: 5,876,094 (product lines)                                    │
│                                                                              │
└─────────────────────────────────────────────────────────────────────────────┘
```

### Status Dispatch

| Status | Count | Description |
|--------|-------|-------------|
| Close | 53,086 | Trip completed |
| Open | 12,843 | Trip active/in progress |
| PLANING | 896 | Trip planned/scheduled |
| Reschedule | 58 | Trip rescheduled |

### Query Examples

#### Get Trip with All Invoices
```sql
-- Get one trip with all its invoices
SELECT 
    m.Dpcth_code_h as trip_code,
    m.Dpcth_Vhcl_code as vehicle,
    m.Dpcth_Drv_code as driver,
    m.Dpch_status as trip_status,
    m.Dpch_value as total_value,
    h.Dpcth_SO as invoice_no,
    h.Dpch_retail as retailer,
    h.Dpch_value as invoice_value
FROM TGU_dispatch_main m
JOIN TGU_dispatch_h h ON h.Dpcth_code_h = m.Dpcth_code_h
WHERE m.Dpcth_code_h = 'DPC-TGU0008-202504-0333'
ORDER BY h.Dpcth_SO
```

#### Get Daily Trip Summary
```sql
-- Daily trip summary
SELECT 
    CAST(Dptch_date as DATE) as trip_date,
    COUNT(*) as total_trips,
    SUM(CASE WHEN Dpch_status = 'Close' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN Dpch_status = 'Open' THEN 1 ELSE 0 END) as active,
    SUM(CAST(Dpch_value as decimal(18,2))) as total_value
FROM TGU_dispatch_main
WHERE Dptch_date >= DATEADD(day, -7, GETDATE())
GROUP BY CAST(Dptch_date as DATE)
ORDER BY trip_date DESC
```

#### Get Vehicle Performance
```sql
-- Vehicle performance summary
SELECT 
    Dpcth_Vhcl_code as vehicle,
    COUNT(*) as total_trips,
    SUM(Dpch_dispach_inv_total) as total_invoices,
    AVG(CAST(Dpch_dispach_inv_total as float)) as avg_invoices_per_trip,
    SUM(CAST(Dpch_value as decimal(18,2))) as total_value
FROM TGU_dispatch_main
WHERE rec_datecreated >= DATEADD(month, -1, GETDATE())
    AND rec_status = '1'
GROUP BY Dpcth_Vhcl_code
ORDER BY total_trips DESC
```

---

*Report generated by analyze_warehouse_workflow.php*  
*Last updated: 2026-01-23*
