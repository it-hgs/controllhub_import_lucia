# Sales Order Approval Workflow - Documentation & Planning

**Created:** 2026-01-22  
**Updated:** 2026-01-22  
**Status:** PLANNING (No database changes yet)  
**Author:** AI Assistant

---

## Changelog

| Date | Update |
|------|--------|
| 2026-01-22 | Initial documentation created |
| 2026-01-22 | Added Stock Calculation verification (Section 3.3) |
| 2026-01-22 | Created Documentation Viewer UI (`/admin/documentation`) |
| 2026-01-22 | Added SO Channels documentation (Section 1.1) |
| 2026-01-23 | **Credit Limit Validation implemented** - validasi sebelum kirim SO ke RCM |
| 2026-01-23 | Added N+1 Query optimization dengan batch loading |
| 2026-01-23 | Added new columns: `credit_limit`, `sisa_limit` di SO table |

---

## 1. Executive Summary

### 1.1 Sales Order Channels

Ada **2 channel** untuk Sales Order masuk ke sistem:

```
┌────────────────────────────────────────────────────────────────────────────────┐
│                         SALES ORDER CHANNELS                                    │
├────────────────────────────────────────────────────────────────────────────────┤
│                                                                                 │
│  CHANNEL 1: HANDHELD APP (Salesman di Lapangan)                               │
│  ───────────────────────────────────────────────                               │
│  ┌─────────────┐    ┌─────────────┐    ┌─────────────────────────────────────┐│
│  │  Salesman   │    │  Handheld   │    │  TGU_tr_ordertake_sales_h           ││
│  │  (di toko)  │───▶│    App      │───▶│  (LANGSUNG ke Final Table)          ││
│  └─────────────┘    └─────────────┘    └─────────────────────────────────────┘│
│                                                                                 │
│  CHANNEL 2: HEINZ CSV IMPORT (dari Principal)                                  │
│  ───────────────────────────────────────────────                               │
│  ┌─────────────┐    ┌─────────────┐    ┌─────────────────────────────────────┐│
│  │   HEINZ     │    │  CSV File   │    │  TGU_tr_ordertake_sales_h_import    ││
│  │  (Principal)│───▶│   Upload    │───▶│  _lucia (STAGING - perlu approval) ││
│  └─────────────┘    └─────────────┘    └─────────────────────────────────────┘│
│                                                    │                           │
│                                                    ▼                           │
│                                         ┌─────────────────────┐               │
│                                         │   DOME APPROVAL     │               │
│                                         │   - Stock Check ◄───┼── ACUAN STOCK │
│                                         │   - Credit Check    │               │
│                                         │   - Blacklist Check │               │
│                                         └─────────┬───────────┘               │
│                                                   │                           │
│                                                   ▼                           │
│                                         ┌─────────────────────────────────────┐│
│                                         │  TGU_tr_ordertake_sales_h (FINAL)  ││
│                                         └─────────────────────────────────────┘│
│                                                                                 │
└────────────────────────────────────────────────────────────────────────────────┘
```

#### Channel Comparison

| Aspect | Handheld App | Heinz CSV Import |
|--------|--------------|------------------|
| **Source** | Salesman di lapangan | Principal Heinz |
| **Input** | Mobile app | CSV file upload via DOME |
| **Staging Table** | - (langsung final) | `TGU_tr_ordertake_sales_h_import_lucia` |
| **Final Table** | `TGU_tr_ordertake_sales_h` | `TGU_tr_ordertake_sales_h` |
| **Needs Approval** | ❓ TBD | ✅ Yes |
| **Stock Check** | ❓ TBD | ✅ Required |
| **Current Records** | 480 | 0 (staging kosong) |

#### User Distribution (Handheld)

Top users yang input SO via Handheld:
| User | Records | Warehouse |
|------|---------|-----------|
| dedi jgl | 96 | TGU JONGGOL |
| Rici Casidi | 55 | - |
| Yulianti | 39 | - |
| Ichwan | 35 | TGU SUNTER 008 |
| Fajar | 25 | - |
| Rindi Antika | 24 | - |

#### Tables Structure

| Table | Description | Records |
|-------|-------------|---------|
| `TGU_tr_ordertake_sales_h` | Final SO Header | 480 |
| `TGU_tr_ordertake_sales_h_import_lucia` | Staging (Heinz CSV) | 0 |
| `TGU_tr_ordertake_sales_d_*` | SO Detail (per retailer) | - |
| `TGU_tr_ordertake_prod_d_*` | SO Product (per SKU) | - |

### 1.2 Tujuan
Membuat sistem **Approval Workflow** untuk Sales Order sebelum diproses menjadi Invoice. Data berasal dari tabel import (`_import_lucia`) dan akan divalidasi sebelum dipindahkan ke tabel final ordertake, kemudian diproses menjadi Invoice.

### 1.3 Current Flow (AS-IS)
```
CSV Upload → DOME (so_heads) → Sync ke RCM → ordertake_import_lucia → [LANGSUNG] → ordertake_final → Invoice
```

### Proposed Flow (TO-BE)
```
CSV Upload → DOME (so_heads) → Sync ke RCM → ordertake_import_lucia 
                                                      ↓
                                              [APPROVAL WORKFLOW]
                                              ├── Validation Engine
                                              ├── Credit Limit Check ✅ IMPLEMENTED
                                              ├── Blacklist Check
                                              ├── Stock Check
                                              └── Price Check
                                                      ↓
                                              [APPROVE/REJECT]
                                                      ↓
                                              ordertake_final → Invoice
```

### 1.4 Implemented Validations

#### ✅ Credit Limit Validation (Implemented: 23 Jan 2026)
- **Lokasi**: `app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php`
- **Tabel Sumber**: `retailer_company_principal`, `tgu_ms_retailer`, `tgu_tr_invoice_d`
- **Formula**: `Sisa Limit = Credit Limit - Outstanding - Nilai Order Baru`
- **Behavior**:
  - Toko CASH: Skip validasi
  - Toko CREDIT: Wajib cek limit
  - Jika sisa < 0: Tolak dengan detail breakdown
- **Dokumentasi**: [ar-gantungan-feature.md](ar-gantungan-feature.md#credit-limit-validation)

#### ⏳ Stock Check (Planned)
- Cek ketersediaan stock di warehouse sebelum approve

#### ⏳ Blacklist Check (Planned)  
- Cek status retailer (Active/Bad Debtor/Deactivated)

#### ⏳ Price Check (Planned)
- Validasi harga dengan master price

---

## 2. Table Analysis

### 2.1 Import Tables (Staging - Source Data)

#### TGU_tr_ordertake_sales_h_import_lucia (Header)
| Column | Type | Description |
|--------|------|-------------|
| `order_code_h` | varchar(50) | **PK** - SO Header Code |
| `rec_status` | char(1) | Record status ('1' = active) |
| `rec_comcode` | varchar(25) | Company code |
| `rec_areacode` | varchar(25) | Area code |
| `order_total_call` | money | Total order value |
| `order_time_open` | datetime | Order creation time |
| `order_time_close` | datetime | Order completion time |
| `so_date` | datetime | **IMPORT ONLY** - SO Date |
| `so_number` | nvarchar(255) | **IMPORT ONLY** - SO Number |
| `import_batch` | varchar(255) | **IMPORT ONLY** - Batch ID |

#### TGU_tr_ordertake_sales_d_import_lucia (Detail - Per Retailer)
| Column | Type | Description |
|--------|------|-------------|
| `order_code_h` | varchar(50) | **FK** to Header |
| `order_code_d` | varchar(50) | **PK** - Detail Code |
| `order_outlet_code` | varchar(50) | Retailer Code |
| `order_sales_code` | varchar(30) | Salesman Code |
| `order_sales_name` | varchar(150) | Salesman Name |
| `order_latitude` | varchar(50) | GPS Latitude |
| `order_longtitude` | varchar(50) | GPS Longitude |
| `order_payment_method` | char(1) | Payment Method |
| `order_business_unit` | varchar(50) | Business Unit |
| `import_batch` | varchar(255) | **IMPORT ONLY** |

#### TGU_tr_ordertake_prod_d_import_lucia (Product - Per SKU)
| Column | Type | Description |
|--------|------|-------------|
| `order_code_h` | varchar(50) | **FK** to Header |
| `order_code_d` | varchar(50) | **FK** to Detail |
| `order_prod_code` | varchar(50) | **PK** - SKU Code |
| `order_qty_pcs` | int | Quantity in pieces |
| `order_qty_crd` | int | Quantity in cartons |
| `order_price` | money | Price per piece |
| `order_price_crd` | money | Price per carton |
| `order_ms_status_order` | varchar(50) | Order status |
| `order_total_value_after_disc_ppn` | money | Total after disc+tax |
| `discount_percent` | decimal(18,2) | Discount % |
| `ppn_value` | decimal(18,2) | Tax value |
| `import_batch` | varchar(255) | **IMPORT ONLY** |

### 2.2 Final Tables (Destination)

Struktur sama dengan import tables, **minus** kolom `_import_only`:
- `TGU_tr_ordertake_sales_h`
- `TGU_tr_ordertake_sales_d`
- `TGU_tr_ordertake_prod_d`

### 2.3 Data Flow Relationship

```
┌────────────────────────────────────────────────────────────────────────┐
│                    IMPORT TABLES (Staging)                              │
├────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  sales_h_import_lucia (1 per SO)                                        │
│  └── order_code_h: TGU0011-TOr-202512-0062                             │
│          │                                                              │
│          ├── sales_d_import_lucia (1 per retailer)                     │
│          │   └── order_code_d: TransOrder-TGU0011-251215-0062-0000     │
│          │       └── outlet_code: DAI-13780-7420                       │
│          │                │                                             │
│          │                ├── prod_d_import_lucia (N per SKU)          │
│          │                │   └── SKU: 1107481, 1107480, 1101312...    │
│          │                │                                             │
│          ├── sales_d_import_lucia                                       │
│          │   └── order_code_d: TransOrder-TGU0011-251215-0062-0001     │
│          │       └── outlet_code: DAI-13780-8683                       │
│          │                │                                             │
│          │                ├── prod_d_import_lucia                       │
│          │                │   └── SKU: 1018357                          │
│                                                                         │
└────────────────────────────────────────────────────────────────────────┘
                              │
                              ▼ APPROVAL WORKFLOW
                              │
┌────────────────────────────────────────────────────────────────────────┐
│                     FINAL TABLES (Production)                           │
├────────────────────────────────────────────────────────────────────────┤
│  sales_h ─── sales_d ─── prod_d                                         │
└────────────────────────────────────────────────────────────────────────┘
                              │
                              ▼ RCM Internal Process
                              │
┌────────────────────────────────────────────────────────────────────────┐
│                     INVOICE TABLES                                      │
├────────────────────────────────────────────────────────────────────────┤
│  tr_inv_draft_main → Tr_Invoice_Main → tgu_tr_invoice_d                │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 3. Validation Parameters

### 3.1 Credit Limit Validation

**Source Table:** `retailer_company_principal`

| Column | Type | Description |
|--------|------|-------------|
| `retailer_code_com` | varchar(50) | Retailer code |
| `company_code` | varchar(50) | Company/Principal code |
| `credit_limit` | varchar(255) | Credit limit (needs CAST to money) |
| `credit_terms` | varchar(255) | Payment terms in days |
| `maximum_outstanding_invoice` | varchar | Max unpaid invoices |
| `to_be_credit_checked` | varchar | "TRUE"/"FALSE" |

**Statistics:**
- 2,627 of 2,672 retailers (98.3%) have credit limits
- Mostly for Heinz principal

**Validation Logic:**
```sql
-- 1. Get retailer credit limit
SELECT 
    retailer_code_com,
    CAST(credit_limit AS money) as credit_limit,
    to_be_credit_checked
FROM retailer_company_principal
WHERE retailer_code_com = @retailer_code

-- 2. Get current outstanding
SELECT 
    inv_retailer_code,
    SUM(ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0)) as outstanding
FROM tgu_tr_invoice_d
WHERE inv_retailer_code = @retailer_code
  AND inv_statuspay = '01'
GROUP BY inv_retailer_code

-- 3. Credit Check Formula
IF to_be_credit_checked = 'TRUE' THEN
    remaining = credit_limit - outstanding - new_order_value
    IF remaining >= 0 THEN PASS ELSE FAIL
END
```

### 3.2 Retailer Status / Blacklist Validation

**Source Table:** `tgu_ms_retailer`

| Column | Sample Values | Action |
|--------|---------------|--------|
| `customer_status` | | |
| - `Active` | 11,018 | ✅ Allow |
| - `Deactivated` | 1,670 | ❌ Reject |
| - `Bad Debtor` | 44 | 🚨 **BLACKLIST** |
| - `Pending` | 22 | ⏳ Hold |
| `rec_status` | '1' = active | Must be '1' |
| `sales_attribute` | | |
| - `Credit` | 5,056 | Requires credit check |
| - `Cash` | 7,627 | No credit check |

**Validation Logic:**
```sql
SELECT 
    customer_code,
    customer_name,
    customer_status,
    sales_attribute,
    rec_status
FROM tgu_ms_retailer
WHERE customer_code = @retailer_code

-- Rules:
-- 1. customer_status = 'Bad Debtor' → REJECT (Blacklisted)
-- 2. customer_status = 'Deactivated' → REJECT
-- 3. customer_status = 'Pending' → HOLD for approval
-- 4. rec_status != '1' → REJECT (Inactive record)
-- 5. sales_attribute = 'Credit' → Requires credit limit check
```

### 3.3 Stock Availability Validation

> ✅ **VERIFIED:** Stock calculation tested and working on 2026-01-22

**Source Table:** `TGU_tr_inv_main_mutasi_rack`

#### Table Structure (30 columns)
| Column | Type | Description |
|--------|------|-------------|
| `rec_status` | char | Record status ('1' = active) |
| `rec_comcode` | varchar | Warehouse name (e.g., "TGU CIRACAS") |
| `ms_product_code` | varchar | SKU code |
| `Qty_in` | int | Quantity received |
| `Qty_out` | int | Quantity shipped |
| `Stock_akhir` | int | Closing stock (computed) |
| `Stock_awal` | int | Opening stock |
| `unit_bisnis` | varchar | Business unit |
| `exp_date_in` | date | Expiry date |
| `ms_rack_code` | varchar | Rack location |

#### Data Statistics (Verified 2026-01-22)
| Metric | Value |
|--------|-------|
| **Total Records** | 5,761,351 |
| **Active Warehouses** | 22 |
| **Distinct SKUs** | ~9,000+ |

#### Stock per Warehouse Summary
| Warehouse | SKU Count | Total Stock |
|-----------|-----------|-------------|
| TGU CIRACAS | 4,051 | 7,628,108 |
| TGU SUNTER | 287 | 5,734,248 |
| TGU BANDUNG007-BUKALAPAK | 1,397 | 2,314,555 |
| TGU JONGGOL | 132 | 1,483,947 |
| TGU SUNTER 008 | 173 | 835,275 |
| TGU BANDUNG-BUKALAPAK | 2,381 | 523,386 |
| TGU BANDUNG AGRIAKU | 762 | 269,411 |

#### Sample Stock Calculation (Top SKUs)
| SKU | Warehouse | Qty In | Qty Out | Available |
|-----|-----------|--------|---------|-----------|
| 150132 | TGU SUNTER | 1,869,240 | 962,031 | 907,209 |
| 612094 | TGU SUNTER | 770,046 | 109,412 | 660,634 |
| 150129 | TGU CIRACAS | 1,344,826 | 752,536 | 592,290 |
| 150132 | TGU CIRACAS | 791,075 | 346,086 | 444,989 |
| 150129 | TGU SUNTER | 737,232 | 316,619 | 420,613 |

#### Validation Formula
```sql
-- Stock Calculation Query (VERIFIED WORKING)
SELECT 
    ms_product_code as sku,
    rec_comcode as warehouse,
    SUM(ISNULL(Qty_in, 0)) as total_in,
    SUM(ISNULL(Qty_out, 0)) as total_out,
    SUM(ISNULL(Qty_in, 0) - ISNULL(Qty_out, 0)) as available_stock
FROM TGU_tr_inv_main_mutasi_rack
WHERE ms_product_code = @sku
  AND rec_comcode = @warehouse_code
  AND rec_status = '1'
GROUP BY ms_product_code, rec_comcode;

-- Validation Rule: available_stock >= order_qty_pcs
```

#### PHP Implementation Example
```php
// Stock Validation Query
$stock = DB::connection('sqlsrv_tgu')
    ->selectOne("
        SELECT SUM(ISNULL(Qty_in, 0) - ISNULL(Qty_out, 0)) as available
        FROM TGU_tr_inv_main_mutasi_rack
        WHERE ms_product_code = ?
          AND rec_comcode LIKE ?
          AND rec_status = '1'
    ", [$sku, $warehousePattern]);

$available = $stock->available ?? 0;
$passed = $available >= $requiredQty;
```

#### Known Data Issues
| Issue | Description | Recommendation |
|-------|-------------|----------------|
| Negative Stock | Some warehouses show negative stock (e.g., TGU0002: -7,756) | Filter or flag for review |
| SKU = "NONE" | Empty/placeholder SKU codes exist | Exclude from validation |
| Warehouse Naming | Inconsistent names (TGU SUNTER vs TGU0002) | Use LIKE pattern matching |

### 3.4 Product/Price Validation

**Source Table:** `tgu_ms_product_Business`

| Column | Type | Description |
|--------|------|-------------|
| `SKU_Business` | varchar | SKU per business unit |
| `SKU_Hargajual_pcs` | money | Price per piece |
| `SKU_Hargajual_ctn` | money | Price per carton |
| `SKU_Status_Product` | varchar | "trading" / "Non trading" |

**Validation Logic:**
```sql
SELECT 
    SKU_Business,
    SKU_Hargajual_pcs,
    SKU_Hargajual_ctn,
    SKU_Status_Product
FROM tgu_ms_product_Business
WHERE SKU_Business = @sku
  AND rec_status = '1'

-- Rules:
-- 1. Product must exist
-- 2. SKU_Status_Product must be 'trading'
-- 3. Price must be > 0
-- 4. Order price should match master price (with tolerance)
```

### 3.5 Salesman Authorization Validation

**Source Table:** `tgu_ms_salesman` (if exists)

| Validation | Logic |
|------------|-------|
| Salesman exists | Code found in master |
| Salesman active | rec_status = '1' |
| Area authorization | Salesman assigned to order area |

### 3.6 Minimum Order Quantity/Value

| Validation | Logic |
|------------|-------|
| Min Order Qty | order_qty >= min_qty per SKU |
| Min Order Value | order_total >= min_value per retailer type |

---

## 4. Proposed Approval Status

### 4.1 Status Definitions

| Status | Code | Description |
|--------|------|-------------|
| `PENDING` | P | Baru masuk, belum divalidasi |
| `VALIDATING` | V | Sedang proses validasi |
| `VALID` | VL | Lolos semua validasi |
| `WARNING` | W | Lolos dengan warning (need review) |
| `INVALID` | IN | Gagal validasi (auto-reject) |
| `APPROVED` | A | Disetujui oleh user |
| `REJECTED` | R | Ditolak oleh user |
| `SYNCED` | S | Sudah dipindah ke final tables |

### 4.2 Status Flow

```
                    ┌──────────────────────────────────────────────────────┐
                    │                                                       │
                    ▼                                                       │
┌──────────┐    ┌──────────┐    ┌──────────┐    ┌──────────┐    ┌──────────┐
│ PENDING  │───►│VALIDATING│───►│  VALID   │───►│ APPROVED │───►│ SYNCED   │
└──────────┘    └──────────┘    └──────────┘    └──────────┘    └──────────┘
                    │                                 ▲
                    │           ┌──────────┐          │
                    ├──────────►│ WARNING  │──────────┤ (Manual Approval)
                    │           └──────────┘          │
                    │                                 │
                    │           ┌──────────┐          │
                    └──────────►│ INVALID  │          │
                                └──────────┘          │
                                     │                │
                                     ▼                │
                                ┌──────────┐          │
                                │ REJECTED │◄─────────┘ (Manual Reject)
                                └──────────┘
```

---

## 5. Database Schema Changes (PROPOSAL)

> ⚠️ **IMPORTANT:** Perubahan database belum dieksekusi. Berikut adalah proposal schema changes.

### 5.1 Option A: Add Columns to Import Table (Recommended)

```sql
-- PROPOSAL ONLY - NOT EXECUTED
ALTER TABLE TGU_tr_ordertake_sales_h_import_lucia ADD
    approval_status varchar(20) DEFAULT 'PENDING',
    validation_result nvarchar(MAX) NULL,      -- JSON validation details
    validation_date datetime NULL,
    validated_by varchar(50) NULL,
    approved_by varchar(50) NULL,
    approved_date datetime NULL,
    rejected_by varchar(50) NULL,
    rejected_date datetime NULL,
    rejection_reason nvarchar(500) NULL;
```

**Pros:**
- Minimal schema change
- Data stays in existing table
- Easy to query

**Cons:**
- Modifies RCM table (may need DBA approval)
- No audit history

### 5.2 Option B: Create Separate Approval Table

```sql
-- PROPOSAL ONLY - NOT EXECUTED
CREATE TABLE dome_so_approvals (
    id INT IDENTITY(1,1) PRIMARY KEY,
    order_code_h varchar(50) NOT NULL,
    import_batch varchar(255) NULL,
    
    -- Validation Results
    approval_status varchar(20) DEFAULT 'PENDING',
    validation_result nvarchar(MAX) NULL,       -- JSON
    validation_date datetime NULL,
    
    -- Validation Details (denormalized for quick access)
    credit_check_passed bit NULL,
    credit_check_result nvarchar(500) NULL,
    blacklist_check_passed bit NULL,
    blacklist_check_result nvarchar(500) NULL,
    stock_check_passed bit NULL,
    stock_check_result nvarchar(500) NULL,
    price_check_passed bit NULL,
    price_check_result nvarchar(500) NULL,
    
    -- Approval Workflow
    approved_by varchar(50) NULL,
    approved_date datetime NULL,
    rejected_by varchar(50) NULL,
    rejected_date datetime NULL,
    rejection_reason nvarchar(500) NULL,
    
    -- Audit
    created_at datetime DEFAULT GETDATE(),
    updated_at datetime NULL,
    
    CONSTRAINT FK_approval_order FOREIGN KEY (order_code_h) 
        REFERENCES TGU_tr_ordertake_sales_h_import_lucia(order_code_h)
);

-- Index for quick lookup
CREATE INDEX IX_dome_so_approvals_status ON dome_so_approvals(approval_status);
CREATE INDEX IX_dome_so_approvals_order ON dome_so_approvals(order_code_h);
```

**Pros:**
- No modification to RCM tables
- Full audit trail
- Structured validation results

**Cons:**
- Additional table to manage
- Need JOIN for queries

### 5.3 Option C: Create in Local MySQL (Hybrid Approach)

```sql
-- PROPOSAL ONLY - NOT EXECUTED
-- In DOME MySQL database

CREATE TABLE so_approval_queue (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code_h VARCHAR(50) NOT NULL,
    import_batch VARCHAR(255) NULL,
    
    -- Sync reference
    so_head_id BIGINT UNSIGNED NULL,  -- FK to so_heads (local)
    
    -- Validation Status
    approval_status ENUM('PENDING','VALIDATING','VALID','WARNING','INVALID','APPROVED','REJECTED','SYNCED') 
        DEFAULT 'PENDING',
    
    -- Validation Results (JSON)
    validation_results JSON NULL,
    
    -- Summary flags
    credit_check_passed BOOLEAN NULL,
    blacklist_check_passed BOOLEAN NULL,
    stock_check_passed BOOLEAN NULL,
    price_check_passed BOOLEAN NULL,
    all_checks_passed BOOLEAN GENERATED ALWAYS AS (
        credit_check_passed AND blacklist_check_passed AND stock_check_passed AND price_check_passed
    ) STORED,
    
    -- Workflow
    validated_at TIMESTAMP NULL,
    validated_by BIGINT UNSIGNED NULL,
    approved_at TIMESTAMP NULL,
    approved_by BIGINT UNSIGNED NULL,
    rejected_at TIMESTAMP NULL,
    rejected_by BIGINT UNSIGNED NULL,
    rejection_reason VARCHAR(500) NULL,
    synced_at TIMESTAMP NULL,
    
    -- Audit
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_status (approval_status),
    INDEX idx_order_code (order_code_h),
    UNIQUE INDEX idx_unique_order (order_code_h, import_batch)
);
```

**Pros:**
- Full control (no RCM changes needed)
- Can implement in DOME without DBA approval
- Proper Laravel migrations

**Cons:**
- Data duplication between systems
- Need sync mechanism

### 5.4 Approval Log Table

```sql
-- PROPOSAL - For audit trail
CREATE TABLE so_approval_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code_h VARCHAR(50) NOT NULL,
    action ENUM('VALIDATE','APPROVE','REJECT','SYNC','REVERT') NOT NULL,
    old_status VARCHAR(20) NULL,
    new_status VARCHAR(20) NOT NULL,
    details JSON NULL,
    performed_by BIGINT UNSIGNED NULL,
    performed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    
    INDEX idx_order (order_code_h),
    INDEX idx_action (action),
    INDEX idx_date (performed_at)
);
```

---

## 6. Implementation Plan

### Phase 1: Foundation (Week 1)

#### 1.1 Database Setup
- [ ] Create `so_approval_queue` table (MySQL - DOME)
- [ ] Create `so_approval_logs` table (MySQL - DOME)
- [ ] Create Laravel migrations
- [ ] Create Eloquent models

#### 1.2 Validation Service
- [ ] Create `SoApprovalService` class
- [ ] Implement individual validators:
  - [ ] `CreditLimitValidator`
  - [ ] `BlacklistValidator`
  - [ ] `StockValidator`
  - [ ] `PriceValidator`
- [ ] Create validation result DTO

### Phase 2: Core Features (Week 2)

#### 2.1 Approval Queue Page
- [ ] Filament Resource for `SoApprovalQueue`
- [ ] Table with filters (status, date, area)
- [ ] Bulk actions (validate all, approve selected)
- [ ] Detail view with validation results

#### 2.2 Validation Engine
- [ ] Run validations on sync
- [ ] Store results in approval queue
- [ ] Handle warnings vs errors
- [ ] Retry failed validations

### Phase 3: Workflow (Week 3)

#### 3.1 Approval Actions
- [ ] Single approve/reject
- [ ] Bulk approve/reject
- [ ] Rejection reason capture
- [ ] Override warnings (with notes)

#### 3.2 Sync to Final
- [ ] Move approved data to final tables
- [ ] Update approval status
- [ ] Log sync action
- [ ] Handle partial sync failures

### Phase 4: Enhancement (Week 4)

#### 4.1 Notifications
- [ ] Notify pending approvals
- [ ] Alert on rejections
- [ ] Summary reports

#### 4.2 Dashboard
- [ ] Approval statistics widget
- [ ] Pending queue count
- [ ] Validation failure trends
- [ ] SLA monitoring

---

## 7. Service Architecture

### 7.1 Directory Structure

```
app/
├── Services/
│   └── SoApproval/
│       ├── SoApprovalService.php        # Main orchestrator
│       ├── ValidationResult.php          # Result DTO
│       └── Validators/
│           ├── ValidatorInterface.php    # Contract
│           ├── CreditLimitValidator.php
│           ├── BlacklistValidator.php
│           ├── StockValidator.php
│           ├── PriceValidator.php
│           └── SalesmanValidator.php
├── Models/
│   ├── SoApprovalQueue.php
│   └── SoApprovalLog.php
└── Filament/
    └── Resources/
        └── SoApprovalQueue/
            ├── SoApprovalQueueResource.php
            └── Pages/
                ├── ListSoApprovalQueue.php
                └── ViewSoApproval.php
```

### 7.2 Validator Interface

```php
<?php

namespace App\Services\SoApproval\Validators;

interface ValidatorInterface
{
    /**
     * Get validator name
     */
    public function getName(): string;
    
    /**
     * Check if validator should run
     */
    public function shouldValidate(array $orderData): bool;
    
    /**
     * Run validation
     * @return array ['passed' => bool, 'message' => string, 'details' => array]
     */
    public function validate(array $orderData): array;
}
```

### 7.3 Service Flow

```php
<?php

// Example usage
$service = new SoApprovalService();

// 1. Validate single order
$result = $service->validateOrder($orderCodeH);
// Returns: ['status' => 'VALID', 'results' => [...], 'warnings' => [...]]

// 2. Validate batch
$results = $service->validateBatch($importBatch);

// 3. Approve order
$service->approveOrder($orderCodeH, $userId, $notes);

// 4. Reject order
$service->rejectOrder($orderCodeH, $userId, $reason);

// 5. Sync approved to final
$service->syncApprovedOrders();
```

---

## 8. UI Components

### 8.1 Approval Queue Table

| Column | Description | Filter |
|--------|-------------|--------|
| Order Code | order_code_h | Search |
| SO Number | so_number | Search |
| Date | so_date | Date Range |
| Area | rec_areacode | Select |
| Retailer | outlet_code | Search |
| Total Value | order_total | Range |
| Status | approval_status | Select |
| Validations | Pass/Fail badges | Multi-select |
| Actions | View, Approve, Reject | - |

### 8.2 Validation Result Card

```
┌────────────────────────────────────────────────────────────────┐
│  Order: TGU0011-TOr-202512-0062                                │
│  Retailer: DAI-13780-7420 - PT ABC Store                       │
│  Total: Rp 1,234,567                                           │
├────────────────────────────────────────────────────────────────┤
│  ✅ Credit Limit Check                                          │
│     Credit: Rp 10,000,000 | Outstanding: Rp 5,000,000          │
│     Available: Rp 5,000,000 | Order: Rp 1,234,567              │
│     Remaining after order: Rp 3,765,433                        │
├────────────────────────────────────────────────────────────────┤
│  ✅ Blacklist Check                                             │
│     Status: Active | No blacklist records                      │
├────────────────────────────────────────────────────────────────┤
│  ⚠️ Stock Check                                                 │
│     SKU 1107481: Requested 100, Available 80 (-20)             │
│     SKU 1107480: Requested 50, Available 50 (OK)               │
├────────────────────────────────────────────────────────────────┤
│  ✅ Price Check                                                 │
│     All prices match master data                               │
└────────────────────────────────────────────────────────────────┘
```

---

## 9. Related Documentation

| Document | Description |
|----------|-------------|
| [so_sync_documentation.md](so_sync_documentation.md) | SO Sync process |
| [so_sync_flow.md](so_sync_flow.md) | SO Sync flow diagram |
| [DATABASE_TABLES.md](DATABASE_TABLES.md) | Database tables reference |
| [DOC_DOME_RULES.md](DOC_DOME_RULES.md) | Documentation rules |

---

## 10. Decision Points Needed

Before implementation, the following decisions need to be made:

### 10.1 Schema Location
- [ ] **Option A**: Add columns to RCM table (requires DBA approval)
- [ ] **Option B**: Create new table in RCM (requires DBA approval)
- [ ] **Option C**: Create in DOME MySQL only (recommended)

### 10.2 Validation Behavior
- [ ] Hard fail on credit limit exceeded?
- [ ] Allow override for stock shortage?
- [ ] Who can override warnings?

### 10.3 Sync Timing
- [ ] Auto-sync approved orders?
- [ ] Scheduled batch sync?
- [ ] Manual trigger only?

### 10.4 Notification Requirements
- [ ] Email notifications?
- [ ] In-app notifications?
- [ ] WhatsApp alerts?

---

## 11. Appendix

### A. Sample Validation Queries

#### Credit Limit Check
```sql
WITH CreditData AS (
    SELECT 
        rcp.retailer_code_com,
        CAST(rcp.credit_limit AS money) as credit_limit,
        ISNULL(SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)), 0) as outstanding
    FROM retailer_company_principal rcp
    LEFT JOIN tgu_tr_invoice_d inv 
        ON rcp.retailer_code_com = inv.inv_retailer_code
        AND inv.inv_statuspay = '01'
    WHERE rcp.retailer_code_com = @retailer_code
    GROUP BY rcp.retailer_code_com, rcp.credit_limit
)
SELECT 
    credit_limit,
    outstanding,
    credit_limit - outstanding as available_credit,
    CASE 
        WHEN credit_limit - outstanding >= @order_value THEN 'PASS'
        ELSE 'FAIL'
    END as result
FROM CreditData;
```

#### Stock Check
```sql
SELECT 
    ms_product_code,
    SUM(Qty_in - Qty_out) as available_stock,
    @required_qty as required,
    CASE 
        WHEN SUM(Qty_in - Qty_out) >= @required_qty THEN 'PASS'
        ELSE 'FAIL'
    END as result
FROM TGU_tr_inv_main_mutasi_rack
WHERE ms_product_code = @sku
  AND rec_comcode = @warehouse
  AND rec_status = '1'
GROUP BY ms_product_code;
```

### B. Status Code Reference

| Status | DB Code | Display | Color |
|--------|---------|---------|-------|
| Pending | PENDING | Menunggu Validasi | Gray |
| Validating | VALIDATING | Sedang Validasi | Blue |
| Valid | VALID | Lolos Validasi | Green |
| Warning | WARNING | Perlu Review | Yellow |
| Invalid | INVALID | Gagal Validasi | Red |
| Approved | APPROVED | Disetujui | Green |
| Rejected | REJECTED | Ditolak | Red |
| Synced | SYNCED | Sudah Sync | Purple |

### C. Stock Table Complete Structure

**Table:** `TGU_tr_inv_main_mutasi_rack`  
**Connection:** `sqlsrv_tgu`  
**Total Records:** 5,761,351 (as of 2026-01-22)

#### All Columns (30 total)
| # | Column | Type | Description |
|---|--------|------|-------------|
| 1 | `rec_usercreated` | varchar | User who created |
| 2 | `rec_userupdate` | varchar | User who updated |
| 3 | `rec_datecreated` | datetime | Creation date |
| 4 | `rec_dateupdate` | datetime | Update date |
| 5 | `rec_status` | char | Record status ('1' = active) |
| 6 | `rec_areacode` | varchar | Area code |
| 7 | `rec_comcode` | varchar | **Warehouse name** |
| 8 | `tr_inv_rack_code` | varchar | Transaction rack code |
| 9 | `ms_rack_code` | varchar | Master rack code |
| 10 | `Qty_out` | int | **Quantity shipped** |
| 11 | `Qty_in` | int | **Quantity received** |
| 12 | `exp_date_in` | date | Expiry date |
| 13 | `Vol_in` | int | Volume in |
| 14 | `Vol_out` | int | Volume out |
| 15 | `Stock_akhir` | int | Closing stock |
| 16 | `main_type_transaksi` | varchar | Transaction type |
| 17 | `ms_product_code` | varchar | **SKU code** |
| 18 | `unit_bisnis` | varchar | Business unit |
| 19 | `ms_product_supplier_code` | varchar | Supplier product code |
| 20 | `ms_product_business_code` | varchar | Business product code |
| 21 | `ms_product_NED_code` | varchar | NED product code |
| 22 | `count` | int | Count |
| 23 | `Qty_valid_wms` | int | WMS validated qty |
| 24 | `rec_inUse` | int | In use flag |
| 25 | `rec_trans_id` | varchar | Transaction ID |
| 26 | `ms_product_business_order_code` | varchar | Order product code |
| 27 | `qty_conversi` | int | Conversion qty |
| 28 | `Stock_awal` | int | Opening stock |
| 29 | `inv_rack_no` | int | Rack number |
| 30 | `usr_cnt_last_stock` | int | User count last stock |

#### Warehouse List (rec_comcode values)
| Warehouse | SKUs | Total Stock | Status |
|-----------|------|-------------|--------|
| TGU CIRACAS | 4,051 | 7,628,108 | ✅ Active |
| TGU SUNTER | 287 | 5,734,248 | ✅ Active |
| TGU BANDUNG007-BUKALAPAK | 1,397 | 2,314,555 | ✅ Active |
| TGU JONGGOL | 132 | 1,483,947 | ✅ Active |
| TGU SUNTER 008 | 173 | 835,275 | ✅ Active |
| TGU BANDUNG-BUKALAPAK | 2,381 | 523,386 | ✅ Active |
| TGU BANDUNG AGRIAKU | 762 | 269,411 | ✅ Active |
| TGU SUNTER 008- | 30 | 9,528 | ⚠️ |
| TGU TANGERANG | 13 | 3,167 | ✅ Active |
| TGU0002 | 17 | -7,756 | ⚠️ Negative |
| TGU0003 | 125 | -14,782 | ⚠️ Negative |
| TGU CIRACAS- | 114 | -3,503 | ⚠️ Negative |
| TGU SUNTER- | 55 | -24,447 | ⚠️ Negative |

#### Validation Script Location
```
e:\Hagi-projects\Webdev\dome\check_stock_calculation.php
```

Run with:
```bash
php check_stock_calculation.php
```
