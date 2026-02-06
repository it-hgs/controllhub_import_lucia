# SO Invoice Approval System - Dual Path Architecture

**Created:** 2026-02-03  
**Version:** 1.0  
**Status:** 🚧 In Design

---

## 📋 Overview

Sistem dual-path untuk processing Sales Order dimana setiap SO akan dikirim ke 2 jalur parallel:

```
                    ┌─────────────────┐
                    │   so_heads      │
                    │   (Staging)     │
                    └────────┬────────┘
                             │
                    ┌────────▼────────┐
                    │   Validasi &    │
                    │   Preparation   │
                    └────────┬────────┘
                             │
              ┏━━━━━━━━━━━━━━┻━━━━━━━━━━━━━━┓
              ▼                              ▼
    ┌─────────────────────┐      ┌──────────────────────┐
    │  PATH 1: ORDERTAKE  │      │  PATH 2: INVOICE     │
    │  (Existing)         │      │  (New)               │
    └─────────────────────┘      └──────────────────────┘
              │                              │
              ▼                              ▼
    ┌─────────────────────┐      ┌──────────────────────┐
    │ TGU_tr_ordertake_   │      │ so_invoice_approvals │
    │ sales_h/d/prod_d    │      │ + items              │
    └─────────────────────┘      └──────────────────────┘
              │                              │
              │                              ▼
              │                    ┌──────────────────────┐
              │                    │ Approval Process     │
              │                    └──────────────────────┘
              │                              │
              │                              ▼
              │                    ┌──────────────────────┐
              │                    │ Invoice Generation   │
              │                    └──────────────────────┘
              │                              │
              └──────────────────────────────▼
                      ┌────────────────────────────┐
                      │  SQL Server Destination    │
                      │  (To be determined)        │
                      └────────────────────────────┘
```

---

## 🎯 Business Requirements

### Path 1: Ordertake (Existing)
- **Purpose:** Order taking & stock management
- **Target:** RCM SQL Server
- **Tables:** 
  - `TGU_tr_ordertake_sales_h` (Header)
  - `TGU_tr_ordertake_sales_d` (Detail per Retailer)
  - `TGU_tr_ordertake_prod_d` (Detail per SKU)
- **Status:** ✅ Already implemented

### Path 2: Invoice Approval (New)
- **Purpose:** Approval workflow + Invoice generation
- **Stages:**
  1. **Validation:** Check retailer, stock, price
  2. **Credit Check:** Validate credit limit & AR
  3. **Approval:** Manual approval by authorized user
  4. **Invoice Generation:** Generate invoice document
  5. **Sync to External:** Send to target SQL Server
- **Status:** 🚧 In design phase

---

## 🗄️ Database Structure

### Table 1: `so_invoice_approvals` (Header)

**Purpose:** Store SO header data for approval & invoice generation

#### Column Groups

##### 1. Reference & Tracking
| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint PK | Auto increment |
| `so_head_id` | bigint FK | Reference to so_heads |
| `so_number` | varchar(100) | SO number from CSV |
| `import_batch` | varchar(50) | Batch identifier |
| `so_date` | date | SO date |
| `user_id` | bigint FK | User who created |

##### 2. Retailer & Customer Info
| Column | Type | Description |
|--------|------|-------------|
| `retailer_code` | varchar(100) | Retailer code |
| `business_name` | varchar(255) | Retailer business name |
| `customer_address` | varchar(500) | Full address |
| `customer_city` | varchar(100) | City |
| `customer_phone` | varchar(50) | Phone number |
| `store_type` | varchar(50) | Cash/Credit |
| `payment_method` | varchar(20) | '0'=Cash, '1'=Credit |
| `is_special_retailer` | boolean | Special retailer flag |

##### 3. Sales Rep & Area
| Column | Type | Description |
|--------|------|-------------|
| `sr_code` | varchar(100) | Sales rep code |
| `sr_name` | varchar(255) | Sales rep name |
| `rec_areacode` | varchar(50) | Area code |
| `branch` | varchar(100) | Branch |
| `cat1` | varchar(20) | Category 1 (RT/MT) |
| `cat2` | varchar(20) | Category 2 |

##### 4. Order Summary (Header Level)
| Column | Type | Description |
|--------|------|-------------|
| `total_items` | integer | Jumlah line items/SKU |
| `total_quantity` | integer | Total qty semua SKU |
| `total_order_amt` | decimal(18,3) | Total nilai order |
| `total_discount` | decimal(18,3) | Total diskon |
| `subtotal` | decimal(18,3) | Subtotal after discount |
| `tax_amount` | decimal(18,3) | PPN 11% |
| `grand_total` | decimal(18,3) | Grand total |

##### 5. Unit Bisnis & Stock
| Column | Type | Description |
|--------|------|-------------|
| `preferred_unit_bisnis` | varchar(50) | Heinz, Multi, Trading |
| `is_stock_available` | boolean | All items in stock? |

##### 6. Financial Validation
| Column | Type | Description |
|--------|------|-------------|
| `credit_limit` | decimal(18,3) | From master toko |
| `current_ar` | decimal(18,3) | Outstanding AR |
| `available_limit` | decimal(18,3) | Remaining limit |
| `over_limit_amount` | decimal(18,3) | Amount over limit |
| `over_limit_percentage` | decimal(10,2) | % over limit |
| `is_over_credit_limit` | boolean | Over limit flag |

##### 7. Approval Workflow
| Column | Type | Description |
|--------|------|-------------|
| `approval_status` | varchar(30) | PENDING, CHECKING, APPROVED, REJECTED, BLOCKED |
| `checked_by` | bigint FK | User validasi |
| `checked_at` | timestamp | Waktu validasi |
| `checking_notes` | text | Catatan validasi |
| `approved_by` | bigint FK | User approval |
| `approved_at` | timestamp | Waktu approval |
| `approval_notes` | text | Catatan approval |
| `rejected_by` | bigint FK | User rejection |
| `rejected_at` | timestamp | Waktu rejection |
| `rejection_reason` | text | Alasan reject |

##### 8. Invoice Generation
| Column | Type | Description |
|--------|------|-------------|
| `invoice_status` | varchar(30) | NOT_GENERATED, GENERATING, GENERATED, SENT, FAILED |
| `invoice_number` | varchar(100) | Generated invoice number (unique) |
| `invoice_generated_at` | timestamp | Generation time |
| `invoice_generated_by` | bigint FK | User who generated |
| `invoice_date` | date | Invoice date |
| `due_date` | date | Jatuh tempo |
| `payment_terms_days` | integer | Tenor (14, 30, 45 days) |

##### 9. Sync to External SQL Server
| Column | Type | Description |
|--------|------|-------------|
| `sync_status` | varchar(30) | NOT_SYNCED, SYNCING, SYNCED, FAILED |
| `external_server` | varchar(50) | Target SQL Server |
| `external_table` | varchar(100) | Target table name |
| `external_reference` | varchar(100) | Reference ID |
| `synced_at` | timestamp | Sync time |
| `sync_message` | text | Sync result message |
| `sync_attempts` | integer | Retry count |
| `last_sync_attempt` | timestamp | Last attempt time |

##### 10. Validation Flags
| Column | Type | Description |
|--------|------|-------------|
| `is_retailer_valid` | boolean | Retailer exists? |
| `is_business_name_valid` | boolean | Name matches? |
| `is_sku_valid` | boolean | All SKUs valid? |
| `is_price_valid` | boolean | Prices correct? |
| `validation_messages` | text | Validation errors |

##### 11. Priority & Urgency
| Column | Type | Description |
|--------|------|-------------|
| `priority` | varchar(20) | NORMAL, HIGH, URGENT |
| `is_urgent` | boolean | Urgent flag |
| `urgent_reason` | text | Why urgent? |

##### 12. Additional Info
| Column | Type | Description |
|--------|------|-------------|
| `remarks` | text | General notes |
| `metadata` | json | Extra data in JSON |
| `deleted_at` | timestamp | Soft delete |
| `created_at` | timestamp | Created time |
| `updated_at` | timestamp | Updated time |

#### Indexes
```sql
-- Primary & Foreign Keys
PRIMARY KEY (id)
FOREIGN KEY (so_head_id) → so_heads(id)
FOREIGN KEY (user_id) → users(id)
FOREIGN KEY (checked_by) → users(id)
FOREIGN KEY (approved_by) → users(id)
FOREIGN KEY (rejected_by) → users(id)
FOREIGN KEY (invoice_generated_by) → users(id)

-- Business Indexes
INDEX (so_number)
INDEX (import_batch)
INDEX (so_date)
INDEX (retailer_code)
INDEX (sr_code)
INDEX (rec_areacode)
INDEX (approval_status)
INDEX (invoice_status)
INDEX (sync_status)
INDEX (approved_at)
INDEX (invoice_generated_at)

-- Composite Indexes
INDEX (approval_status, invoice_status)
INDEX (sync_status, created_at)
INDEX (retailer_code, so_date)

-- Unique Constraints
UNIQUE (invoice_number)
```

---

### Table 2: `so_invoice_approval_items` (Detail)

**Purpose:** Store line items (per SKU) for each SO approval

#### Column Groups

##### 1. Reference to Header
| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint PK | Auto increment |
| `so_invoice_approval_id` | bigint FK | Reference to header |
| `so_head_id` | bigint FK | Reference to so_heads |
| `so_number` | varchar(100) | SO number |
| `line_number` | integer | Line sequence |

##### 2. Product Info
| Column | Type | Description |
|--------|------|-------------|
| `principal_stock_keeping_unit` | varchar(100) | SKU code |
| `product_business_group` | varchar(100) | Product group |
| `description` | text | Product description |
| `unit_of_measure` | varchar(20) | PCS, KG, etc |

##### 3. Unit Bisnis & Stock
| Column | Type | Description |
|--------|------|-------------|
| `unit_bisnis` | varchar(50) | Heinz, Multi, Trading |
| `available_stock` | integer | Stock qty available |
| `is_stock_sufficient` | boolean | Enough stock? |

##### 4. Pricing
| Column | Type | Description |
|--------|------|-------------|
| `unit_price` | decimal(18,3) | Price per unit |
| `unit_cost` | decimal(18,3) | HPP per unit |

##### 5. Quantity
| Column | Type | Description |
|--------|------|-------------|
| `order_quantity` | integer | Ordered qty |
| `confirmed_quantity` | integer | Confirmed after stock check |
| `picked_quantity` | integer | Picked qty |
| `delivered_quantity` | integer | Delivered qty |

##### 6. Amounts (Line Level)
| Column | Type | Description |
|--------|------|-------------|
| `line_subtotal` | decimal(18,3) | unit_price × qty |
| `discount_amount` | decimal(18,3) | Discount value |
| `discount_percentage` | decimal(10,2) | Discount % |
| `line_total_after_discount` | decimal(18,3) | After discount |
| `tax_amount` | decimal(18,3) | PPN 11% |
| `line_grand_total` | decimal(18,3) | Final line total |

##### 7. Margin Calculation
| Column | Type | Description |
|--------|------|-------------|
| `margin_amount` | decimal(18,3) | Profit amount |
| `margin_percentage` | decimal(10,2) | Margin % |

##### 8. Validation & Status
| Column | Type | Description |
|--------|------|-------------|
| `is_sku_valid` | boolean | SKU exists? |
| `is_price_valid` | boolean | Price correct? |
| `is_stock_valid` | boolean | Stock available? |
| `item_notes` | text | Notes for this item |

##### 9. Category & Classification
| Column | Type | Description |
|--------|------|-------------|
| `product_category` | varchar(100) | Category |
| `brand` | varchar(100) | Brand name |

##### 10. Standard Columns
| Column | Type | Description |
|--------|------|-------------|
| `created_at` | timestamp | Created time |
| `updated_at` | timestamp | Updated time |

#### Indexes
```sql
-- Primary & Foreign Keys
PRIMARY KEY (id)
FOREIGN KEY (so_invoice_approval_id) → so_invoice_approvals(id) ON DELETE CASCADE
FOREIGN KEY (so_head_id) → so_heads(id)

-- Business Indexes
INDEX (so_number)
INDEX (principal_stock_keeping_unit)
INDEX (unit_bisnis)
INDEX (is_stock_sufficient)

-- Composite Indexes
INDEX (so_invoice_approval_id, line_number)
INDEX (principal_stock_keeping_unit, unit_bisnis)

-- Unique Constraints
UNIQUE (so_invoice_approval_id, principal_stock_keeping_unit)
```

---

## 🔄 Data Flow & Status Workflow

### Status Fields

#### 1. approval_status
```
PENDING     → Initial state, waiting for validation
CHECKING    → Under validation/review
APPROVED    → Approved, ready for invoice
REJECTED    → Rejected by approver
BLOCKED     → Blocked (e.g., AR outstanding)
```

#### 2. invoice_status
```
NOT_GENERATED → No invoice yet
GENERATING    → Invoice generation in progress
GENERATED     → Invoice created successfully
SENT          → Invoice sent to customer/system
FAILED        → Invoice generation failed
```

#### 3. sync_status
```
NOT_SYNCED → Not yet synced to external server
SYNCING    → Sync in progress
SYNCED     → Successfully synced
FAILED     → Sync failed (will retry)
```

### Complete Workflow

```
┌─────────────────────────────────────────────────────┐
│ 1. DATA PREPARATION                                 │
├─────────────────────────────────────────────────────┤
│ • Copy so_heads → so_invoice_approvals              │
│ • Group by SO Number + Retailer                     │
│ • Calculate totals (items, qty, amount)             │
│ • Copy line items → so_invoice_approval_items       │
│                                                       │
│ Status: approval_status = PENDING                    │
│         invoice_status = NOT_GENERATED               │
│         sync_status = NOT_SYNCED                     │
└─────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────┐
│ 2. VALIDATION & CHECKING                            │
├─────────────────────────────────────────────────────┤
│ • Validate retailer (exists in RCM?)                │
│ • Validate SKUs (exists & has stock?)               │
│ • Validate prices (match master?)                   │
│ • Check credit limit & AR                           │
│                                                       │
│ Status: approval_status = CHECKING                   │
│                                                       │
│ If blocked (AR > 0):                                 │
│   approval_status = BLOCKED                          │
│   Stop here until AR cleared                         │
└─────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────┐
│ 3. APPROVAL PROCESS                                 │
├─────────────────────────────────────────────────────┤
│ • Approver reviews the SO                           │
│ • Check all validations passed                      │
│ • Make decision: APPROVE or REJECT                  │
│                                                       │
│ If APPROVED:                                         │
│   approval_status = APPROVED                         │
│   approved_by = user_id                              │
│   approved_at = now()                                │
│                                                       │
│ If REJECTED:                                         │
│   approval_status = REJECTED                         │
│   rejected_by = user_id                              │
│   rejected_at = now()                                │
│   rejection_reason = "reason text"                   │
│   Stop workflow                                      │
└─────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────┐
│ 4. INVOICE GENERATION                               │
├─────────────────────────────────────────────────────┤
│ • Generate invoice number                           │
│ • Create invoice document (PDF/report)              │
│ • Calculate due date (payment_terms_days)           │
│                                                       │
│ Status: invoice_status = GENERATING                  │
│                                                       │
│ Success:                                             │
│   invoice_status = GENERATED                         │
│   invoice_number = "INV-xxx"                         │
│   invoice_date = today                               │
│   due_date = today + payment_terms_days              │
│   invoice_generated_at = now()                       │
│   invoice_generated_by = user_id                     │
│                                                       │
│ Failed:                                              │
│   invoice_status = FAILED                            │
│   validation_messages = "error details"              │
└─────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────┐
│ 5. SYNC TO EXTERNAL SQL SERVER                      │
├─────────────────────────────────────────────────────┤
│ • Connect to external SQL Server                    │
│ • Insert data to target table(s)                    │
│ • Get reference ID from external system             │
│                                                       │
│ Status: sync_status = SYNCING                        │
│         sync_attempts++                              │
│         last_sync_attempt = now()                    │
│                                                       │
│ Success:                                             │
│   sync_status = SYNCED                               │
│   synced_at = now()                                  │
│   external_reference = "EXT-ID"                      │
│   sync_message = "Success"                           │
│                                                       │
│ Failed:                                              │
│   sync_status = FAILED                               │
│   sync_message = "error details"                     │
│   Will retry based on retry policy                   │
└─────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────┐
│ 6. COMPLETE                                         │
├─────────────────────────────────────────────────────┤
│ approval_status = APPROVED                           │
│ invoice_status = GENERATED                           │
│ sync_status = SYNCED                                 │
│                                                       │
│ Ready for further processing in external system      │
└─────────────────────────────────────────────────────┘
```

---

## 💻 Implementation Guide

### Step 1: Run Migrations

```bash
php artisan migrate
```

This will create:
- `so_invoice_approvals` table
- `so_invoice_approval_items` table

### Step 2: Create Models

**File:** `app/Models/SoInvoiceApproval.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SoInvoiceApproval extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'so_head_id', 'so_number', 'import_batch', 'so_date', 'user_id',
        'retailer_code', 'business_name', 'customer_address', 'customer_city', 'customer_phone',
        'store_type', 'payment_method', 'is_special_retailer',
        'sr_code', 'sr_name', 'rec_areacode', 'branch', 'cat1', 'cat2',
        'total_items', 'total_quantity', 'total_order_amt', 'total_discount', 
        'subtotal', 'tax_amount', 'grand_total',
        'preferred_unit_bisnis', 'is_stock_available',
        'credit_limit', 'current_ar', 'available_limit', 'over_limit_amount', 
        'over_limit_percentage', 'is_over_credit_limit',
        'approval_status', 'checked_by', 'checked_at', 'checking_notes',
        'approved_by', 'approved_at', 'approval_notes',
        'rejected_by', 'rejected_at', 'rejection_reason',
        'invoice_status', 'invoice_number', 'invoice_generated_at', 'invoice_generated_by',
        'invoice_date', 'due_date', 'payment_terms_days',
        'sync_status', 'external_server', 'external_table', 'external_reference',
        'synced_at', 'sync_message', 'sync_attempts', 'last_sync_attempt',
        'is_retailer_valid', 'is_business_name_valid', 'is_sku_valid', 'is_price_valid',
        'validation_messages', 'priority', 'is_urgent', 'urgent_reason',
        'remarks', 'metadata',
    ];

    protected $casts = [
        'so_date' => 'date',
        'is_special_retailer' => 'boolean',
        'is_stock_available' => 'boolean',
        'is_over_credit_limit' => 'boolean',
        'is_retailer_valid' => 'boolean',
        'is_business_name_valid' => 'boolean',
        'is_sku_valid' => 'boolean',
        'is_price_valid' => 'boolean',
        'is_urgent' => 'boolean',
        'checked_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'invoice_generated_at' => 'datetime',
        'invoice_date' => 'date',
        'due_date' => 'date',
        'synced_at' => 'datetime',
        'last_sync_attempt' => 'datetime',
        'metadata' => 'array',
    ];

    // Relationships
    public function soHead(): BelongsTo
    {
        return $this->belongsTo(SoHead::class, 'so_head_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function invoiceGenerator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invoice_generated_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SoInvoiceApprovalItem::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('approval_status', 'PENDING');
    }

    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'APPROVED');
    }

    public function scopeRejected($query)
    {
        return $query->where('approval_status', 'REJECTED');
    }

    public function scopeBlocked($query)
    {
        return $query->where('approval_status', 'BLOCKED');
    }

    public function scopeInvoiceGenerated($query)
    {
        return $query->where('invoice_status', 'GENERATED');
    }

    public function scopeSynced($query)
    {
        return $query->where('sync_status', 'SYNCED');
    }

    public function scopeUrgent($query)
    {
        return $query->where('is_urgent', true);
    }
}
```

**File:** `app/Models/SoInvoiceApprovalItem.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoInvoiceApprovalItem extends Model
{
    protected $fillable = [
        'so_invoice_approval_id', 'so_head_id', 'so_number', 'line_number',
        'principal_stock_keeping_unit', 'product_business_group', 'description', 'unit_of_measure',
        'unit_bisnis', 'available_stock', 'is_stock_sufficient',
        'unit_price', 'unit_cost',
        'order_quantity', 'confirmed_quantity', 'picked_quantity', 'delivered_quantity',
        'line_subtotal', 'discount_amount', 'discount_percentage', 'line_total_after_discount',
        'tax_amount', 'line_grand_total',
        'margin_amount', 'margin_percentage',
        'is_sku_valid', 'is_price_valid', 'is_stock_valid', 'item_notes',
        'product_category', 'brand',
    ];

    protected $casts = [
        'is_stock_sufficient' => 'boolean',
        'is_sku_valid' => 'boolean',
        'is_price_valid' => 'boolean',
        'is_stock_valid' => 'boolean',
    ];

    // Relationships
    public function approval(): BelongsTo
    {
        return $this->belongsTo(SoInvoiceApproval::class, 'so_invoice_approval_id');
    }

    public function soHead(): BelongsTo
    {
        return $this->belongsTo(SoHead::class, 'so_head_id');
    }
}
```

---

## 📊 Sample Queries

### Get Pending Approvals
```php
$pendingApprovals = SoInvoiceApproval::pending()
    ->with('items')
    ->orderBy('created_at', 'desc')
    ->get();
```

### Get Urgent Approvals
```php
$urgentApprovals = SoInvoiceApproval::urgent()
    ->where('approval_status', 'PENDING')
    ->get();
```

### Get Approved but Not Yet Invoiced
```php
$readyForInvoice = SoInvoiceApproval::approved()
    ->where('invoice_status', 'NOT_GENERATED')
    ->get();
```

### Get Failed Syncs (for retry)
```php
$failedSyncs = SoInvoiceApproval::where('sync_status', 'FAILED')
    ->where('sync_attempts', '<', 3)
    ->get();
```

---

## 🎯 Next Steps

1. **✅ Database Structure:** Completed
2. **⏳ Create Models:** Need to implement
3. **⏳ Create Service:** SoInvoiceApprovalService for business logic
4. **⏳ Create Filament Resource:** UI for approval management
5. **⏳ Implement Dual-Path Logic:** Modify SO sync to send to both paths
6. **⏳ Invoice Generation:** Implement invoice document generation
7. **⏳ External Sync:** Implement sync to target SQL Server
8. **⏳ Testing:** Test complete workflow

---

## 📚 Related Documentation

- [PAYMENT_METHOD_FEATURE.md](PAYMENT_METHOD_FEATURE.md)
- [SO_APPROVAL_WORKFLOW_FINAL.md](SO_APPROVAL_WORKFLOW_FINAL.md)
- [so_sync_documentation.md](so_sync_documentation.md)
- [DATABASE_TABLES.md](DATABASE_TABLES.md)

---

**End of Documentation**
