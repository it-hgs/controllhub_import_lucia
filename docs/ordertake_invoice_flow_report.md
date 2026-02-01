# Ordertake to Invoice Data Flow Research Report

**Date:** January 22, 2026  
**Database:** RCM_DUMMT_TGU_2505 (SQL Server)

---

## 1. COMPLETE INVOICE TABLE INVENTORY

### Invoice-Related Tables (74 tables)

| Category | Table Name | Records | Description |
|----------|------------|---------|-------------|
| **Main Invoice** | `tgu_tr_invoice_d` | 347,142 | Invoice master (Outstanding source) |
| **Main Invoice** | `Tr_Invoice_Main` | 409,389 | Final invoice |
| **Main Invoice** | `Tr_Invoice_main_product` | 3,293,322 | Invoice product details |
| **Draft** | `tr_inv_draft_main` | 414,404 | Draft invoice (pre-approval) |
| **Draft** | `tr_inv_draft_main_product` | - | Draft product details |
| **Import** | `tgu_tr_invoice_h_import` | 1,066,675 | Invoice import header (Lucia) |
| **Import** | `tgu_tr_invoice_d_import` | 8,342,469 | Invoice import detail |
| **Invoice Out** | `TGU_tr_invoice_out_h` | 11,977 | Invoice out header (Driver/Sales) |
| **Invoice Out** | `TGU_tr_invoice_out_d` | 18,681 | Invoice out detail (SKU) |
| **Invoice Out** | `TGU_tr_invoice_out_d_invoice` | 11,803 | Invoice out link |
| **Kasir** | `tr_acc_transaksi_kasir_branch_closing_d_invoice_*` | Various | Payment via Kasir (40+ tables) |

### Other 'inv' Tables (112 tables)
- Inventory management tables (`TGU_tr_inv_main_mutasi_rack`, etc.)
- Payment tables (`tgu_tr_invsales_pay_h/d`)
- Operational tables (picking, packing, etc.)

---

## 2. KEY TABLE STRUCTURES

### tr_inv_draft_main (Draft Invoice - 414,404 records)
**Purpose:** Pre-approval stage before final invoice generation

| Column | Type | Link Description |
|--------|------|------------------|
| `Tr_Inv_draft_main_Code` | varchar(50) | Primary Key (Format: `DPC-TGU00XX-YYYYMM-XXXX`) |
| `Tr_SO_main_Code` | varchar(50) | **→ Links to SO** (Format varies) |
| `Retailer_Code` | varchar(50) | → Links to tgu_ms_retailer |
| `invoice_number` | varchar(50) | Invoice number reference |
| `Value_Inv_Draft` | money | Draft value |
| `Date_Inv_Draft` | datetime | Draft date |
| `inv_status_pod` | varchar(50) | POD status |

### Tr_Invoice_Main (Final Invoice - 409,389 records)
**Purpose:** Final approved invoices

| Column | Type | Link Description |
|--------|------|------------------|
| `Tr_Inv_Main_Code` | varchar(50) | Primary Key (Format: `GRC-TGU00XX-YYYYMMDD-XXXXX`) |
| `Tr_Inv_draft_Code` | varchar(50) | **→ Links to Draft** |
| `Tr_SO_Main_Code` | varchar(50) | **→ Links to SO** |
| `Ms_Costumer` | varchar(50) | → Links to retailer |
| `Value_Inv_Main` | money | Invoice value |
| `Date_Inv_Main` | date | Invoice date |
| `Ms_Inv_Status` | varchar(50) | Invoice status |
| `Value_paid` | money | Paid amount |

### tgu_tr_invoice_d (Outstanding Source - 347,142 records)
**Purpose:** Active invoices for AR tracking

| Column | Type | Link Description |
|--------|------|------------------|
| `inv_code` | varchar(50) | Primary Key (Format: `INV-YYYYMM-XXXX`) |
| `inv_invoice_number` | varchar(50) | Invoice number (Format: `IN/XXX/20/XXXXXX`) |
| `inv_sales_order_number` | varchar(50) | **→ Links to SO** (Format: `SO/XXX/20/XXXXXX-HH`) |
| `inv_retailer_code` | varchar(50) | → Links to retailer |
| `inv_value` | money | Invoice value |
| `inv_valuepay` | money | Paid amount |
| `inv_statuspay` | varchar(50) | `01` = Unpaid, `02` = Paid |

---

## 3. ORDERTAKE TO INVOICE RELATIONSHIPS

### The Two Data Flows

#### Flow A: DOME Import (Taking Order)
```
DOME CSV Upload
    ↓
TGU_tr_ordertake_sales_h_import_lucia (order_code_h: TGU00XX-TOr-YYYYMM-XXXX)
    ↓
TGU_tr_ordertake_sales_d_import_lucia (order_code_d)
    ↓
TGU_tr_ordertake_prod_d_import_lucia (product details)
    ↓
RCM Approval Process (MANUAL)
    ↓
tr_inv_draft_main (?)
    ↓
Tr_Invoice_Main
```

**⚠️ FINDING:** No direct link found between `order_code_h` (ordertake) and `Tr_SO_main_Code` (draft).
The formats are different:
- Ordertake: `TGU0011-TOr-202512-0062`
- Draft SO: `SO/CRC/20/113606-HH` or `IN-202601-0003`

#### Flow B: Lucia Invoice Import (Legacy)
```
Lucia System Export
    ↓
tgu_tr_invoice_h_import (1M+ records)
    ↓
tgu_tr_invoice_d_import (8M+ records)
    ↓
Processing
    ↓
tgu_tr_invoice_d (Outstanding)
```

### Key Link Columns

| From Table | Column | To Table | Column | Match Rate |
|------------|--------|----------|--------|------------|
| `tr_inv_draft_main` | `Tr_SO_main_Code` | External SO | - | 100% (414K/414K) |
| `Tr_Invoice_Main` | `Tr_Inv_draft_Code` | `tr_inv_draft_main` | `Tr_Inv_draft_main_Code` | Direct link |
| `Tr_Invoice_Main` | `Tr_SO_Main_Code` | External SO | - | 100% (409K/409K) |
| `tgu_tr_invoice_d` | `inv_sales_order_number` | External SO | - | 99.99% (347K/347K) |
| `TGU_tr_invoice_out_h` | `invoice_number` | `tgu_tr_invoice_d` | `inv_invoice_number` | Partial |

### SO Code Format Patterns

| Source | Format Example | Description |
|--------|----------------|-------------|
| Ordertake DOME | `TGU0011-TOr-202512-0062` | DOME generated |
| Draft (Heinz) | `SO/CRC/20/113606-HH`, `SO/STR/20/239630-HH` | Lucia SO format |
| Draft (Internal) | `IN-202601-0003` | Internal generated |
| Invoice Main | `PL1-411755` | Pricelist format |
| Invoice D | `SO/CRC/20/098946-HH` | Lucia SO format |

---

## 4. CURRENT SYNC/IMPORT PROCESS UNDERSTANDING

### DOME → RCM Flow (from documentation)

```
┌─────────────────────────────────────────────────────────────────────────┐
│                           DOME IMPORT FLOW                               │
├─────────────────────────────────────────────────────────────────────────┤
│  1. CSV Upload → DOME Local (so_heads table)                            │
│  2. Validation (SKU, Stock, Credit Limit)                               │
│  3. User selects Area + Business Unit                                   │
│  4. "Kirim ke RCM" Button                                               │
│         ↓                                                                │
│  5. Creates 3 tables in RCM:                                            │
│     - TGU_tr_ordertake_sales_h_import_lucia (HEAD)                     │
│     - TGU_tr_ordertake_sales_d_import_lucia (DETAIL per retailer)      │
│     - TGU_tr_ordertake_prod_d_import_lucia (PRODUCT per SKU)           │
│         ↓                                                                │
│  6. RCM Internal Process (NOT IN DOME):                                 │
│     - Taking Order → Approval → Create Invoice                          │
│                                                                          │
└─────────────────────────────────────────────────────────────────────────┘
```

### Invoice Generation Process (in RCM)

```
┌─────────────────────────────────────────────────────────────────────────┐
│                      INVOICE FLOW IN RCM                                 │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                          │
│  SO Source (Multiple):                                                   │
│  ├── DOME ordertake (TGU_tr_ordertake_sales_h_import_lucia)            │
│  ├── Lucia SO (SO/XXX/20/XXXXXX-HH format)                              │
│  └── Internal PL (PL1-XXXXXX format)                                    │
│         ↓                                                                │
│  tr_inv_draft_main (Draft Invoice)                                      │
│  - Tr_SO_main_Code links to SO source                                   │
│  - Awaits approval/validation                                            │
│         ↓                                                                │
│  Tr_Invoice_Main (Final Invoice)                                        │
│  - Tr_Inv_draft_Code links to draft                                     │
│  - Tr_SO_Main_Code preserves SO reference                               │
│         ↓                                                                │
│  ┌─────────────────┐      ┌─────────────────────────┐                   │
│  │ tgu_tr_invoice_d │      │ TGU_tr_invoice_out_h    │                   │
│  │ (Outstanding)    │      │ (Driver/Sales delivery) │                   │
│  │ 347K records     │      │ 12K records             │                   │
│  └─────────────────┘      └─────────────────────────┘                   │
│                                                                          │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## 5. KEY FINDINGS

### ⚠️ Gap: DOME Ordertake → Invoice Link

**Finding:** The ordertake tables from DOME (`TGU_tr_ordertake_*_import_lucia`) do NOT directly link to invoice tables.

**Evidence:**
- Ordertake tables are currently EMPTY (no records returned in queries)
- The `order_code_h` format (`TGU00XX-TOr-YYYYMM-XXXX`) doesn't match `Tr_SO_main_Code` format

**Implication:** 
1. Either ordertake → invoice is a MANUAL RCM process
2. Or there's an intermediate step not visible in the database

### ✅ Working Flow: Lucia → Invoice

**Finding:** Lucia SO → Draft → Invoice flow is working with full data.

**Evidence:**
- 414K drafts all have SO links
- 409K invoices all have draft/SO links  
- 347K invoice_d records have SO numbers

### Invoice Table Hierarchy

```
                           ┌──────────────────────────┐
                           │  tr_inv_draft_main       │
                           │  (Pre-approval Draft)    │
                           │  414,404 records         │
                           └───────────┬──────────────┘
                                       │
                                       ▼
                           ┌──────────────────────────┐
                           │  Tr_Invoice_Main         │
                           │  (Final Invoice)         │
                           │  409,389 records         │
                           └───────────┬──────────────┘
                                       │
                ┌──────────────────────┼──────────────────────┐
                │                      │                      │
                ▼                      ▼                      ▼
    ┌───────────────────┐  ┌───────────────────┐  ┌───────────────────┐
    │ tgu_tr_invoice_d  │  │ TGU_tr_invoice_   │  │ Tr_Invoice_main_  │
    │ (AR Outstanding)  │  │ out_h (Delivery)  │  │ product (Details) │
    │ 347K records      │  │ 12K records       │  │ 3.3M records      │
    └───────────────────┘  └───────────────────┘  └───────────────────┘
```

---

## 6. RECOMMENDATIONS

### For DOME Development:

1. **Trace Actual Flow:** Need to verify with RCM team how ordertake data becomes invoice
2. **Add Tracking:** Consider adding `dome_order_code_h` column to `tr_inv_draft_main` for traceability
3. **Monitor Empty Tables:** `TGU_tr_ordertake_*_import_lucia` tables are empty - verify if sync is working

### For Invoice Module:

1. **Primary Outstanding Source:** Use `tgu_tr_invoice_d` with `inv_statuspay = '01'`
2. **SO Tracing:** Use `inv_sales_order_number` to trace back to original SO
3. **Customer Link:** Use `inv_retailer_code` → `tgu_ms_retailer.code`

---

## 7. SQL QUERIES FOR FUTURE REFERENCE

### Get Outstanding per Customer
```sql
SELECT 
    inv_retailer_code,
    COUNT(*) as invoice_count,
    SUM(ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0)) as outstanding
FROM tgu_tr_invoice_d
WHERE inv_statuspay = '01'
GROUP BY inv_retailer_code
ORDER BY outstanding DESC
```

### Trace Invoice to SO
```sql
SELECT 
    d.inv_code,
    d.inv_invoice_number,
    d.inv_sales_order_number,
    d.inv_retailer_code,
    d.inv_value
FROM tgu_tr_invoice_d d
WHERE d.inv_sales_order_number IS NOT NULL
```

### Full Flow: Draft → Invoice
```sql
SELECT 
    dr.Tr_Inv_draft_main_Code as draft_code,
    dr.Tr_SO_main_Code as so_code,
    dr.Retailer_Code,
    inv.Tr_Inv_Main_Code as invoice_code,
    inv.Value_Inv_Main,
    inv.Ms_Inv_Status
FROM tr_inv_draft_main dr
INNER JOIN Tr_Invoice_Main inv 
    ON dr.Tr_Inv_draft_main_Code = inv.Tr_Inv_draft_Code
WHERE dr.Tr_SO_main_Code IS NOT NULL
ORDER BY dr.Date_Inv_Draft DESC
```
