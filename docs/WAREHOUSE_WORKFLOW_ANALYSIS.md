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

## 🖥️ DISPATCH UI PLANNING

### Rencana Implementasi UI Dispatch Viewer

#### A. Struktur File yang Dibutuhkan

```
app/
├── Filament/Resources/
│   └── DispatchResource/
│       ├── DispatchResource.php          (main resource)
│       ├── Pages/
│       │   ├── ListDispatches.php        (list trips)
│       │   └── ViewDispatch.php          (detail with invoices)
│       └── RelationManagers/
│           └── InvoicesRelationManager.php
│
├── Models/SqlServer/
│   ├── DispatchMain.php       (TGU_dispatch_main)
│   ├── DispatchH.php          (TGU_dispatch_h)
│   └── DispatchD.php          (TGU_dispatch_d)
```

#### B. UI Design - Hierarchical Table

```
┌─────────────────────────────────────────────────────────────────────────────┐
│  DISPATCH MANAGEMENT                                                         │
├─────────────────────────────────────────────────────────────────────────────┤
│  [Filter: Date Range] [Status: All ▼] [Vehicle: All ▼] [Driver: All ▼]      │
│  [🔍 Search by Dispatch Code / Invoice]                                      │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                              │
│  ┌── STATS CARDS ─────────────────────────────────────────────────────────┐ │
│  │ 📦 Total Trip: 1,234  │ 📄 Invoice: 12,345  │ 💰 Rp 1.2M  │ ✅ Close: 80% │
│  └────────────────────────────────────────────────────────────────────────┘ │
│                                                                              │
│  ┌── TRIP LIST (TGU_dispatch_main) ──────────────────────────────────────┐  │
│  │ ▶ DPC-TGU0008-202502-0333 │ B3237TJN │ Budi Driver │ 15 Inv │ 🟢 Close │  │
│  │ ▼ DPC-TGU0008-202502-0334 │ B9988XYZ │ Andi Driver │ 22 Inv │ 🟡 Open  │  │
│  │   ├─────────────────────────────────────────────────────────────────┤   │
│  │   │ INVOICES IN THIS TRIP (TGU_dispatch_h)                          │   │
│  │   ├──────────────────────────────────────────────────────────────────│   │
│  │   │ Invoice No         │ Retailer    │ Value      │ Delivery Time   │   │
│  │   │ IN/STR/20/181917   │ TK001-Jaya  │ Rp 482,121 │ 10:30 AM       │   │
│  │   │ IN/STR/20/181918   │ TK002-Makmur│ Rp 325,000 │ 11:15 AM       │   │
│  │   │   ▼ View Products (5 items)                                     │   │
│  │   │   ├── SKU: 150374 │ ABC SAM EP │ Qty: 10 │ Rp 48,212           │   │
│  │   │   ├── SKU: 150375 │ Heinz Mayo │ Qty: 5  │ Rp 32,500           │   │
│  │   │   └── ...                                                       │   │
│  │   └──────────────────────────────────────────────────────────────────┘   │
│  │ ▶ DPC-TGU0008-202502-0335 │ B1122ABC │ Candra      │ 18 Inv │ 🔵 PLANING│  │
│  └────────────────────────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────────────────┘
```

#### C. Column Specifications

**Main Table (Trips - TGU_dispatch_main)**

| Column | Source | Type | Notes |
|--------|--------|------|-------|
| Dispatch Code | `Dpcth_code_h` | String | Clickable → view detail |
| Vehicle | `Dpcth_Vhcl_code` | Badge | Color by vehicle type |
| Driver | `Dpcth_Drv_code` | String | Driver name |
| Date | `Dptch_date` | Date | Format: d-m-Y |
| Total Invoices | `Dpch_dispach_inv_total` | Numeric | Count invoices |
| Total Value | `Dpch_value` | Money IDR | Sum all invoice values |
| Status | `Dpch_status` | Badge | Open/Close/PLANING/Reschedule |
| KM Start | `Dpch_KM_Awal` | Numeric | Hidden by default |
| KM End | `Dpch_KM_Akhir` | Numeric | Hidden by default |
| Toll Estimate | `Dpch_Tol_Estimasi` | Money | Hidden by default |
| Toll Actual | `Dpch_Tol_Realisasi` | Money | Hidden by default |

**Invoices Table (TGU_dispatch_h)**

| Column | Source | Type | Notes |
|--------|--------|------|-------|
| Invoice No | `Dpcth_SO` | String | Link to invoice detail |
| Retailer | `Dpch_retail` | String | Retailer code/name |
| Sales Rep | `Dpch_salesresentatip` | String | Sales code |
| Value | `Dpch_value` | Money IDR | Invoice value |
| POD Time | `pod_drv_time` | Time | Driver POD time |
| Delivery Time | `driver_delivery_time` | Time | Actual delivery |
| Status | `Dpch_status` | Badge | Open/Close |

**Products Table (TGU_dispatch_d)**

| Column | Source | Type | Notes |
|--------|--------|------|-------|
| SKU | `Dpchd_sku` | String | Product SKU |
| Description | `Dpchd_sku_desc` | String | Product name |
| Qty | `Dpchd_qty` | Numeric | Quantity dispatched |
| Unit | `Dpchd_unit` | String | Unit of measure |
| Unit Price | `Dpchd_price` | Money | Price per unit |
| Total | `Dpchd_value` | Money | Line total |

#### D. Key Features

| Feature | Priority | Description |
|---------|----------|-------------|
| Date Range Filter | HIGH | Filter by dispatch date |
| Status Filter | HIGH | Filter by Open/Close/PLANING/Reschedule |
| Vehicle Filter | MEDIUM | Filter by vehicle code |
| Driver Filter | MEDIUM | Filter by driver |
| Search | HIGH | Search dispatch code, invoice no, retailer |
| Group by Status | MEDIUM | Collapsible groups |
| Stats Widgets | HIGH | Total trips, invoices, value, completion rate |
| Export Excel | MEDIUM | Export per trip/date range |
| Print Manifest | LOW | Generate delivery manifest PDF |
| Map View | LOW | Optional map visualization |

#### E. Implementation Phases

**Phase 1: Basic List View** (Week 1)
- [ ] Create DispatchMain, DispatchH, DispatchD models
- [ ] Create DispatchResource with basic table
- [ ] Add date and status filters
- [ ] Add stats widgets (total trips, invoices, value)

**Phase 2: Detail View** (Week 2)
- [ ] Create ViewDispatch page
- [ ] Add InvoicesRelationManager
- [ ] Add nested products view
- [ ] Add trip summary info section

**Phase 3: Advanced Features** (Week 3+)
- [ ] Export to Excel functionality
- [ ] Print delivery manifest
- [ ] Driver/Vehicle performance reports
- [ ] Advanced search capabilities

#### F. Model Relationships

```php
// DispatchMain.php
class DispatchMain extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_dispatch_main';
    protected $primaryKey = 'Dpcth_code_h';
    public $incrementing = false;
    
    public function invoices()
    {
        return $this->hasMany(DispatchH::class, 'Dpcth_code_h', 'Dpcth_code_h');
    }
}

// DispatchH.php
class DispatchH extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_dispatch_h';
    
    public function trip()
    {
        return $this->belongsTo(DispatchMain::class, 'Dpcth_code_h', 'Dpcth_code_h');
    }
    
    public function products()
    {
        return $this->hasMany(DispatchD::class, 'Dpchd_inv_no', 'Dpcth_SO');
    }
}

// DispatchD.php
class DispatchD extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_dispatch_d';
    
    public function invoice()
    {
        return $this->belongsTo(DispatchH::class, 'Dpchd_inv_no', 'Dpcth_SO');
    }
}
```

#### G. Status Color Mapping

| Status | Color | Icon | Description |
|--------|-------|------|-------------|
| Close | 🟢 Success | check-circle | Trip completed |
| Open | 🟡 Warning | clock | Trip in progress |
| PLANING | 🔵 Info | calendar | Trip scheduled |
| Reschedule | 🟠 Orange | arrow-path | Trip rescheduled |

---

## 🚚 SERAH TERIMA DRIVER (POST-DISPATCH FLOW)

**Date Updated:** 2026-02-09

Alur lengkap setelah dispatching sampai serah terima dengan driver per kode dispatching.

### 1. Statistik Tabel

| Tabel | Records | Deskripsi |
|-------|---------|-----------|
| `TGU_dispatch_main` | 66,883 | Trip/Grouping per truck |
| `TGU_dispatch_h` | 575,989 | Invoice per trip |
| `TGU_dispatch_d` | 5,876,094 | Detail product per invoice |
| `TGU_tr_invoice_h_driver` | 104,729 | **Serah Terima Driver Header** |
| `TGU_tr_invoice_d_driver` | 1,057,877 | **Serah Terima Driver Detail** |
| `TGU_dispatch_openingclosing_h` | 2,161 | Opening/Closing per area per hari |
| `TGU_dispatch_openingclosing_d` | 0 | Detail per vehicle (unused) |

### 2. Alur Dispatch → Serah Terima Driver

```
┌─────────────────────────────────────────────────────────────────────────────────┐
│                    ALUR SERAH TERIMA DRIVER                                     │
├─────────────────────────────────────────────────────────────────────────────────┤
│                                                                                  │
│  ┌─────────────────────────────────────────────────────────────────────────────┐│
│  │ STEP 1: DISPATCH MAIN                                                       ││
│  │                                                                              ││
│  │ Tabel: TGU_dispatch_main                                                     ││
│  │ Primary Key: Dpcth_code_h (e.g. DPC-TGU0011-202504-0228)                    ││
│  │                                                                              ││
│  │ Key Columns:                                                                 ││
│  │   • Dpcth_Vhcl_code  - Kendaraan (e.g. B8148FF, MTR-B3028TMY)               ││
│  │   • Dpcth_Drv_code   - Driver (e.g. Abdul Hani, Agus Pamungkas)             ││
│  │   • Dptch_date       - Tanggal dispatch                                     ││
│  │   • Dpch_type        - Tipe (Heinz, Gain Yum, etc)                          ││
│  │   • Dpch_status      - Status (Open, Close, PLANING, Reschedule)            ││
│  │                                                                              ││
│  │ Status Distribution:                                                         ││
│  │   Close: 53,086 | Open: 12,843 | PLANING: 896 | Reschedule: 58              ││
│  └──────────────────────────────────────────────────────────┬──────────────────┘│
│                                                              │                   │
│                            (Link: inv_Dpcthcodeh)            │                   │
│                                                              ▼                   │
│  ┌─────────────────────────────────────────────────────────────────────────────┐│
│  │ STEP 2: SERAH TERIMA HEADER (per Dispatch Code)                             ││
│  │                                                                              ││
│  │ Tabel: TGU_tr_invoice_h_driver                                              ││
│  │                                                                              ││
│  │ Key Columns:                                                                 ││
│  │   • inv_code         - Kode invoice driver (e.g. INV-TGU0008-20250004-00173)││
│  │   • inv_Dpcthcodeh   - **LINK ke dispatch_main** (Dpcth_code_h)             ││
│  │   • inv_statuspay    - Status pembayaran (01, 02, 0)                        ││
│  │   • inv_total        - Total nilai invoice                                  ││
│  │   • inv_totalbayar   - Total yang sudah dibayar                             ││
│  │   • inv_totalsisa    - Sisa yang belum dibayar                              ││
│  │                                                                              ││
│  │ Payment Status Distribution:                                                 ││
│  │   '02': 104,522 | '01': 146 | '0': 61                                       ││
│  └──────────────────────────────────────────────────────────┬──────────────────┘│
│                                                              │                   │
│                              (Link: inv_code)                │                   │
│                                                              ▼                   │
│  ┌─────────────────────────────────────────────────────────────────────────────┐│
│  │ STEP 3: SERAH TERIMA DETAIL (per Invoice)                                   ││
│  │                                                                              ││
│  │ Tabel: TGU_tr_invoice_d_driver (1,057,877 records)                          ││
│  │                                                                              ││
│  │ Key Columns:                                                                 ││
│  │   • inv_code              - Link ke header                                  ││
│  │   • inv_Dpcthcodeh        - Link ke dispatch_main                           ││
│  │   • inv_invoice_number    - Nomor invoice (e.g. IN/CRC/20/098507)           ││
│  │   • inv_retailer_code     - Kode retailer                                   ││
│  │   • inv_type              - Tipe pembayaran (Cash, Credit)                  ││
│  │   • inv_value             - Nilai invoice                                   ││
│  │   • inv_valuepay          - Nilai yang dibayar                              ││
│  │   • inv_status_pengiriman - Status pengiriman                               ││
│  │   • inv_valuegiro         - Nilai giro (jika ada)                           ││
│  │   • inv_checkno           - Nomor cek/giro                                  ││
│  └─────────────────────────────────────────────────────────────────────────────┘│
│                                                                                  │
└─────────────────────────────────────────────────────────────────────────────────┘
```

### 3. Opening/Closing Process

Proses harian per area untuk tracking operasional dispatch.

**Tabel: TGU_dispatch_openingclosing_h**

| Column | Type | Description |
|--------|------|-------------|
| `Dpcth_openingclosing_code_h` | varchar | Kode opening/closing (e.g. CDP-202504-0040) |
| `rec_areacode` | varchar | Area code (e.g. TGU0008, TGU0011) |
| `Dpcth_opening_date` | datetime | Waktu opening (pagi) |
| `Dpcth_closing_date` | datetime | Waktu closing (malam) |
| `Dpcth_opening_vehicle` | int | Jumlah kendaraan |
| `Dpcth_opening_invoice` | int | Jumlah invoice saat opening |
| `Dpcth_closing_realisasi_sys` | int | Invoice berhasil kirim |
| `Dpcth_closing_fail_sys` | int | Invoice gagal kirim |
| `Dpcth_opening_operator` | varchar | Operator opening (e.g. Firmansyah sntr02) |
| `Dpcth_closing_operator` | varchar | Operator closing (e.g. mularis sntr) |
| `Dpcth_closing_payment_trackking` | varchar | Status tracking payment |

**Sample Data:**

| Code | Area | Opening | Closing | Vehicles | Invoices | Realisasi | Fail |
|------|------|---------|---------|----------|----------|-----------|------|
| CDP-202504-0040 | TGU0008 | 2025-04-30 05:42 | 2025-04-30 23:01 | 3 | 128 | 124 | 4 |
| CDP-202504-0039 | TGU0011 | 2025-04-30 05:39 | 2025-04-30 23:00 | 2 | 71 | 66 | 5 |
| CDP-202504-0038 | TGU0008 | 2025-04-29 06:15 | 2025-04-29 21:12 | 6 | 140 | 125 | 13 |

### 4. Relationship Diagram

```
┌────────────────────────┐         ┌────────────────────────┐
│   TGU_dispatch_main    │         │ TGU_dispatch_openingc..│
├────────────────────────┤         ├────────────────────────┤
│ Dpcth_code_h (PK)      │────┐    │ Dpcth_openingclosing..│
│ Dpcth_Vhcl_code        │    │    │ rec_areacode           │
│ Dpcth_Drv_code         │    │    │ Dpcth_opening_date     │
│ Dpch_status            │    │    │ Dpcth_closing_date     │
│ Dpch_type              │    │    │ Dpcth_closing_realis..│
└────────────────────────┘    │    └────────────────────────┘
                              │
          (inv_Dpcthcodeh)    │
                              ▼
┌────────────────────────────────────────────────────────────┐
│              TGU_tr_invoice_h_driver                       │
├────────────────────────────────────────────────────────────┤
│ inv_code (PK)          │ inv_Dpcthcodeh → dispatch_main    │
│ inv_statuspay          │ inv_total                          │
│ inv_totalbayar         │ inv_totalsisa                      │
└───────────────────────────────────┬────────────────────────┘
                                    │
                  (inv_code)        │
                                    ▼
┌────────────────────────────────────────────────────────────┐
│              TGU_tr_invoice_d_driver                       │
├────────────────────────────────────────────────────────────┤
│ inv_code → h_driver    │ inv_Dpcthcodeh                    │
│ inv_invoice_number     │ inv_retailer_code                 │
│ inv_type (Cash/Credit) │ inv_value                         │
│ inv_valuepay           │ inv_status_pengiriman             │
└────────────────────────────────────────────────────────────┘
```

### 5. Payment Status Meaning

| Status | Meaning | Count |
|--------|---------|-------|
| `02` | Selesai/Lunas | 104,522 |
| `01` | Partial/Proses | 146 |
| `0` | Belum bayar | 61 |

### 6. Sample Query: Dispatch → Driver Handover

```sql
-- Get serah terima per dispatch code
SELECT 
    dm.Dpcth_code_h as dispatch_code,
    dm.Dpcth_Vhcl_code as vehicle,
    dm.Dpcth_Drv_code as driver,
    dm.Dpch_status as dispatch_status,
    dm.Dptch_date as dispatch_date,
    h.inv_code as driver_inv_code,
    h.inv_statuspay as payment_status,
    h.inv_total,
    h.inv_totalbayar,
    h.inv_totalsisa
FROM TGU_dispatch_main dm
INNER JOIN TGU_tr_invoice_h_driver h ON h.inv_Dpcthcodeh = dm.Dpcth_code_h
WHERE dm.Dpch_status = 'Close'
ORDER BY dm.rec_datecreated DESC;
```

### 7. Model Relationships (Laravel)

```php
// DispatchMain.php - Add driver handover relationship
class DispatchMain extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_dispatch_main';
    protected $primaryKey = 'Dpcth_code_h';
    public $incrementing = false;
    
    // Existing
    public function invoices()
    {
        return $this->hasMany(DispatchH::class, 'Dpcth_code_h', 'Dpcth_code_h');
    }
    
    // New: Driver handover
    public function driverInvoice()
    {
        return $this->hasOne(InvoiceDriverH::class, 'inv_Dpcthcodeh', 'Dpcth_code_h');
    }
}

// InvoiceDriverH.php
class InvoiceDriverH extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_tr_invoice_h_driver';
    protected $primaryKey = 'inv_code';
    public $incrementing = false;
    
    public function dispatch()
    {
        return $this->belongsTo(DispatchMain::class, 'inv_Dpcthcodeh', 'Dpcth_code_h');
    }
    
    public function details()
    {
        return $this->hasMany(InvoiceDriverD::class, 'inv_code', 'inv_code');
    }
}

// InvoiceDriverD.php
class InvoiceDriverD extends Model
{
    protected $connection = 'sqlsrv_tgu';
    protected $table = 'TGU_tr_invoice_d_driver';
    
    public function header()
    {
        return $this->belongsTo(InvoiceDriverH::class, 'inv_code', 'inv_code');
    }
}
```

---

## 📊 ERD: DISPATCH & DRIVER HANDOVER SYSTEM

**Date Updated:** 2026-02-09

### Entity Relationship Diagram

```
┌─────────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│                                    ERD: DISPATCH & DRIVER HANDOVER SYSTEM                                       │
└─────────────────────────────────────────────────────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────┐                    ┌────────────────────────────────────┐
│       TGU_dispatch_main            │                    │  TGU_dispatch_openingclosing_h     │
│          (66,883 records)          │                    │        (2,161 records)             │
├────────────────────────────────────┤                    ├────────────────────────────────────┤
│ PK  Dpcth_code_h          varchar  │                    │ PK  Dpcth_openingclosing_code_h    │
│     ─────────────────────────────  │                    │     ───────────────────────────    │
│     rec_areacode          varchar  │                    │     rec_areacode          varchar  │
│     Dpcth_Vhcl_code       varchar  │◄── Vehicle        │     Dpcth_opening_date    datetime │
│     Dpcth_Drv_code        varchar  │◄── Driver         │     Dpcth_closing_date    datetime │
│     Dptch_date            date     │                    │     Dpcth_opening_vehicle int      │
│     Dpch_type             varchar  │◄── Business       │     Dpcth_opening_invoice  int     │
│     Dpch_status           varchar  │◄── Open/Close     │     Dpcth_closing_realisasi_sys    │
│     ─────────────────────────────  │                    │     Dpcth_closing_fail_sys   int   │
│ SUMMARY COLUMNS:                   │                    │     Dpcth_opening_operator varchar │
│     Dpch_dispach_inv_total    int  │◄── Total Invoice  │     Dpcth_closing_operator varchar │
│     Dpch_dispach_inv_cash     int  │◄── Lunas Cash     └────────────────────────────────────┘
│     Dpch_dispach_inv_cancel   int  │◄── Cancelled
│     Dpch_dispach_inv_partial  int  │◄── Partial
│     Dpch_dispach_inv_reschedule    │◄── Rescheduled
└──────────────────┬─────────────────┘
                   │
                   │ 1:N (Dpcth_code_h)
                   ▼
┌────────────────────────────────────┐
│         TGU_dispatch_h             │
│        (575,989 records)           │
├────────────────────────────────────┤
│ FK  Dpcth_code_h          varchar  │───► dispatch_main
│ PK  Dpcth_SO              varchar  │◄── Invoice Number
│     ─────────────────────────────  │
│     Dpcth_Vhcl_code       varchar  │
│     Dpcth_Drv_code        varchar  │
│     Dpch_retail           varchar  │◄── Retailer Code
│     Dpch_status           varchar  │◄── Delivery Status
│     Dpch_value            money    │◄── Invoice Value
│     Dpch_Resaon           varchar  │◄── Cancel/Reschedule Reason
│     driver_delivery_time  datetime │◄── Actual Delivery Time
│     pod_drv_time          datetime │◄── POD Time
│     Dptch_Est_Delivery_date date   │◄── Estimated Date
└──────────────────┬─────────────────┘
                   │
                   │ 1:N (Dpcth_SO = Dpchd_inv_no)
                   ▼
┌────────────────────────────────────┐
│         TGU_dispatch_d             │
│       (5,876,094 records)          │
├────────────────────────────────────┤
│ FK  Dpchd_inv_no          varchar  │───► dispatch_h.Dpcth_SO
│     Dpchd_sku_code        varchar  │◄── Product SKU
│     Dpchd_sku_name        varchar  │◄── Product Name
│     Dpchd_qty             decimal  │◄── Quantity
│     Dpchd_price           money    │◄── Price
│     Dpchd_value           money    │◄── Line Total
└────────────────────────────────────┘

                   ┌──────────────────────────────────────┐
                   │                                      │
                   │        DRIVER HANDOVER SYSTEM        │
                   │                                      │
                   └──────────────────────────────────────┘

┌────────────────────────────────────┐
│       TGU_dispatch_main            │
│          (66,883 records)          │
├────────────────────────────────────┤
│ PK  Dpcth_code_h          varchar  │
└──────────────────┬─────────────────┘
                   │
                   │ 1:1 (inv_Dpcthcodeh = Dpcth_code_h)
                   ▼
┌────────────────────────────────────┐
│     TGU_tr_invoice_h_driver        │
│        (104,729 records)           │
├────────────────────────────────────┤
│ PK  inv_code              varchar  │◄── Driver Invoice Code
│ FK  inv_Dpcthcodeh        varchar  │───► dispatch_main
│     ─────────────────────────────  │
│     inv_statuspay         varchar  │◄── 02=Lunas, 01=Partial, 0=Pending
│     inv_total             money    │◄── Total Amount
│     inv_totalbayar        money    │◄── Amount Paid
│     inv_totalsisa         money    │◄── Remaining Amount
└──────────────────┬─────────────────┘
                   │
                   │ 1:N (inv_code)
                   ▼
┌────────────────────────────────────┐
│     TGU_tr_invoice_d_driver        │
│       (1,057,877 records)          │
├────────────────────────────────────┤
│ FK  inv_code              varchar  │───► invoice_h_driver
│ FK  inv_Dpcthcodeh        varchar  │───► dispatch_main
│     inv_invoice_number    varchar  │◄── Original Invoice No
│     inv_retailer_code     varchar  │◄── Retailer
│     inv_type              varchar  │◄── Cash/Credit
│     inv_value             money    │◄── Invoice Value
│     inv_valuepay          money    │◄── Amount Paid
│     inv_status_pengiriman varchar  │◄── Delivered/Cancel/Reschedule
│     inv_valuegiro         money    │◄── Giro Amount
│     inv_checkno           varchar  │◄── Check Number
└────────────────────────────────────┘
```

### Status Values

#### Dispatch Status (dispatch_h.Dpch_status)

| Status | Count | Description |
|--------|-------|-------------|
| `Delivered` | 362,088 | ✅ Berhasil dikirim |
| `open` | 135,123 | 🟡 Dalam proses |
| `Close` | 39,731 | ✅ Selesai (closed trip) |
| `Reschedule` | 15,119 | 🔄 Dijadwalkan ulang |
| `Cancel` | 12,322 | ❌ Dibatalkan |
| `PLANING` | 11,304 | 📅 Masih planning |
| `Visited` | 119 | 👁️ Sudah dikunjungi |

#### Payment Status (invoice_h_driver.inv_statuspay)

| Status | Count | Description |
|--------|-------|-------------|
| `02` | 104,522 | ✅ Lunas |
| `01` | 146 | 🟡 Partial |
| `0` | 61 | ⏳ Belum bayar |

#### Delivery Status (invoice_d_driver.inv_status_pengiriman)

| Status | Count | Description |
|--------|-------|-------------|
| `Delivered` | 288,817 | ✅ Terkirim |
| `Cancel` | 10,283 | ❌ Cancel |
| `Reschedule` | 14 | 🔄 Reschedule |

---

## 📱 DISPATCH DASHBOARD PLANNING

**Date:** 2026-02-09  
**Purpose:** Dashboard untuk monitoring dispatch process dengan tracking invoice per driver

### 1. Dashboard Overview

```
┌─────────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│                                    📊 DISPATCH MONITORING DASHBOARD                                              │
├─────────────────────────────────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                                                  │
│  ┌─────────────────┐  ┌─────────────────┐  ┌─────────────────┐  ┌─────────────────┐  ┌─────────────────┐        │
│  │   🚚 TRIPS      │  │  📄 INVOICES    │  │  ✅ DELIVERED   │  │  ❌ CANCEL      │  │  🔄 RESCHEDULE  │        │
│  │                 │  │                 │  │                 │  │                 │  │                 │        │
│  │    12,843       │  │   135,123       │  │   362,088       │  │   12,322        │  │   15,119        │        │
│  │    Active       │  │    Open         │  │   (63%)         │  │   (2.1%)        │  │   (2.6%)        │        │
│  └─────────────────┘  └─────────────────┘  └─────────────────┘  └─────────────────┘  └─────────────────┘        │
│                                                                                                                  │
│  ┌─────────────────────────────────────────────────────────────────────────────────────────────────────────────┐│
│  │ 🔍 FILTER                                                                                                   ││
│  │ [Date Range: ___________] [Area: All ▼] [Driver: All ▼] [Status: All ▼] [Business: All ▼] [🔎 Search]      ││
│  └─────────────────────────────────────────────────────────────────────────────────────────────────────────────┘│
│                                                                                                                  │
│  ┌─────────────────────────────────────────────────────────────────────────────────────────────────────────────┐│
│  │ 📋 DISPATCH LIST                                                                           [Export Excel]   ││
│  ├──────────────────┬────────────┬─────────────┬──────────┬───────┬───────┬────────┬──────────┬────────────────┤│
│  │ Dispatch Code    │ Date       │ Driver      │ Vehicle  │ Total │ ✅    │ ❌     │ 🔄      │ Status         ││
│  ├──────────────────┼────────────┼─────────────┼──────────┼───────┼───────┼────────┼──────────┼────────────────┤│
│  │ DPC-TGU0008-...  │ 2025-04-30 │ Agus P.     │ B3028TMY │ 25    │ 23    │ 1      │ 1       │ 🟢 Close       ││
│  │ DPC-TGU0011-...  │ 2025-04-30 │ Abdul Hani  │ B8148FF  │ 18    │ 18    │ 0      │ 0       │ 🟢 Close       ││
│  │ DPC-TGU0013-...  │ 2026-01-14 │ Abdul Ropik │ B3736UHY │ 12    │ 0     │ 0      │ 0       │ 🟡 Open        ││
│  └──────────────────┴────────────┴─────────────┴──────────┴───────┴───────┴────────┴──────────┴────────────────┘│
│                                                                                                                  │
└─────────────────────────────────────────────────────────────────────────────────────────────────────────────────┘
```

### 2. Dispatch Detail View (Click on Row)

```
┌─────────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ 📦 DISPATCH DETAIL: DPC-TGU0008-202504-0322                                                      [← Back]       │
├─────────────────────────────────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                                                  │
│  ┌─────────────────────────────────────┐  ┌─────────────────────────────────────────────────────────────────────┐
│  │ 🚚 TRIP INFO                        │  │ 📊 SUMMARY                                                         │
│  │                                     │  │                                                                     │
│  │ Driver  : Agus Pamungkas            │  │  ┌─────────┐ ┌─────────┐ ┌─────────┐ ┌─────────┐ ┌─────────┐       │
│  │ Vehicle : MTR-B3028TMY              │  │  │ Total   │ │ Cash    │ │ Cancel  │ │ Partial │ │ Resched │       │
│  │ Date    : 2025-04-29                │  │  │   25    │ │   20    │ │    2    │ │    1    │ │    2    │       │
│  │ Type    : Heinz                     │  │  └─────────┘ └─────────┘ └─────────┘ └─────────┘ └─────────┘       │
│  │ Status  : 🟢 Close                  │  │                                                                     │
│  │ Area    : TGU0008 (SUNTER)          │  │ Total Value: Rp 125,000,000                                        │
│  └─────────────────────────────────────┘  │ Collected  : Rp 115,500,000                                        │
│                                            │ Remaining  : Rp   9,500,000                                        │
│                                            └─────────────────────────────────────────────────────────────────────┘
│                                                                                                                  │
│  ┌─────────────────────────────────────────────────────────────────────────────────────────────────────────────┐│
│  │ 📄 INVOICE LIST                                                          [Filter: All ▼] [Export Excel]    ││
│  ├─────┬────────────────────┬─────────────────┬───────────────────┬──────────────┬────────────┬────────────────┤│
│  │ No  │ Invoice No         │ Retailer        │ Value             │ Paid         │ Status     │ Reason         ││
│  ├─────┼────────────────────┼─────────────────┼───────────────────┼──────────────┼────────────┼────────────────┤│
│  │ 1   │ IN/STR/20/181917   │ Toko ABC        │ Rp 5,500,000      │ Rp 5,500,000 │ ✅ Deliver │                ││
│  │ 2   │ IN/STR/20/181918   │ Toko XYZ        │ Rp 3,200,000      │ Rp 3,200,000 │ ✅ Deliver │                ││
│  │ 3   │ IN/STR/20/181919   │ Warung Makan    │ Rp 1,800,000      │ Rp 0         │ ❌ Cancel  │ Toko tutup     ││
│  │ 4   │ IN/STR/20/181920   │ RM Padang       │ Rp 4,500,000      │ Rp 2,250,000 │ 🟡 Partial │ Bayar sebagian ││
│  │ 5   │ IN/STR/20/181921   │ Supermarket     │ Rp 8,000,000      │ Rp 0         │ 🔄 Resched │ Customer minta ││
│  └─────┴────────────────────┴─────────────────┴───────────────────┴──────────────┴────────────┴────────────────┘│
│                                                                                                                  │
│  ┌─────────────────────────────────────────────────────────────────────────────────────────────────────────────┐│
│  │ 📦 PRODUCT DETAIL (Click Invoice to Expand)                                                                 ││
│  │                                                                                                              ││
│  │ Invoice: IN/STR/20/181917 - Toko ABC                                                                        ││
│  ├─────┬───────────┬────────────────────────────────┬──────┬──────────────┬──────────────────────────────────┤│
│  │ No  │ SKU       │ Product Name                   │ Qty  │ Price        │ Total                             ││
│  ├─────┼───────────┼────────────────────────────────┼──────┼──────────────┼──────────────────────────────────┤│
│  │ 1   │ 150374    │ Heinz Tomato Ketchup 1kg       │ 24   │ Rp 125,000   │ Rp 3,000,000                     ││
│  │ 2   │ 150375    │ Heinz Chili Sauce 500ml        │ 36   │ Rp 45,000    │ Rp 1,620,000                     ││
│  │ 3   │ 150376    │ Heinz Mayo 250ml               │ 12   │ Rp 73,333    │ Rp 880,000                       ││
│  └─────┴───────────┴────────────────────────────────┴──────┴──────────────┴──────────────────────────────────┘│
│                                                                                                                  │
└─────────────────────────────────────────────────────────────────────────────────────────────────────────────────┘
```

### 3. File Structure

```
app/
├── Filament/
│   └── Resources/
│       └── DispatchMonitoring/
│           ├── DispatchMonitoringResource.php      # Main resource
│           ├── Pages/
│           │   ├── ListDispatch.php                # List with stats
│           │   └── ViewDispatch.php                # Detail view
│           └── RelationManagers/
│               ├── InvoicesRelationManager.php     # Invoice list
│               └── ProductsRelationManager.php     # Product detail
│
├── Models/
│   ├── RCM/
│   │   ├── DispatchMain.php                        # dispatch_main model
│   │   ├── DispatchH.php                           # dispatch_h model
│   │   ├── DispatchD.php                           # dispatch_d model
│   │   ├── InvoiceDriverH.php                      # invoice_h_driver model
│   │   └── InvoiceDriverD.php                      # invoice_d_driver model
```

### 4. Key Features

| Feature | Description | Priority |
|---------|-------------|----------|
| **Stats Widgets** | Total trips, invoices, delivered, cancel, reschedule | High |
| **Filter by Date** | Date range picker | High |
| **Filter by Area** | Dropdown area (TGU0008, TGU0011, etc) | High |
| **Filter by Driver** | Search/select driver | Medium |
| **Filter by Status** | Open, Close, Delivered, Cancel, Reschedule | High |
| **Filter by Business** | Heinz, Gain Yum, etc | Medium |
| **Invoice List** | Per dispatch with status color | High |
| **Product Detail** | Expandable per invoice | Medium |
| **Export Excel** | Download list & detail | Medium |
| **Print Manifest** | Print delivery manifest | Low |

### 5. Data Queries

#### Main List Query
```sql
SELECT 
    dm.Dpcth_code_h,
    dm.Dptch_date,
    dm.Dpcth_Drv_code as driver,
    dm.Dpcth_Vhcl_code as vehicle,
    dm.Dpch_type as business,
    dm.Dpch_status as status,
    dm.rec_areacode as area,
    dm.Dpch_dispach_inv_total as total_inv,
    dm.Dpch_dispach_inv_cash as delivered,
    dm.Dpch_dispach_inv_cancel as cancelled,
    dm.Dpch_dispach_inv_partial as partial,
    dm.Dpch_dispach_inv_reschedule as rescheduled,
    SUM(dh.Dpch_value) as total_value
FROM TGU_dispatch_main dm
LEFT JOIN TGU_dispatch_h dh ON dh.Dpcth_code_h = dm.Dpcth_code_h
WHERE dm.Dptch_date BETWEEN :start_date AND :end_date
GROUP BY dm.Dpcth_code_h, dm.Dptch_date, dm.Dpcth_Drv_code, ...
ORDER BY dm.rec_datecreated DESC;
```

#### Invoice List per Dispatch
```sql
SELECT 
    dh.Dpcth_SO as invoice_no,
    dh.Dpch_retail as retailer,
    dh.Dpch_value as value,
    dh.Dpch_status as status,
    dh.Dpch_Resaon as reason,
    dh.driver_delivery_time
FROM TGU_dispatch_h dh
WHERE dh.Dpcth_code_h = :dispatch_code
ORDER BY dh.Dpcth_SO;
```

#### Product Detail per Invoice
```sql
SELECT 
    dd.Dpchd_sku_code as sku,
    dd.Dpchd_sku_name as product_name,
    dd.Dpchd_qty as qty,
    dd.Dpchd_price as price,
    dd.Dpchd_value as total
FROM TGU_dispatch_d dd
WHERE dd.Dpchd_inv_no = :invoice_no
ORDER BY dd.Dpchd_sku_code;
```

### 6. Implementation Phases

#### Phase 1: Basic List (Week 1) ✅ Priority
- [ ] Create DispatchMain, DispatchH, DispatchD models
- [ ] Create DispatchMonitoringResource
- [ ] Basic table with columns: code, date, driver, vehicle, status
- [ ] Stats widgets: total trips, delivered, cancel, reschedule
- [ ] Date filter

#### Phase 2: Detail View (Week 2)
- [ ] ViewDispatch page
- [ ] Invoice list per dispatch
- [ ] Status badges with colors
- [ ] Summary section

#### Phase 3: Product & Export (Week 3)
- [ ] Product detail nested table
- [ ] Export to Excel
- [ ] Additional filters (area, driver, business)

#### Phase 4: Advanced (Week 4+)
- [ ] Driver performance report
- [ ] Area performance comparison
- [ ] Print manifest
- [ ] Charts/graphs

### 7. Status Color Mapping

| Status | Color | Icon | Badge |
|--------|-------|------|-------|
| Delivered | 🟢 Success | `check-circle` | Green |
| Close | 🟢 Success | `check-circle` | Green |
| Open | 🟡 Warning | `clock` | Yellow |
| PLANING | 🔵 Info | `calendar` | Blue |
| Cancel | 🔴 Danger | `x-circle` | Red |
| Reschedule | 🟠 Orange | `arrow-path` | Orange |
| Partial | 🟣 Purple | `minus-circle` | Purple |

---

*Report generated by analyze_warehouse_workflow.php*  
*Last updated: 2026-02-09*
