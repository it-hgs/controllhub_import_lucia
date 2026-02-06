# 📊 VISUAL DATA MAPPING: DOME → RCM IMPORT TABLES

## Sample Data Transformation Example

Dokumen ini menunjukkan **contoh nyata** bagaimana data dari `so_invoice_h` dan `so_invoice_d` (DOME MySQL) ditransformasikan dan di-insert ke `tgu_tr_invoice_h_import` dan `tgu_tr_invoice_d_import` (RCM SQL Server).

---

## 📦 SOURCE DATA (DOME MySQL)

### 🔷 Invoice Header: `so_invoice_h`

| Field | Value | Notes |
|-------|-------|-------|
| `id` | 4 | Internal DOME ID (not synced) |
| `order_code_h` | **TGU0008-TOr-202602-0004** | 🔑 Primary key for sync |
| `so_number` | SO/CRC/20/113875-HH | Original SO number |
| `retailer_code` | CRC-01000068 | Customer code |
| `business_name` | TK BASYRUN FROZEN | Customer name |
| `so_date` | 2025-12-30 | Order date |
| `rec_areacode` | **TGU0008** | 🔑 For ms_cabang lookup |
| `cat1` | RT | Category 1 |
| `cat2` | BZ2 | Category 2 (order type) |
| `payment_method` | 1 | Payment method code |
| `total_items` | 5 | Total SKU items |
| `total_quantity` | 31 | Total quantity |
| `total_amount` | 140343.978 | Net value (before tax) |
| `tax_amount` | 15437.838 | Tax amount |
| `grand_total` | 155781.816 | Gross value (with tax) |
| `invoice_status` | GENERATED | Invoice status |
| `invoice_number` | **INV-TGU0008-260203-0003** | 🔑 Generated invoice number |
| `invoice_date` | 2026-02-03 | Invoice date |
| `created_at` | 2026-02-03 03:43:23 | Timestamp |

### 🔷 Invoice Details: `so_invoice_d` (3 sample lines)

#### Line #1
| Field | Value |
|-------|-------|
| `order_code_h` | TGU0008-TOr-202602-0004 |
| `line_number` | 1 |
| `sku` | 100234 |
| `description` | ABC KCPMNS PET 48X130ML GT2404 |
| `quantity` | 3 |
| `unit_price` | 7536.900 |
| `line_subtotal` | 22610.700 |
| `discount` | 0.000 |
| `line_total` | 22610.700 |
| `product_business_group` | B10 (RASA MANTAP SOY) |
| `unit_bisnis` | Heinz |

#### Line #2
| Field | Value |
|-------|-------|
| `order_code_h` | TGU0008-TOr-202602-0004 |
| `line_number` | 2 |
| `sku` | 101001 |
| `description` | ABC KMNS PCH 60X62G B3G1 2505 |
| `quantity` | 12 |
| `unit_price` | 1237.502 |
| `line_subtotal` | 14850.024 |
| `discount` | 0.000 |
| `line_total` | 14850.024 |

#### Line #3
| Field | Value |
|-------|-------|
| `order_code_h` | TGU0008-TOr-202602-0004 |
| `line_number` | 3 |
| `sku` | 110021 |
| `description` | ABC KCP ASIN PET 48X131ML 2405 |
| `quantity` | 3 |
| `unit_price` | 5067.600 |
| `line_subtotal` | 15202.800 |
| `discount` | 0.000 |
| `line_total` | 15202.800 |

---

## 🔍 LOOKUP STEP: ms_cabang

**Purpose:** Get company name (rec_comcode) from branch master data

```sql
SELECT cab_code, cab_desc 
FROM ms_cabang 
WHERE cab_code = 'TGU0008'
```

**Result:**
| cab_code | cab_desc |
|----------|----------|
| TGU0008 | **TGU SUNTER 008** |

✅ This will be used as `rec_comcode` value in RCM tables

---

## 🎯 TARGET DATA (RCM SQL Server)

### 🔶 Header Insert: `tgu_tr_invoice_h_import`

| RCM Field | Value | Source | Notes |
|-----------|-------|--------|-------|
| `rec_comcode` | **TGU SUNTER 008** | ms_cabang lookup | 🔑 From ms_cabang.cab_desc |
| `rec_areacode` | **TGU0008** | invoice.rec_areacode | Area code |
| `rec_usercreated` | DOME_SYSTEM | System | Auto-filled |
| `rec_userupdate` | DOME_SYSTEM | System | Auto-filled |
| `rec_datecreated` | 2026-02-03 15:04:02 | now() | Timestamp |
| `rec_dateupdate` | 2026-02-03 15:04:02 | now() | Timestamp |
| `rec_status` | 1 | Default | Active status |
| `type` | DOME_INVOICE | Default | Type identifier |
| `invimp_code` | **TGU0008-TOr-202602-0004** | order_code_h | 🔑 Primary key |
| `invoice_number` | **INV-TGU0008-260203-0003** | invoice_number | Generated invoice # |
| `sales_order_number` | TGU0008-TOr-202602-0004 | order_code_h | SO reference |
| `retailer_code` | CRC-01000068 | retailer_code | Customer code |
| `business_name` | TK BASYRUN FROZEN | business_name | Customer name |
| `header_order_date` | 2025-12-30 | so_date | Order date |
| `header_request_delivery_date` | 2025-12-30 | so_date | Delivery date |
| `net_value` | 140343.978 | total_amount | Before tax |
| `gross_value` | 155781.816 | grand_total | With tax |
| `discount_value` | 0 | Calculated | Total discount |
| `order_type` | BZ2 | cat2 | Order category |

### 🔶 Detail Inserts: `tgu_tr_invoice_d_import`

#### Line #1
| RCM Field | Value | Source |
|-----------|-------|--------|
| `rec_comcode` | **TGU SUNTER 008** | ms_cabang lookup |
| `rec_areacode` | **TGU0008** | From header |
| `type` | DOME_INVOICE | Default |
| `invimp_code` | **TGU0008-TOr-202602-0004** | order_code_h |
| `invimp_no` | **1** | line_number |
| `invoice_number` | INV-TGU0008-260203-0003 | From header |
| `line_number` | 1 | line_number |
| `distributor_stock_keeping_unit` | 100234 | sku |
| `unit_quantity` | 3 | quantity (rounded) |
| `unit_price` | 7536.900 | unit_price |
| `gross_value` | 22610.700 | line_total |
| `net_value` | 22610.700 | line_subtotal |
| `discount_percentage` | 0.00 | Calculated |
| `last_updated_at` | 2026-02-03 15:04:02 | now() |

#### Line #2
| RCM Field | Value | Source |
|-----------|-------|--------|
| `rec_comcode` | TGU SUNTER 008 | ms_cabang lookup |
| `rec_areacode` | TGU0008 | From header |
| `invimp_code` | TGU0008-TOr-202602-0004 | order_code_h |
| `invimp_no` | **2** | line_number |
| `distributor_stock_keeping_unit` | 101001 | sku |
| `unit_quantity` | 12 | quantity |
| `unit_price` | 1237.502 | unit_price |
| `gross_value` | 14850.024 | line_total |
| `net_value` | 14850.024 | line_subtotal |

#### Line #3
| RCM Field | Value | Source |
|-----------|-------|--------|
| `rec_comcode` | TGU SUNTER 008 | ms_cabang lookup |
| `rec_areacode` | TGU0008 | From header |
| `invimp_code` | TGU0008-TOr-202602-0004 | order_code_h |
| `invimp_no` | **3** | line_number |
| `distributor_stock_keeping_unit` | 110021 | sku |
| `unit_quantity` | 3 | quantity |
| `unit_price` | 5067.600 | unit_price |
| `gross_value` | 15202.800 | line_total |
| `net_value` | 15202.800 | line_subtotal |

---

## 💾 SQL INSERT STATEMENTS

### Header Insert
```sql
INSERT INTO tgu_tr_invoice_h_import (
    rec_comcode,
    rec_areacode,
    rec_usercreated,
    rec_userupdate,
    rec_datecreated,
    rec_dateupdate,
    rec_status,
    type,
    invimp_code,
    invoice_number,
    sales_order_number,
    retailer_code,
    business_name,
    header_order_date,
    header_request_delivery_date,
    net_value,
    gross_value,
    discount_value,
    order_type
) VALUES (
    'TGU SUNTER 008',
    'TGU0008',
    'DOME_SYSTEM',
    'DOME_SYSTEM',
    '2026-02-03 15:04:02',
    '2026-02-03 15:04:02',
    '1',
    'DOME_INVOICE',
    'TGU0008-TOr-202602-0004',
    'INV-TGU0008-260203-0003',
    'TGU0008-TOr-202602-0004',
    'CRC-01000068',
    'TK BASYRUN FROZEN',
    '2025-12-30',
    '2025-12-30',
    140343.978,
    155781.816,
    0,
    'BZ2'
);
```

### Detail Inserts (3 lines)
```sql
-- Line 1
INSERT INTO tgu_tr_invoice_d_import (
    rec_comcode, rec_areacode, type, invimp_code, invimp_no,
    invoice_number, line_number, distributor_stock_keeping_unit,
    unit_quantity, unit_price, gross_value, net_value,
    discount_percentage, last_updated_at
) VALUES (
    'TGU SUNTER 008', 'TGU0008', 'DOME_INVOICE', 
    'TGU0008-TOr-202602-0004', 1, 'INV-TGU0008-260203-0003', 1,
    '100234', 3, 7536.900, 22610.700, 22610.700, 0, 
    '2026-02-03 15:04:02'
);

-- Line 2
INSERT INTO tgu_tr_invoice_d_import (
    rec_comcode, rec_areacode, type, invimp_code, invimp_no,
    invoice_number, line_number, distributor_stock_keeping_unit,
    unit_quantity, unit_price, gross_value, net_value,
    discount_percentage, last_updated_at
) VALUES (
    'TGU SUNTER 008', 'TGU0008', 'DOME_INVOICE',
    'TGU0008-TOr-202602-0004', 2, 'INV-TGU0008-260203-0003', 2,
    '101001', 12, 1237.502, 14850.024, 14850.024, 0,
    '2026-02-03 15:04:02'
);

-- Line 3
INSERT INTO tgu_tr_invoice_d_import (
    rec_comcode, rec_areacode, type, invimp_code, invimp_no,
    invoice_number, line_number, distributor_stock_keeping_unit,
    unit_quantity, unit_price, gross_value, net_value,
    discount_percentage, last_updated_at
) VALUES (
    'TGU SUNTER 008', 'TGU0008', 'DOME_INVOICE',
    'TGU0008-TOr-202602-0004', 3, 'INV-TGU0008-260203-0003', 3,
    '110021', 3, 5067.600, 15202.800, 15202.800, 0,
    '2026-02-03 15:04:02'
);
```

---

## 📊 Mapping Summary

| Aspect | Details |
|--------|---------|
| **Header Fields** | 19 fields mapped |
| **Detail Fields** | 14 fields per line |
| **Total Lines** | 1 header + 3 detail lines |
| **rec_comcode Logic** | Lookup from ms_cabang.cab_desc where cab_code = rec_areacode |
| **Primary Keys** | Header: `invimp_code`, Detail: `invimp_code` + `invimp_no` |
| **Invoice Number** | Auto-generated: INV-{areacode}-{YYMMDD}-{seq} |

---

## 🔑 Key Transformation Rules

### 1. **rec_comcode** (Critical!)
```php
$cabang = MsCabang::where('cab_code', $areacode)->first();
$rec_comcode = $cabang->cab_desc; // e.g., 'TGU SUNTER 008'
```

### 2. **Unit Quantity Conversion**
```php
$unit_quantity = (int) round($quantity); // 3.5 → 4
```

### 3. **Discount Percentage Calculation**
```php
$discount_percentage = ($discount / $line_subtotal) * 100;
```

### 4. **Business Name Truncation**
```php
$business_name = substr($business_name, 0, 200); // Max 200 chars
```

### 5. **SKU Truncation**
```php
$sku = substr($sku, 0, 50); // Max 50 chars
```

---

## ✅ Validation Checklist

Before inserting to RCM:
- [ ] rec_comcode successfully looked up from ms_cabang
- [ ] rec_areacode exists and valid
- [ ] invoice_number generated and unique
- [ ] business_name ≤ 200 characters
- [ ] distributor_stock_keeping_unit ≤ 50 characters
- [ ] unit_quantity is integer (rounded)
- [ ] All monetary values are decimal/numeric
- [ ] Timestamps in correct format (YYYY-MM-DD HH:MM:SS)

---

**Generated:** 3 Februari 2026  
**Sample Data Source:** so_invoice_h.id = 4  
**Status:** ✅ Ready for Implementation
