# DOME Database Schema Documentation

## Database Connections

| Connection | Type | Host | Purpose |
|------------|------|------|---------|
| `mysql` | MySQL | localhost | Default - staging, cache, sessions |
| `sqlsrv_tgu` | SQL Server | rcm.hgs.co.id | RCM (READ master, WRITE sync) |
| `mysql_hr` | MySQL | (external) | HR Master data |

### Connection Rules

1. **Default connection** → `mysql`
2. **External queries** → `Model::on('sqlsrv_tgu')` atau `DB::connection('sqlsrv_tgu')`
3. **NEVER UPDATE** data di RCM (read + insert only untuk sync)

---

## MySQL Tables (Connection: `mysql`)

### Authentication & Authorization

| Table | Purpose | Key Columns |
|-------|---------|-------------|
| `users` | Akun pengguna | id, name, email, password |
| `sessions` | Session aktif | id, user_id, ip_address, payload |
| `password_reset_tokens` | Reset password | email, token |
| `permissions` | Definisi permission (Spatie) | id, name, guard_name |
| `roles` | Definisi role (Spatie) | id, name, guard_name |
| `model_has_permissions` | Direct permission assignments | permission_id, model_type, model_id |
| `model_has_roles` | Role assignments | role_id, model_type, model_id |
| `role_has_permissions` | Role-permission mapping | permission_id, role_id |
| `activity_log` | Audit trail (Spatie) | log_name, description, subject, causer, properties |

### Sales Invoice Flow

| Table | Purpose | Relationships |
|-------|---------|---------------|
| `sales_invoice_heads` | Invoice headers staging | → users, → sales_invoice_details |
| `sales_invoice_details` | Invoice line items | → sales_invoice_heads (composite FK) |

**Key Columns - sales_invoice_heads:**
```
id, user_id, site_code, invoice_number (unique per user), 
retailer_code, invoice_date, net_value, terms,
is_retailer_valid, is_terms_valid, is_invoice_unique,
upload_status (pending/sent/failed), uploaded_at
```

**Key Columns - sales_invoice_details:**
```
id, user_id, invoice_number, line_number,
distributor_stock_keeping_unit, unit_quantity, net_value,
is_sku_valid
```

### Sales Order Flow

| Table | Purpose | Relationships |
|-------|---------|---------------|
| `vendor_sales_order_h` | Vendor SO headers | → users, → vendor_sales_order_d |
| `vendor_sales_order_d` | Vendor SO details | → vendor_sales_order_h |
| `vendor_sales_order_d_rejected` | Rejected SKUs log | standalone |
| `so_heads` | Legacy SO staging | → users |
| `so_invoice_h` | SO invoice headers | → so_invoice_d |
| `so_invoice_d` | SO invoice details | → so_invoice_h |

**Key Columns - vendor_sales_order_h:**
```
id, user_id, sales_order_number (unique per user),
retailer_code, order_date, terms, net_value,
is_retailer_valid, is_sku_valid, is_stock_valid,
has_gantungan, gantungan_amount,
invoice_status, approval_status, sync_status
```

**Key Columns - vendor_sales_order_d:**
```
id, vendor_sales_order_h_id, line_number,
stock_keeping_unit, unit_quantity, line_net_value,
is_sku_valid, is_stock_available, available_stock,
is_deprecated_sku, replacement_sku
```

### Invoice Processing

| Table | Purpose | Relationships |
|-------|---------|---------------|
| `invoice_staging_h` | Invoice staging untuk approval | → vendor_sales_order_h, → invoice_staging_d |
| `invoice_staging_d` | Staging line items | → invoice_staging_h |
| `invoice_ready_h` | Approved invoices | → invoice_ready_d |
| `invoice_ready_d` | Ready line items | → invoice_ready_h |
| `invoice_compare_h` | Invoice reconciliation | → invoice_compare_d |
| `invoice_compare_d` | Comparison details | → invoice_compare_h |

### Customer Management

| Table | Purpose | Relationships |
|-------|---------|---------------|
| `customers` | Master customer lokal | → customer_sync_logs |
| `customer_imports` | Customer import staging | → users (approved_by, synced_by) |
| `customer_sync_logs` | Customer audit trail | → customers, → customer_imports |
| `customer_health_scores` | RFM analysis | → customers |

**Key Columns - customer_imports:**
```
id, import_batch_id, retailer_code (matching key),
business_name, sales_attribute, latitude, longitude,
address_line1..3, city, state, district,
company_tax_identifier, retailer_tax_identifier,
retailer_exists, changes_detected, original_values,
import_status (pending/validated/approved/rejected/synced),
approved_by, approved_at, synced_by, synced_at
```

### PJP (Permanent Journey Plan)

| Table | Purpose | Relationships |
|-------|---------|---------------|
| `pjp_codes` | Definisi kode PJP | → pjp_assignments |
| `pjp_assignments` | Assignment retailer-PJP | → pjp_codes |

**PJP Code Format:**
- `B11`, `B12`, `B21`, `B22` = Biweekly
- `W1`, `W2`, `W3`, `W4` = Weekly on specific week
- `D` = Daily

### Product & Stock

| Table | Purpose | Relationships |
|-------|---------|---------------|
| `products` | Product master lokal | → stock_summaries |
| `warehouses` | Warehouse definitions | → stock_summaries |
| `stock_summaries` | Stock per product/warehouse | → products, → warehouses |
| `stock_sync_logs` | Stock sync tracking | standalone |
| `sku_replacements` | Deprecated SKU rules | → users |

### Sales Analytics

| Table | Purpose | Relationships |
|-------|---------|---------------|
| `sales_targets` | Sales targets | → users |
| `sales_dashboard_cache` | Dashboard data cache | standalone |
| `sales_dashboard_views` | Dashboard analytics | → users |
| `sales_follow_up_tasks` | Sales follow-up | → users |

### Chat System

| Table | Purpose | Relationships |
|-------|---------|---------------|
| `chat_groups` | Chat group definitions | → users, → chat_group_members |
| `chat_group_members` | Group membership | → chat_groups, → users |
| `chat_messages` | Chat messages | → chat_groups, → users |
| `message_reads` | Read receipts | → chat_messages, → users |

### Documentation System

| Table | Purpose |
|-------|---------|
| `dome_doc_tables` | Table documentation |
| `dome_doc_workflows` | Workflow documentation |
| `dome_doc_forms` | Form documentation |
| `dome_doc_concepts` | Architecture concepts |
| `dome_doc_erds` | ERD diagrams |

### System Tables

| Table | Purpose |
|-------|---------|
| `cache` | Laravel cache storage |
| `cache_locks` | Cache lock management |
| `jobs` | Queue jobs |
| `job_batches` | Job batch tracking |
| `failed_jobs` | Failed queue jobs |
| `imports` | Filament import tracking |
| `exports` | Filament export tracking |
| `failed_import_rows` | Failed import details |
| `notifications` | Laravel notifications |

---

## SQL Server Tables (Connection: `sqlsrv_tgu`)

### Master Data (READ-ONLY)

| Table | Model | Purpose |
|-------|-------|---------|
| `tgu_ms_retailer` | `Retailer` | Customer/retailer master |
| `tgu_ms_product_Business` | `ProductBusiness` | Product-business mapping |
| `TGU_ms_product_price` | `ProductPrice` | Product pricing per branch |
| `TGU_ms_gudang` | `MsGudang` | Warehouse master |
| `ms_cabang` | `MsCabang` | Branch/area master |

**Key Columns - tgu_ms_retailer:**
```
code (PK, matching key), business_name, sales_attribute (Cash/Credit),
credit_limit, alternate_route (PJP code), address, city, state,
latitude, longitude, company_tax_identifier
```

**Key Columns - tgu_ms_product_Business:**
```
SKU_Business (PK), Business, SKU_Hargajual_pcs
```

### Transaction Tables (WRITE for sync)

| Table | Model | Purpose |
|-------|-------|---------|
| `tgu_tr_invoice_h_import` | `SqlServerSalesInvoiceHead` | Invoice header imports |
| `tgu_tr_invoice_d_import` | `SqlServerSalesInvoiceDetail` | Invoice detail imports |
| `TGU_tr_ordertake_sales_h` | `OrdertakeSalesH` | Sales order headers |
| `TGU_tr_ordertake_sales_d` | `OrdertakeSalesD` | Sales order details |
| `TGU_tr_ordertake_prod_d` | `OrdertakeProdD` | Product order details |
| `tr_inv_draft_main` | `TrInvDraftMain` | Invoice draft tracking |
| `dome_lucia_import_draft_h` | `DomeLuciaImportDraftH` | Lucia SO header staging ⭐ NEW |
| `dome_lucia_import_draft_d` | `DomeLuciaImportDraftD` | Lucia SO detail staging ⭐ NEW |

**Key Columns - TGU_tr_ordertake_sales_h:**
```
order_code_h (PK, format: {area}-TOr-{YYYYMM}-{XXXX}),
so_number, so_date, order_total_call, import_batch,
rec_areacode, rec_comcode
```

**Key Columns - TGU_tr_ordertake_sales_d:**
```
order_code_d (PK, format: TransOrder-{area}-{YYMMDD}-{head}-{seq}),
order_code_h (FK), order_outlet_code, order_business_unit,
order_payment_method (0=Cash, 12=Credit)
```

**Key Columns - TGU_tr_ordertake_prod_d:**
```
order_code_h (FK), order_code_d (FK),
order_prod_code (SKU), order_qty_pcs, order_price,
discount_percent, ppn_value (11%),
order_total_value_after_disc_ppn
```

**Key Columns - dome_lucia_import_draft_h:** ⭐ NEW
```
id (PK, IDENTITY), so_number, order_date, retailer_code,
retailer_name, business_unit, address, payment_method,
salesman_code, salesman_name, net_value, status,
import_batch (batch identifier), source_filename, source_folder,
imported_at, synced_at, created_at, updated_at
```

**Key Columns - dome_lucia_import_draft_d:** ⭐ NEW
```
id (PK, IDENTITY), draft_h_id (FK → dome_lucia_import_draft_h),
line_number, sku_code, product_name, unit_quantity,
unit_price, discount, ppn_value, line_net_value,
is_valid, validation_notes, created_at, updated_at
```

→ **Workflow:** [SO Import Flow](../admin/workflows/so-import.md#option-b-sql-server-direct-lucia-draft--new)

### Dispatch & Delivery (READ-ONLY)

| Table | Model | Records | Purpose |
|-------|-------|---------|---------|
| `TGU_dispatch_main` | `DispatchMain` | ~67K | Trip assignments |
| `TGU_dispatch_h` | `DispatchH` | ~576K | Invoice per trip |
| `TGU_dispatch_d` | `DispatchD` | ~5.9M | Product details |
| `TGU_tr_invoice_h_driver` | `InvoiceDriverH` | ~105K | Driver handover headers |
| `TGU_tr_invoice_d_driver` | `InvoiceDriverD` | ~1M | Driver handover details |

### Stock & Inventory (READ-ONLY)

| Table | Model | Purpose |
|-------|-------|---------|
| `TGU_tr_inv_main_mutasi_rack` | `MutasiRak` | Stock mutations per rack |
| `temp_stock_sku` | - | Pre-aggregated stock (for queries) |
| `TGU_tr_inv_out_h` | `SkuHistory` | Stock history |

---

## HR MySQL Tables (Connection: `mysql_hr`)

| Table | Model | Purpose |
|-------|-------|---------|
| `Ms_User_Emp` | `HREmployee` | Employee master data |

**Key Columns:**
```
Email (lookup key), Emp_Name
```

---

## Entity Relationship Diagram

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                              MySQL (dome_import)                            │
└─────────────────────────────────────────────────────────────────────────────┘

                                    users
                                      │
        ┌──────────────┬──────────────┼──────────────┬──────────────┐
        │              │              │              │              │
        ▼              ▼              ▼              ▼              ▼
  sales_invoice   vendor_sales   customer      so_heads      pjp_
    _heads        _order_h       _imports                  assignments
        │              │              │                         │
        ▼              ▼              │                         ▼
  sales_invoice   vendor_sales       │                     pjp_codes
    _details      _order_d           │
                       │              │
                       ▼              ▼
              vendor_sales_order   customer_
                 _d_rejected       sync_logs


┌─────────────────────────────────────────────────────────────────────────────┐
│                          SQL Server (sqlsrv_tgu)                            │
└─────────────────────────────────────────────────────────────────────────────┘

  tgu_ms_retailer ◄──── matching key ────► customer_imports
        │
        │ lookup
        ▼
  tgu_ms_product_Business ◄── validation ── vendor_sales_order_d
        │
        ▼
  TGU_ms_product_price


  ┌─────────────────────────────────────────────────────────────────────────┐
  │                    Lucia Import Flow (SQL Server Direct) ⭐ NEW         │
  └─────────────────────────────────────────────────────────────────────────┘

  dome_lucia_import_draft_h ◄──── CSV Import ──── Lucia CSV
        │
        │ 1:N
        ▼
  dome_lucia_import_draft_d
        │
        │ sync after validation
        ▼
  TGU_tr_ordertake_sales_h/d/prod_d


  TGU_tr_ordertake_sales_h ◄──── sync ──── vendor_sales_order_h
        │
        ▼
  TGU_tr_ordertake_sales_d
        │
        ▼
  TGU_tr_ordertake_prod_d


  tgu_tr_invoice_h_import ◄──── sync ──── sales_invoice_heads
        │
        ▼
  tgu_tr_invoice_d_import ◄──── sync ──── sales_invoice_details
```

---

## Data Flow Summary

### 1. Direct Invoice Flow

```
CSV → sales_invoice_heads/details (MySQL)
    → validate flags
    → sync to tgu_tr_invoice_h/d_import (SQL Server)
```

### 2. Vendor SO Flow

```
CSV → vendor_sales_order_h/d (MySQL)
    → validate (SKU, stock, credit)
    → invoice_staging_h/d (MySQL)
    → approve → invoice_ready_h/d (MySQL)
    → sync to TGU_tr_ordertake_* (SQL Server)
```

### 2b. Vendor SO Flow - Lucia Direct ⭐ NEW

```
CSV → dome_lucia_import_draft_h/d (SQL Server LANGSUNG)
    → validasi (SKU, stock, credit)
    → sync to TGU_tr_ordertake_* (SQL Server)
```

- **Service:** `LuciaDraftImportService`
- **Keuntungan:** Single source (no MySQL staging), metadata tracking
- **Workflow:** [SO Import - Lucia](admin/workflows/so-import.md#option-b-sql-server-direct-lucia-draft--new)

### 3. Customer Flow

```
CSV → customer_imports (MySQL)
    → validate against tgu_ms_retailer
    → approve
    → UPDATE tgu_ms_retailer (SQL Server)
```

### 4. PJP Flow

```
CSV → pjp_assignments (MySQL)
    → sync alternate_route
    → UPDATE tgu_ms_retailer.alternate_route (SQL Server)
```

---

## Area Mapping

| Code | Area | Description |
|------|------|-------------|
| `TGU0008` | Sunter | Jakarta Utara |
| `TGU0011` | Jonggol | Bogor Timur |
| `TGU0012` | Cengkareng | Jakarta Barat |
| `TGU0013` | Permata | Tangerang |

---

## Related Documentation

- [Customer Import Workflow](admin/workflows/customer-import.md)
- [Invoice Import Workflow](admin/workflows/invoice-import.md)
- [SO Import Workflow](admin/workflows/so-import.md) ← includes Lucia Draft
- [Workflow Overview](workflow-overview.md)

---

**Author:** AI Documentation  
**Last Updated:** April 2026
