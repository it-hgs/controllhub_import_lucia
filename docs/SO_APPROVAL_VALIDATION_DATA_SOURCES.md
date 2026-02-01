# Sales Order Approval Validation - Data Source Research

## Database: sqlsrv_tgu (RCM_DUMMT_TGU_2505)
**Research Date:** January 22, 2026  
**Last Updated:** January 23, 2026

---

## 1. Credit Limit Validation ✅ IMPLEMENTED

### Implementation Status
- **Status**: ✅ Fully Implemented (23 Jan 2026)
- **File**: `app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php`
- **Methods**: `loadCreditLimitData()`, `getCreditLimitData()`, `validateCreditLimit()`

### Table: `retailer_company_principal`
**Purpose:** Stores retailer credit limits by company/principal

#### Key Columns
| Column | Data Type | Description |
|--------|-----------|-------------|
| `retailer_code_com` | varchar(50) | Retailer code (FK to tgu_ms_retailer) |
| `credit_limit` | varchar(255) | Credit limit value (stored as string, needs CAST) |
| `credit_terms` | varchar(255) | Credit terms in days (e.g., "12") |
| `maximum_outstanding_invoice` | varchar(255) | Max outstanding invoices allowed |
| `to_be_credit_checked` | varchar(-1) | "TRUE"/"FALSE" flag for credit check |
| `active` | varchar | "TRUE"/"FALSE" for active status |

#### Statistics
- **Total Records:** 2,672
- **With Credit Limit:** 2,627 (98%)
- **Without Credit Limit:** 45 (2%)

#### Sample Values
| Retailer | Credit Limit | Credit Terms | Max Outstanding |
|----------|-------------|--------------|-----------------|
| 990964 | 575,439,038.80 | 12 | 2 |
| 991506 | 391,516,898.10 | 12 | 2 |
| I00002 | 318,219,070.60 | 12 | 2 |

#### Query for Credit Limit Validation
```sql
-- Get retailer credit limit
SELECT 
    retailer_code_com,
    CAST(credit_limit AS DECIMAL(18,2)) as credit_limit,
    CAST(credit_terms AS INT) as credit_terms,
    CAST(maximum_outstanding_invoice AS INT) as max_outstanding_inv,
    CASE WHEN to_be_credit_checked = 'TRUE' THEN 1 ELSE 0 END as requires_credit_check
FROM retailer_company_principal
WHERE retailer_code_com = @retailer_code
    AND active = 'TRUE'
```

### Validation Formula (Implemented)
```
Sisa Limit = Credit Limit - Outstanding (Hutang) - Nilai Order Baru

Where:
- Credit Limit = retailer_company_principal.credit_limit
- Outstanding = SUM(inv_value - inv_valuepay) FROM tgu_tr_invoice_d WHERE inv_statuspay = '01'
- Nilai Order = SUM(order_total_value_after_disc_ppn) FROM ordertake_prod_d
```

### Validation Logic
| Store Type | Action |
|------------|--------|
| Cash | Skip credit validation, allow send |
| Credit | Validate: if sisa_limit >= 0 → allow, else → reject with error |

### UI Columns Added
| Column | Description | Visibility |
|--------|-------------|------------|
| `credit_limit` | Credit limit dari retailer_company_principal | Hidden by default |
| `sisa_limit` | Sisa limit setelah dikurangi hutang + order | Hidden by default |

---

## 2. Blacklist/Status Validation ⏳ PLANNED

### Table: `tgu_ms_retailer`
**Purpose:** Master table for retailer information with status fields

#### Key Columns
| Column | Data Type | Description |
|--------|-----------|-------------|
| `code` | varchar(500) | Retailer code (PK) |
| `business_name` | varchar(500) | Retailer business name |
| `status` | varchar | Retailer status (Active/Deactivated/Bad Debtor/Pending) |
| `sales_attribute` | varchar | Payment type (Cash/Credit) |
| `rec_status` | char(1) | Record status (1=active, 0=inactive) |
| `data_confirmation_status` | varchar | Data confirmation status |
| `credit_limit` | varchar | Credit limit (also in tgu_ms_retailer) |

#### Status Distribution
| Status | Count | Description |
|--------|-------|-------------|
| `Active` | 11,018 | Can place orders |
| `Deactivated` | 1,670 | Cannot place orders |
| `Bad Debtor` | 44 | ⚠️ **BLACKLISTED** |
| `Pending` | 22 | Pending approval |
| `Credit` | 10 | Credit type |
| `Deactive` | 2 | Cannot place orders |
| _(empty)_ | 169 | No status |

#### Sales Attribute Distribution
| Attribute | Count | Description |
|-----------|-------|-------------|
| `Cash` | 7,627 | Cash payment |
| `Credit` | 5,056 | Credit payment (requires credit check) |
| _(empty)_ | 170 | Not set |
| `0` | 69 | Invalid |
| `CASH/ TRANSFER` | 12 | Mixed payment |

#### Query for Status Validation
```sql
-- Check if retailer is allowed to place orders
SELECT 
    code as retailer_code,
    business_name,
    status,
    sales_attribute,
    rec_status,
    CASE 
        WHEN status = 'Active' AND rec_status = '1' THEN 'ALLOWED'
        WHEN status = 'Bad Debtor' THEN 'BLACKLISTED'
        WHEN status IN ('Deactivated', 'Deactive') THEN 'DEACTIVATED'
        WHEN status = 'Pending' THEN 'PENDING'
        ELSE 'UNKNOWN'
    END as order_status
FROM tgu_ms_retailer
WHERE code = @retailer_code

-- Check if credit check required
SELECT 
    code,
    CASE 
        WHEN sales_attribute = 'Credit' THEN 1 
        ELSE 0 
    END as requires_credit_check
FROM tgu_ms_retailer
WHERE code = @retailer_code
```

---

## 3. Stock Validation

### Table: `TGU_tr_inv_main_mutasi_rack`
**Purpose:** Inventory mutations (IN/OUT) per warehouse and rack location

#### Key Columns
| Column | Data Type | Description |
|--------|-----------|-------------|
| `rec_comcode` | varchar(50) | Warehouse/branch code |
| `rec_areacode` | varchar(50) | Area code |
| `ms_product_code` | varchar | SKU/Product code |
| `ms_product_business_code` | varchar | Business SKU code |
| `Qty_in` | int | Quantity received |
| `Qty_out` | int | Quantity shipped out |
| `Stock_akhir` | int | Ending stock balance |
| `Stock_awal` | int | Beginning stock balance |
| `ms_rack_code` | varchar(50) | Rack location code |
| `exp_date_in` | datetime | Expiry date |
| `main_type_transaksi` | varchar | Transaction type |

#### Transaction Types (Top 10)
| Type | Count |
|------|-------|
| PICKING_LIST | 3,536,709 |
| NONE | 316,660 |
| PICKING_LIST_IN_TRANSIT | 313,942 |
| PICKING_LIST_OUT_RACK | 313,939 |
| Inventory Out | 298,821 |
| RACK MUTASI IN | 135,257 |
| Confirm Retur From V | 98,396 |
| From Supplier | 79,958 |

#### Query for Stock Validation
```sql
-- Get available stock per SKU per warehouse
SELECT 
    rec_comcode as warehouse_code,
    ms_product_code as sku_code,
    ms_product_business_code as sku_business_code,
    SUM(Qty_in) as total_in,
    SUM(Qty_out) as total_out,
    SUM(Qty_in - Qty_out) as available_stock
FROM TGU_tr_inv_main_mutasi_rack
WHERE ms_product_code = @sku_code
    AND rec_comcode = @warehouse_code
GROUP BY rec_comcode, ms_product_code, ms_product_business_code

-- Check if sufficient stock for SO quantity
SELECT 
    CASE 
        WHEN SUM(Qty_in - Qty_out) >= @required_qty THEN 'SUFFICIENT'
        ELSE 'INSUFFICIENT'
    END as stock_status,
    SUM(Qty_in - Qty_out) as available_qty,
    @required_qty as required_qty
FROM TGU_tr_inv_main_mutasi_rack
WHERE ms_product_code = @sku_code
    AND rec_comcode = @warehouse_code
GROUP BY rec_comcode, ms_product_code
```

---

## 4. Product Price Validation

### Table: `tgu_ms_product_Business`
**Purpose:** Product master with pricing by business unit

#### Key Columns
| Column | Data Type | Description |
|--------|-----------|-------------|
| `SKU_Business` | varchar(200) | SKU code per business (PK part) |
| `Business` | varchar(50) | Business unit (Heinz, Trading, etc.) |
| `SKU_master` | varchar(200) | Master SKU code |
| `SKU_description` | varchar | Product description |
| `SKU_Hargajual_pcs` | decimal | Selling price per piece |
| `SKU_Hargabeli_pcs` | decimal | Purchase price per piece |
| `SKU_Hargajual_ctn` | decimal | Selling price per carton |
| `SKU_Hargabeli_ctn` | decimal | Purchase price per carton |
| `SKU_convertpcs` | varchar | Conversion (e.g., "24 PC / CTN") |
| `SKU_Status_Product` | varchar | Product status (trading/Non trading) |
| `rec_status` | char(1) | Record status |
| `SKU_statusPPN` | varchar | PPN status |

#### Product Status Distribution
| Status | Count |
|--------|-------|
| Non trading | 6,206 |
| trading | 5,160 |
| NULL | 328 |

#### Business Types
| Business | Count |
|----------|-------|
| Trading | 4,811 |
| Bukalapak | 2,123 |
| Barang Hilang | 1,826 |
| Barang BS | 1,794 |
| Heinz | 413 |
| Heinz Project | 333 |
| B2B | 176 |

#### Query for Price Validation
```sql
-- Get product price
SELECT 
    SKU_Business,
    SKU_description,
    Business,
    SKU_Hargajual_pcs as unit_price_pcs,
    SKU_Hargajual_ctn as unit_price_ctn,
    SKU_convertpcs,
    SKU_Status_Product,
    SKU_statusPPN
FROM tgu_ms_product_Business
WHERE SKU_Business = @sku_code
    AND Business = @business_type
    AND rec_status = '1'

-- Validate if price exists
SELECT 
    CASE 
        WHEN SKU_Hargajual_pcs > 0 OR SKU_Hargajual_ctn > 0 THEN 'VALID'
        ELSE 'NO_PRICE'
    END as price_status,
    SKU_Hargajual_pcs,
    SKU_Hargajual_ctn
FROM tgu_ms_product_Business
WHERE SKU_Business = @sku_code
    AND Business = @business_type
```

---

## 5. Outstanding Calculation

### Table: `tgu_tr_invoice_d`
**Purpose:** Invoice details with payment tracking

#### Key Columns
| Column | Data Type | Description |
|--------|-----------|-------------|
| `inv_invoice_number` | varchar(50) | Invoice number (PK) |
| `inv_retailer_code` | varchar(50) | Retailer code |
| `inv_type` | varchar(50) | Payment type (Cash/Giro/Bukti Transfer) |
| `inv_value` | decimal | Invoice total value |
| `inv_valuepay` | decimal | Amount paid |
| `inv_statuspay` | varchar | Payment status (01=Lunas, 02=Outstanding) |
| `inv_repay` | decimal | Remaining payment |
| `inv_invoice_date` | datetime | Invoice date |
| `inv_sales_order_number` | varchar(50) | Related SO number |

#### Payment Status Distribution
| Status | Count | Meaning |
|--------|-------|---------|
| `02` | 345,600 | Outstanding/Partial |
| `01` | 1,542 | Lunas (Paid) |

#### Invoice Type Distribution
| Type | Count |
|------|-------|
| Cash | 215,777 |
| Tak Tertagih | 118,692 |
| Bukti Transfer | 8,267 |
| Giro and Cash | 1,850 |
| Giro | 1,233 |

#### Outstanding Formula
```
Outstanding = inv_value - ISNULL(inv_valuepay, 0)
```

#### Query for Outstanding Calculation
```sql
-- Get total outstanding per retailer
SELECT 
    inv_retailer_code,
    COUNT(*) as invoice_count,
    SUM(inv_value) as total_inv_value,
    SUM(ISNULL(inv_valuepay, 0)) as total_paid,
    SUM(inv_value - ISNULL(inv_valuepay, 0)) as total_outstanding
FROM tgu_tr_invoice_d
WHERE inv_retailer_code = @retailer_code
    AND inv_statuspay = '02'  -- Only outstanding invoices
GROUP BY inv_retailer_code

-- Compare outstanding vs credit limit
SELECT 
    r.code as retailer_code,
    CAST(rcp.credit_limit AS DECIMAL(18,2)) as credit_limit,
    ISNULL(SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)), 0) as current_outstanding,
    CAST(rcp.credit_limit AS DECIMAL(18,2)) - ISNULL(SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)), 0) as available_credit
FROM tgu_ms_retailer r
LEFT JOIN retailer_company_principal rcp ON r.code = rcp.retailer_code_com
LEFT JOIN tgu_tr_invoice_d inv ON r.code = inv.inv_retailer_code AND inv.inv_statuspay = '02'
WHERE r.code = @retailer_code
GROUP BY r.code, rcp.credit_limit
```

---

## Summary: Complete SO Approval Validation Query

```sql
-- Master validation query for Sales Order Approval
SELECT 
    -- Retailer Info
    r.code as retailer_code,
    r.business_name,
    
    -- Status Validation
    r.status as retailer_status,
    CASE 
        WHEN r.status = 'Bad Debtor' THEN 'BLACKLISTED'
        WHEN r.status IN ('Deactivated', 'Deactive') THEN 'DEACTIVATED'
        WHEN r.status != 'Active' THEN 'INACTIVE'
        ELSE 'OK'
    END as status_validation,
    
    -- Credit Check Requirement
    r.sales_attribute,
    CASE WHEN r.sales_attribute = 'Credit' THEN 1 ELSE 0 END as requires_credit_check,
    
    -- Credit Limit
    CAST(ISNULL(rcp.credit_limit, '0') AS DECIMAL(18,2)) as credit_limit,
    rcp.to_be_credit_checked,
    
    -- Outstanding
    ISNULL(outstanding.total_outstanding, 0) as current_outstanding,
    
    -- Available Credit
    CAST(ISNULL(rcp.credit_limit, '0') AS DECIMAL(18,2)) - ISNULL(outstanding.total_outstanding, 0) as available_credit

FROM tgu_ms_retailer r
LEFT JOIN retailer_company_principal rcp 
    ON r.code = rcp.retailer_code_com AND rcp.active = 'TRUE'
LEFT JOIN (
    SELECT 
        inv_retailer_code,
        SUM(inv_value - ISNULL(inv_valuepay, 0)) as total_outstanding
    FROM tgu_tr_invoice_d
    WHERE inv_statuspay = '02'
    GROUP BY inv_retailer_code
) outstanding ON r.code = outstanding.inv_retailer_code
WHERE r.code = @retailer_code
```

---

## Validation Rules Summary

| Validation | Table | Rule |
|------------|-------|------|
| **Blacklist** | `tgu_ms_retailer` | Reject if `status = 'Bad Debtor'` |
| **Active** | `tgu_ms_retailer` | Allow only if `status = 'Active'` AND `rec_status = '1'` |
| **Credit Check** | `tgu_ms_retailer` | Required if `sales_attribute = 'Credit'` |
| **Credit Limit** | `retailer_company_principal` | `SO_value + outstanding <= credit_limit` |
| **Max Outstanding** | `retailer_company_principal` | Outstanding invoice count < `maximum_outstanding_invoice` |
| **Stock** | `TGU_tr_inv_main_mutasi_rack` | `SUM(Qty_in - Qty_out) >= required_qty` |
| **Price** | `tgu_ms_product_Business` | `SKU_Hargajual_pcs > 0` OR `SKU_Hargajual_ctn > 0` |
| **Product Status** | `tgu_ms_product_Business` | `SKU_Status_Product = 'trading'` |
