# WAREHOUSE MODULE PLANNING

> **Module**: Warehouse & Stock Management  
> **Priority**: Foundation Module (Pre-requisite for SO Approval)  
> **Created**: 2026-01-22  
> **Updated**: 2026-01-27  
> **Status**: In Progress ✅

---

## ⚠️ STOCK REFERENCE - CURRENT vs FUTURE

| Aspect | CURRENT (Sementara) | FUTURE (Setelah Closing System) |
|--------|---------------------|--------------------------------|
| **Acuan Stock** | `Stock_akhir` dari record terakhir per rack | Closing Balance + Movements |
| **Source** | RCM: `TGU_tr_inv_main_mutasi_rack.Stock_akhir` | Local: `stock_closing_balances` + recent mutations |
| **Method** | Direct read dari column yang di-update per transaksi | Last Closing + SUM(in-out) since closing |
| **Performance** | 300-700ms per SKU (acceptable) | ~10ms per SKU (optimal) |
| **Status** | ✅ **ACTIVE** | 📋 PLANNED (Section 13) |

**Note**: Setelah Section 13 (Stock Closing System) diimplementasi, acuan stock akan berubah dari direct `Stock_akhir` ke sistem closing balance.

---

## ⚠️ STOCK QUERY METHOD FOR SO APPROVAL

### Query Logic (Reference: SoHeadsTable.php)

```sql
-- Ambil Stock_akhir dari record TERAKHIR per rack per SKU
-- Kemudian SUM semua rack untuk mendapat total stock
SELECT 
    sub.ms_product_business_order_code as sku,
    SUM(sub.Stock_akhir) as total_stock
FROM (
    SELECT
        rack.ms_product_business_order_code,
        rack.ms_rack_code,
        rack.Stock_akhir,
        ROW_NUMBER() OVER (
            PARTITION BY rack.ms_product_business_order_code, rack.ms_rack_code
            ORDER BY rack.rec_dateupdate DESC
        ) AS RN
    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
    WHERE rack.ms_rack_code NOT LIKE '%Transit%'        -- Exclude Transit rack
      AND rack.ms_product_business_order_code IN (...)  -- Filter by SKU
      AND rack.rec_status = '1'
      -- TANPA FILTER unit_bisnis (ambil SEMUA)
) sub
WHERE sub.RN = 1                -- Hanya record terakhir per rack
  AND sub.Stock_akhir > 0       -- Hanya yang ada stock
GROUP BY sub.ms_product_business_order_code
```

### Key Points

| Aspect | Rule |
|--------|------|
| **Stock Column** | `Stock_akhir` (bukan SUM Qty_in - Qty_out) |
| **Record Selection** | Record TERAKHIR per rack (`ROW_NUMBER() ORDER BY rec_dateupdate DESC`) |
| **Transit** | **EXCLUDE** semua rack dengan pattern `%Transit%` |
| **Unit Bisnis** | **TIDAK DIFILTER** - ambil semua unit bisnis |
| **Aggregation** | SUM `Stock_akhir` dari semua rack untuk total per SKU |
| **Positive Only** | Hanya ambil rack dengan `Stock_akhir > 0` |

### Difference from Current SoHeadsTable

| SoHeadsTable (Current) | SO Approval (Planned) |
|------------------------|----------------------|
| Filter by `unit_bisnis` (Heinz/Heinz Project) | ❌ Tanpa filter unit_bisnis |
| 2x query (1 per unit bisnis) | 1x query untuk semua |
| Per area dengan rack prefix | Per area atau all warehouse |

### Performance Notes (Tested 2026-01-23)

| Method | Time | Notes |
|--------|------|-------|
| Single SKU Stock | 300-700ms | Direct SKU filter, acceptable |
| Multiple SKUs | 600-1400ms | Batch query efficient |
| Stock by Area | 300-1000ms | Fast with SKU filter |
| Search (Optimized) | 1500-2500ms | Two-step: search product master first |
| Top Stock (with Area) | 700-2700ms | Need area filter for performance |
| Validate Order | 400-700ms | Batch SKU query |

**Optimization Applied:**
- Search menggunakan two-step approach: query product master dulu, lalu batch stock
- Area filter sangat membantu karena `rec_areacode` adalah bagian dari clustered index
- `WITH (NOLOCK)` untuk menghindari blocking pada read query

---

## IMPLEMENTATION STATUS

| Component | Status | Notes |
|-----------|--------|-------|
| DirectStockQueryService | ✅ Done | Stock_akhir method, Transit excluded |
| Product Name Display | ✅ Done | JOIN dengan tgu_ms_product_Business |
| Area Filter | ✅ Done | Filter stock per area |
| Stock Dashboard UI | ✅ Done | Top stock dengan filter dropdown |
| Stock Search | ✅ Done | Optimized two-step search |
| Stock Validation | ✅ Done | For SO Approval |
| Stock Sync Service | ✅ Done | Sync ke local cache |
| Warehouse Master | ✅ Done | Manual mapping |
| Product Cache | ✅ Done | Sync dari RCM |
| Stock Summary Table | ✅ Done | Periodic sync |
| **Stock Realtime UI** | ✅ Done | Direct query from RCM, Filament-styled |
| **Stock Detail Page** | ✅ Done | Movement history with TRANSIT type |

---

## 1. EXECUTIVE SUMMARY

### Mengapa Perlu Module Warehouse Terpisah?

1. **Performance Issue**: Query stock dari RCM membutuhkan 300-700ms per SKU (5.7 juta records)
2. **Data Tidak Real-Time**: Data RCM sudah sync delay, jadi local summary tidak menambah masalah
3. **Foundation**: SO Approval butuh stock validation yang cepat
4. **Visibility**: Admin perlu dashboard stock tanpa bergantung RCM availability

### Mengapa Perlu Rekap/Summary Table?

| Skenario | Tanpa Summary | Dengan Summary |
|----------|---------------|----------------|
| Check 1 SKU | ~330ms | <10ms |
| Check 10 SKU | ~3 detik | <20ms |
| Stock Dashboard | ~1 detik | <50ms |
| SO Approval | Lambat | Cepat |

**Kesimpulan**: ✅ PERLU summary table lokal yang di-sync dari RCM

---

## 2. DATA ANALYSIS

### 2.1 Performance Metrics

```
Source: RCM SQL Server (sqlsrv_tgu)
Table: TGU_tr_inv_main_mutasi_rack
Total Records: 5,761,268

Query Performance:
- Full aggregation: ~1000ms
- Single SKU lookup: ~330ms
- Multi SKU (5 items): ~500ms
- With product JOIN: ~1700ms
```

### 2.2 Data Volume

| Metric | Count |
|--------|-------|
| Unique SKUs | 4,990 |
| Unique Warehouses | 22 (7 main) |
| SKU-Warehouse Combinations | 7,540 |
| With Positive Stock | 5,161 |
| Active Products | 10,364 |

### 2.3 Warehouse List (dari rec_comcode)

| Warehouse | Transactions | Total Stock |
|-----------|-------------|-------------|
| TGU CIRACAS | 2,434,075 | 7,628,108 |
| TGU BANDUNG007-BUKALAPAK | 1,575,659 | 2,314,555 |
| TGU BANDUNG-BUKALAPAK | 1,104,358 | 523,386 |
| TGU SUNTER 008 | 446,214 | 835,275 |
| TGU SUNTER | 134,231 | 5,734,248 |
| TGU JONGGOL | 51,407 | 1,483,947 |
| TGU BANDUNG AGRIAKU | 14,130 | 269,411 |

**⚠️ Issues**:
- Beberapa warehouse code memiliki variasi (TGU SUNTER, TGU SUNTER 008, TGU SUNTER-)
- Ada typo (TGU BANDNUNG-BUKALAPAK)
- Warehouse master (TGU_ms_gudang) tidak match dengan rec_comcode

### 2.4 Warehouse Master Table

```
Table: TGU_ms_gudang
Columns: Gudang_code, Gudang_desc, Gudang_business
Records: 13 active
Issue: Data hanya berisi "system" - tidak useful
```

---

## 3. ARCHITECTURE DESIGN

### 3.1 Overview

```
┌────────────────────────────────────────────────────────────────────────┐
│                         WAREHOUSE MODULE                                │
├────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  ┌─────────────┐    ┌─────────────┐    ┌─────────────┐                │
│  │  Warehouse  │    │   Product   │    │    Stock    │                │
│  │   Master    │    │   Master    │    │   Summary   │                │
│  └─────────────┘    └─────────────┘    └─────────────┘                │
│         │                 │                   │                        │
│         └─────────────────┼───────────────────┘                        │
│                           │                                             │
│                    ┌──────▼──────┐                                     │
│                    │    Sync     │                                     │
│                    │   Service   │                                     │
│                    └──────┬──────┘                                     │
│                           │                                             │
│                    ┌──────▼──────┐                                     │
│                    │  RCM (SQL   │                                     │
│                    │   Server)   │                                     │
│                    └─────────────┘                                     │
│                                                                         │
└────────────────────────────────────────────────────────────────────────┘
```

### 3.2 Data Flow

```
RCM SQL Server
      │
      │ (Scheduled Sync)
      ▼
┌─────────────────────┐
│  Sync Service       │
│  - StockSyncCommand │
│  - ProductSync      │
│  - WarehouseSync    │
└─────────┬───────────┘
          │
          ▼
┌─────────────────────┐
│  Local MySQL        │
│  - stock_summaries  │
│  - warehouses       │
│  - products (cache) │
└─────────┬───────────┘
          │
          ▼
┌─────────────────────┐
│  Filament Pages     │
│  - Stock Dashboard  │
│  - Product List     │
│  - Warehouse List   │
└─────────────────────┘
```

---

## 4. DATABASE SCHEMA

### 4.1 Table: `warehouses`

Master data gudang yang di-maintain manual (mapping dari RCM).

```sql
CREATE TABLE warehouses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Identifiers
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    
    -- Mapping ke RCM (bisa multiple rec_comcode per warehouse)
    rcm_codes JSON COMMENT 'Array of rec_comcode values from RCM',
    
    -- Details
    type ENUM('main', 'transit', 'return') DEFAULT 'main',
    address TEXT,
    city VARCHAR(100),
    
    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_code (code),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Initial Data**:
```sql
INSERT INTO warehouses (code, name, rcm_codes, type, city) VALUES
('TGU-CIRACAS', 'TGU Ciracas', '["TGU CIRACAS", "TGU CIRACAS-"]', 'main', 'Jakarta'),
('TGU-SUNTER', 'TGU Sunter', '["TGU SUNTER", "TGU SUNTER 008", "TGU SUNTER-", "TGU SUNTER 008-", "TGU SUNTER_"]', 'main', 'Jakarta'),
('TGU-BANDUNG', 'TGU Bandung Bukalapak', '["TGU BANDUNG-BUKALAPAK", "TGU BANDUNG007-BUKALAPAK", "TGU BANDNUNG-BUKALAPAK", "TGU BANDUNG007-BUKALAPAK-"]', 'main', 'Bandung'),
('TGU-JONGGOL', 'TGU Jonggol', '["TGU JONGGOL", "TGU JONGGOL-"]', 'main', 'Bogor'),
('TGU-AGRIAKU', 'TGU Bandung Agriaku', '["TGU BANDUNG AGRIAKU"]', 'main', 'Bandung'),
('TGU-TANGERANG', 'TGU Tangerang', '["TGU TANGERANG"]', 'main', 'Tangerang');
```

### 4.2 Table: `products`

Cache product master dari RCM.

```sql
CREATE TABLE products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Identifiers (from RCM)
    sku_code VARCHAR(50) NOT NULL UNIQUE,
    sku_description VARCHAR(255),
    
    -- Pricing
    price_pcs DECIMAL(15, 2) DEFAULT 0,
    price_ctn DECIMAL(15, 2) DEFAULT 0,
    
    -- Unit Info
    pcs_per_ctn INT DEFAULT 1,
    
    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    
    -- Sync tracking
    last_sync_at TIMESTAMP NULL,
    rcm_rec_status VARCHAR(10),
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_sku (sku_code),
    INDEX idx_active (is_active),
    INDEX idx_sync (last_sync_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 4.3 Table: `stock_summaries`

Rekap stock per SKU per warehouse.

```sql
CREATE TABLE stock_summaries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- References
    product_id BIGINT UNSIGNED NOT NULL,
    warehouse_id BIGINT UNSIGNED NOT NULL,
    
    -- Denormalized for quick access
    product_code VARCHAR(50) NOT NULL,
    warehouse_code VARCHAR(50) NOT NULL,
    
    -- Stock values
    current_stock DECIMAL(15, 2) DEFAULT 0 COMMENT 'Dari RCM: SUM(Qty_in - Qty_out)',
    reserved_stock DECIMAL(15, 2) DEFAULT 0 COMMENT 'Pending SO yang belum approved',
    available_stock DECIMAL(15, 2) GENERATED ALWAYS AS (current_stock - reserved_stock) STORED,
    
    -- Alerts
    min_stock_level DECIMAL(15, 2) DEFAULT 0,
    is_low_stock BOOLEAN GENERATED ALWAYS AS (available_stock < min_stock_level) STORED,
    
    -- Expiry tracking (optional)
    qty_expired DECIMAL(15, 2) DEFAULT 0,
    qty_expiring_soon DECIMAL(15, 2) DEFAULT 0 COMMENT 'Expiring in 3 months',
    
    -- Sync info
    last_sync_at TIMESTAMP NULL,
    sync_source VARCHAR(50) DEFAULT 'rcm',
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign keys
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE CASCADE,
    
    -- Unique constraint
    UNIQUE KEY uk_product_warehouse (product_id, warehouse_id),
    
    -- Indexes for common queries
    INDEX idx_product_code (product_code),
    INDEX idx_warehouse_code (warehouse_code),
    INDEX idx_available_stock (available_stock),
    INDEX idx_low_stock (is_low_stock),
    INDEX idx_last_sync (last_sync_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 4.4 Table: `stock_sync_logs`

Log setiap sync operation.

```sql
CREATE TABLE stock_sync_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Sync details
    sync_type ENUM('full', 'incremental', 'manual') NOT NULL,
    status ENUM('started', 'completed', 'failed') NOT NULL,
    
    -- Stats
    records_fetched INT DEFAULT 0,
    records_updated INT DEFAULT 0,
    records_created INT DEFAULT 0,
    
    -- Timing
    started_at TIMESTAMP NOT NULL,
    completed_at TIMESTAMP NULL,
    duration_seconds INT GENERATED ALWAYS AS (TIMESTAMPDIFF(SECOND, started_at, completed_at)) STORED,
    
    -- Error tracking
    error_message TEXT,
    
    -- Who triggered
    triggered_by VARCHAR(100) COMMENT 'scheduler, manual, user_id',
    
    INDEX idx_status (status),
    INDEX idx_started (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 5. SYNC STRATEGY

### 5.1 Sync Types

| Type | Frequency | Scope | Use Case |
|------|-----------|-------|----------|
| Full Sync | Daily 00:00 | All data | Ensure consistency |
| Incremental | Every 15 min | Changed data | Keep fresh |
| Manual | On demand | Selected | Admin trigger |

### 5.2 Full Sync Algorithm

```php
// 1. Fetch all stock from RCM
$rcmStock = DB::connection('sqlsrv_tgu')
    ->select("
        SELECT 
            ms_product_code,
            rec_comcode,
            SUM(Qty_in - Qty_out) as stock,
            SUM(CASE WHEN exp_date_in < GETDATE() THEN Qty_in - Qty_out ELSE 0 END) as expired,
            SUM(CASE WHEN exp_date_in BETWEEN GETDATE() AND DATEADD(month, 3, GETDATE()) 
                THEN Qty_in - Qty_out ELSE 0 END) as expiring_soon
        FROM TGU_tr_inv_main_mutasi_rack
        WHERE rec_status = '1'
        GROUP BY ms_product_code, rec_comcode
    ");

// 2. Map warehouse codes to local warehouse_id
// 3. Upsert into stock_summaries
// 4. Log sync operation
```

### 5.3 Incremental Sync (Future Enhancement)

Jika RCM memiliki `rec_dateupdate`:
```sql
WHERE rec_dateupdate > @lastSyncTime
```

Saat ini RCM tidak tracking ini secara reliable, jadi gunakan full sync.

---

## 6. MODULE COMPONENTS

### 6.1 Directory Structure

```
app/
├── Filament/
│   └── Resources/
│       ├── WarehouseResource.php
│       ├── ProductResource.php
│       └── StockSummaryResource.php
│   └── Pages/
│       └── StockDashboard.php
│   └── Widgets/
│       ├── StockOverviewWidget.php
│       ├── LowStockAlertWidget.php
│       └── ExpiringStockWidget.php
├── Models/
│   ├── Warehouse.php
│   ├── Product.php
│   ├── StockSummary.php
│   └── StockSyncLog.php
├── Services/
│   └── StockSyncService.php
└── Console/
    └── Commands/
        └── SyncStockCommand.php

database/
└── migrations/
    ├── 2026_01_22_000001_create_warehouses_table.php
    ├── 2026_01_22_000002_create_products_table.php
    ├── 2026_01_22_000003_create_stock_summaries_table.php
    └── 2026_01_22_000004_create_stock_sync_logs_table.php
```

### 6.2 Filament Pages

#### 6.2.1 Stock Dashboard

- Overview widgets:
  - Total Stock Value
  - Products Count
  - Low Stock Alerts
  - Expiring Stock Alerts
- Stock per Warehouse chart
- Recent Sync Status

#### 6.2.2 Stock Summary Resource

- Table with filters:
  - Warehouse
  - Product
  - Low stock only
  - Has expiring stock
- Columns:
  - Product Code
  - Product Name
  - Warehouse
  - Current Stock
  - Reserved Stock
  - Available Stock
  - Status (OK/Low/Critical)
- Actions:
  - View detail
  - Set minimum stock level

#### 6.2.3 Warehouse Resource

- CRUD for warehouse master
- Mapping RCM codes
- Stock total per warehouse

#### 6.2.4 Product Resource

- View cached product data
- Manual sync trigger
- Link to stock summary

---

## 7. IMPLEMENTATION PHASES

### Phase 1: Foundation (Week 1) ✅ COMPLETED
- [x] Analysis complete
- [x] Create migrations
- [x] Create models
- [x] Create seed data for warehouses
- [x] Run migrations & seed

### Phase 2: Sync Service (Week 1-2) ✅ COMPLETED
- [x] Create StockSyncService
- [x] Create SyncStockCommand
- [x] Test full sync
- [x] First sync: 9,981 products, 7,886 stock records

### Phase 3: Filament UI (Week 2) ✅ COMPLETED
- [x] Create WarehouseResource
- [x] Create StockSummaryResource
- [x] Create StockDashboard page
- [x] Create sync-info component

### Phase 4: Integration (Week 2-3)
- [ ] Schedule sync (every 15 minutes)
- [ ] Add stock lookup API for SO Approval
- [ ] Testing

---

## 7.1 ACTUAL PERFORMANCE RESULTS

After implementation, here are the actual performance results:

```
=== SYNC RESULTS ===
Products synced: 9,981
Stock summaries: 7,886
Warehouses: 8

=== PERFORMANCE COMPARISON ===
Single SKU lookup (SKU 150132):
  Local MySQL: 0.53ms
  RCM SQL Server: 232.35ms
  Speedup: 438.4x faster

Multi SKU lookup (10 SKUs):
  Local MySQL: 1.14ms
  RCM SQL Server: 713.09ms
  Speedup: 625.5x faster
```

**Conclusion**: Local summary table provides **400-600x performance improvement**

---

## 8. API FOR SO APPROVAL

Setelah module selesai, SO Approval dapat menggunakan:

```php
// Check single SKU availability
$stock = StockSummary::where('product_code', $sku)
    ->where('warehouse_code', $warehouse)
    ->first();

$available = $stock?->available_stock ?? 0;

// Check multiple SKUs
$stocks = StockSummary::whereIn('product_code', $skus)
    ->where('warehouse_code', $warehouse)
    ->get()
    ->keyBy('product_code');

// Reserve stock for pending SO
StockSummary::where('product_code', $sku)
    ->where('warehouse_code', $warehouse)
    ->increment('reserved_stock', $qty);

// Release reserved stock (if SO rejected)
StockSummary::where('product_code', $sku)
    ->where('warehouse_code', $warehouse)
    ->decrement('reserved_stock', $qty);
```

---

## 9. ESTIMATED PERFORMANCE

### Before (Direct RCM Query)
- Stock dashboard: ~1000ms
- Single SKU check: ~330ms
- 10 SKU validation: ~3000ms

### After Implementation
| Operation | Direct Query (RCM) | Local Cache |
|-----------|-------------------|-------------|
| Get available areas | ~600ms | N/A |
| Top stock (all areas) | ~3.5 detik | ~50ms |
| Top stock (filter area) | ~1.5 detik | ~20ms |
| Search stock | ~1 detik | ~10ms |
| Single SKU check | ~330ms | ~5ms |

**Improvement**: 50-100x faster dengan local cache

---

## 10. RISKS & MITIGATIONS

| Risk | Impact | Mitigation |
|------|--------|------------|
| Data delay 15-30 min | SO approved with stale stock | Show last sync time in approval UI |
| RCM unavailable | Cannot sync | Keep last sync data, show warning |
| Warehouse code mismatch | Wrong mapping | Manual mapping table |
| Sync failure | Stale data | Alert on sync failure, retry |

---

## 11. DECISION LOG

| Date | Decision | Reason |
|------|----------|--------|
| 2026-01-22 | Use `ms_product_business_order_code` for SKU | Format lebih bersih tanpa suffix |
| 2026-01-22 | Add area filter | Mempercepat query & memudahkan pencarian |
| 2026-01-22 | JOIN dengan `tgu_ms_product_Business` | Menampilkan nama produk & principal |
| 2026-01-22 | Use local summary table | Query RCM too slow (330ms/SKU) |
| 2026-01-22 | Map warehouse codes manually | RCM master data incomplete |
| 2026-01-22 | Full sync daily, incremental 15min | Balance freshness vs load |
| 2026-01-22 | Include reserved_stock column | Support pending SO tracking |
| 2026-01-22 | **Stock Reference: `Stock_akhir`** | Stock_akhir di-update per transaksi, lebih akurat daripada SUM(in-out) |
| 2026-01-22 | **Exclude Transit rack** | Transit adalah temporary holding, bukan stock tersedia |
| 2026-01-22 | **Tanpa filter unit_bisnis** | Ambil semua stock dari semua unit bisnis |
| 2026-01-22 | **ROW_NUMBER untuk record terakhir** | Ambil Stock_akhir dari record terbaru per rack |
| 2026-01-22 | **FUTURE: Closing Balance System** | Setelah Section 13 selesai, pindah ke closing + movements |

---

## NEXT STEPS

1. **Review & Approve** planning document ini
2. **Create Migrations** untuk 4 tabel
3. **Create Models** dengan relationships
4. **Create Seed** untuk warehouse mapping
5. **Create Sync Service** untuk sync dari RCM
6. **Create Filament Pages** untuk UI

---

## 12. FUTURE PLANNING - ADJUSTMENT MODULE

> **Status**: 📋 PLANNED  
> **Priority**: High (untuk compliance & audit trail)

### 12.1 Background

Saat ini di RCM, adjustment stock dilakukan dengan **direct update ke Stock_akhir**, bukan melalui transaksi. Ini menyebabkan:
- ❌ Tidak ada audit trail lengkap
- ❌ Sulit tracking siapa yang adjust, kapan, dan alasannya
- ❌ Tidak compliance dengan standar inventory management

### 12.2 Proposed Solution: Transaction-Based Adjustment

**BEST PRACTICE**: Setiap perubahan stock harus melalui transaksi (INSERT), bukan direct UPDATE.

```
Current (Bad):
Stock_akhir = 100 → UPDATE Stock_akhir = 80

Proposed (Good):  
Stock_akhir = 100 → INSERT adjustment_transaction (Qty_out = 20)
                  → Stock_akhir otomatis menjadi 80
```

### 12.3 Adjustment Types

| Type Code | Deskripsi | Effect |
|-----------|-----------|--------|
| `ADJ_OPNAME_PLUS` | Stock opname - lebih | Qty_in |
| `ADJ_OPNAME_MINUS` | Stock opname - kurang | Qty_out |
| `ADJ_SHRINKAGE` | Kehilangan/rusak | Qty_out |
| `ADJ_CORRECTION` | Koreksi sistem | In/Out |
| `ADJ_EXPIRED` | Barang expired | Qty_out |
| `ADJ_TRANSFER` | Pindah rack | Out+In |

### 12.4 Required Fields for Adjustment Transaction

| Field | Type | Description | Required |
|-------|------|-------------|----------|
| `adjustment_id` | VARCHAR(50) | ID unik (ADJ-2026-001234) | ✅ |
| `adjustment_date` | DATETIME | Tanggal adjustment | ✅ |
| `sku` | VARCHAR(50) | Kode produk | ✅ |
| `rack_code` | VARCHAR(100) | Kode rack | ✅ |
| `adjustment_type` | VARCHAR(50) | Tipe adjustment | ✅ |
| `system_stock` | DECIMAL | Stock di sistem | ✅ |
| `physical_stock` | DECIMAL | Stock aktual (count) | ✅ |
| `variance` | DECIMAL | Selisih | ✅ |
| `qty_in` | DECIMAL | Quantity masuk | ✅ |
| `qty_out` | DECIMAL | Quantity keluar | ✅ |
| `reason` | VARCHAR(500) | Alasan adjustment | ✅ |
| `reference_doc` | VARCHAR(100) | Nomor dokumen fisik | ❌ |
| `created_by` | VARCHAR(100) | User yang buat | ✅ |
| `approved_by` | VARCHAR(100) | Approver | ❌ |
| `approved_at` | DATETIME | Waktu approval | ❌ |
| `attachment` | VARCHAR(500) | Path foto/dokumen bukti | ❌ |

### 12.5 Workflow

```
┌──────────────────┐     ┌──────────────────┐     ┌──────────────────┐
│   STOCK OPNAME   │     │  CREATE          │     │   APPROVAL       │
│   (Physical      │────▶│  ADJUSTMENT      │────▶│   (if needed)    │
│    Count)        │     │  TRANSACTION     │     │                  │
└──────────────────┘     └──────────────────┘     └──────────────────┘
                                                           │
                                                           ▼
┌──────────────────┐     ┌──────────────────┐     ┌──────────────────┐
│   STOCK          │     │  AUTO UPDATE     │     │  POST TO         │
│   UPDATED        │◀────│  Stock_akhir     │◀────│  MUTATION TABLE  │
│                  │     │                  │     │                  │
└──────────────────┘     └──────────────────┘     └──────────────────┘
```

### 12.6 Business Rules

1. **Approval Threshold**: Adjustment > X unit → perlu approval manager
2. **Mandatory Reason**: Wajib isi alasan untuk setiap adjustment
3. **Photo Evidence**: Optional upload foto bukti (untuk shrinkage)
4. **Daily Limit**: Batas adjustment per user per hari (fraud prevention)
5. **Audit Report**: Generate monthly adjustment report

### 12.7 Compliance Benefits

| Standard | Requirement | Solution |
|----------|-------------|----------|
| **SOX Compliance** | Transaction log untuk setiap perubahan | ✅ Full audit trail |
| **GAAP/IFRS** | Documented & auditable | ✅ Reason + Approver |
| **ISO 9001** | Traceability | ✅ Complete tracking |
| **Internal Audit** | Accountability | ✅ User + Timestamp |

### 12.8 Implementation Tasks

- [ ] Design adjustment_transactions table schema
- [ ] Create Filament form for adjustment entry
- [ ] Implement approval workflow (if needed)
- [ ] Create adjustment report page
- [ ] Add variance alert for large adjustments
- [ ] Integrate with RCM mutation table
- [ ] Create stock opname module

### 12.9 Timeline Estimate

| Phase | Task | Duration |
|-------|------|----------|
| 1 | Database schema & migration | 1 day |
| 2 | Backend service & validation | 2 days |
| 3 | Filament UI (form & list) | 2 days |
| 4 | Approval workflow | 1 day |
| 5 | Reports & dashboard | 1 day |
| **Total** | | **7 days** |

---

## 13. FUTURE PLANNING - STOCK CLOSING & OPENING BALANCE SYSTEM

> **Status**: 📋 PLANNED  
> **Priority**: High (untuk performance & scalability)  
> **Dependency**: Section 12 (Adjustment Module)

### 13.1 Background & Problem

**Current State di RCM:**
```
Stock saat ini = Stock_akhir dari record terakhir (yang di-update setiap transaksi)
```

**Problem dengan Query dari Awal:**
```sql
-- Query SEMUA transaksi dari awal (5.7 juta records!)
SELECT SUM(Qty_in) - SUM(Qty_out) as stock
FROM mutations WHERE sku = '150132'
-- Semakin lama semakin LAMBAT!
```

**Best Practice Solution:**
```sql
-- Query hanya dari closing terakhir + transaksi setelahnya
Current Stock = Last Closing Balance + Movements Since Closing
-- Konstan, tidak terpengaruh jumlah history!
```

### 13.2 Concept: Periodic Inventory Closing

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                         PERIODIC CLOSING CONCEPT                             │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                              │
│  Period 1              Period 2              Period 3 (Current)             │
│  Jan 2026              Feb 2026              Mar 2026                       │
│  ────────────────────  ────────────────────  ────────────────────           │
│                                                                              │
│  [Transactions]        [Transactions]        [Transactions]                 │
│       │                     │                     │                         │
│       ▼                     ▼                     ▼                         │
│  ┌─────────┐           ┌─────────┐           ┌─────────┐                   │
│  │ CLOSING │           │ CLOSING │           │ Current │                   │
│  │ Balance │──────────▶│ Balance │──────────▶│  Stock  │                   │
│  │  1000   │  Opening   │  1200   │  Opening   │  ????   │                   │
│  └─────────┘           └─────────┘           └─────────┘                   │
│      31 Jan                28 Feb                                           │
│                                                                              │
│  Formula: Current Stock = 1200 + SUM(IN since 28 Feb) - SUM(OUT since 28 Feb)│
│                                                                              │
└─────────────────────────────────────────────────────────────────────────────┘
```

### 13.3 Performance Comparison

| Metric | Query dari Awal | Closing + Movements |
|--------|-----------------|---------------------|
| Records to scan | 5.7M → 10M → 50M | ~30K (1 bulan) |
| Query time | ~330ms → slower | ~10ms (konstan) |
| Scalability | ❌ Degradasi | ✅ Konstan |
| Year 1 | 5.7M records | 30K records |
| Year 5 | 30M+ records | 30K records |

### 13.4 New Tables Required

#### Table 1: `stock_closing_periods`
```sql
-- Menyimpan periode closing
CREATE TABLE stock_closing_periods (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    period_code VARCHAR(10) NOT NULL,       -- '2026-01', '2026-W04'
    period_type ENUM('daily', 'weekly', 'monthly') DEFAULT 'monthly',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    
    -- Status
    status ENUM('open', 'closing', 'closed') DEFAULT 'open',
    
    -- Audit
    closed_by BIGINT UNSIGNED NULL,
    closed_at DATETIME NULL,
    notes TEXT NULL,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE INDEX idx_period_code (period_code),
    INDEX idx_status (status),
    INDEX idx_end_date (end_date)
);
```

#### Table 2: `stock_closing_balances`
```sql
-- Menyimpan saldo closing per SKU per Rack per Warehouse
CREATE TABLE stock_closing_balances (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    closing_period_id BIGINT UNSIGNED NOT NULL,
    
    -- Identifiers
    sku VARCHAR(50) NOT NULL,
    rack_code VARCHAR(100) NOT NULL,
    warehouse_code VARCHAR(50) NOT NULL,
    area_code VARCHAR(20) NULL,
    
    -- Opening (dari closing period sebelumnya)
    opening_stock DECIMAL(15,2) DEFAULT 0,
    
    -- Movements during period
    total_qty_in DECIMAL(15,2) DEFAULT 0,
    total_qty_out DECIMAL(15,2) DEFAULT 0,
    total_adjustment DECIMAL(15,2) DEFAULT 0,
    
    -- Calculated closing
    calculated_stock DECIMAL(15,2) DEFAULT 0,  -- opening + in - out + adj
    
    -- Physical count (optional, from stock opname)
    physical_count DECIMAL(15,2) NULL,
    variance DECIMAL(15,2) NULL,               -- calculated - physical
    
    -- Final closing (after adjustment)
    closing_stock DECIMAL(15,2) DEFAULT 0,     -- This becomes next period's opening
    
    -- Metadata
    is_transit BOOLEAN DEFAULT FALSE,
    transaction_count INT DEFAULT 0,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (closing_period_id) REFERENCES stock_closing_periods(id),
    UNIQUE INDEX idx_period_sku_rack (closing_period_id, sku, rack_code),
    INDEX idx_sku (sku),
    INDEX idx_warehouse (warehouse_code),
    INDEX idx_closing_stock (closing_stock)
);
```

#### Table 3: `stock_closing_summary` (Optional - untuk fast lookup)
```sql
-- Summary per SKU (aggregate semua rack)
CREATE TABLE stock_closing_summary (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    closing_period_id BIGINT UNSIGNED NOT NULL,
    
    sku VARCHAR(50) NOT NULL,
    warehouse_code VARCHAR(50) NOT NULL,
    
    -- Aggregated balances
    opening_stock DECIMAL(15,2) DEFAULT 0,
    closing_stock DECIMAL(15,2) DEFAULT 0,
    closing_stock_transit DECIMAL(15,2) DEFAULT 0,
    closing_stock_regular DECIMAL(15,2) DEFAULT 0,
    
    -- Movement totals
    total_in DECIMAL(15,2) DEFAULT 0,
    total_out DECIMAL(15,2) DEFAULT 0,
    total_adjustment DECIMAL(15,2) DEFAULT 0,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (closing_period_id) REFERENCES stock_closing_periods(id),
    UNIQUE INDEX idx_period_sku_wh (closing_period_id, sku, warehouse_code),
    INDEX idx_sku (sku)
);
```

### 13.5 Query Strategy

#### Current Stock Query (After Closing Implementation)
```sql
-- Step 1: Get last closing balance
WITH LastClosing AS (
    SELECT 
        scb.sku,
        scb.rack_code,
        scb.closing_stock,
        scp.end_date as closing_date
    FROM stock_closing_balances scb
    JOIN stock_closing_periods scp ON scp.id = scb.closing_period_id
    WHERE scp.status = 'closed'
      AND scp.end_date = (
          SELECT MAX(end_date) 
          FROM stock_closing_periods 
          WHERE status = 'closed'
      )
)
-- Step 2: Add movements since closing
SELECT 
    lc.sku,
    lc.rack_code,
    lc.closing_stock as saldo_closing,
    COALESCE(SUM(m.Qty_in), 0) as movement_in,
    COALESCE(SUM(m.Qty_out), 0) as movement_out,
    lc.closing_stock 
        + COALESCE(SUM(m.Qty_in), 0) 
        - COALESCE(SUM(m.Qty_out), 0) as current_stock
FROM LastClosing lc
LEFT JOIN TGU_tr_inv_main_mutasi_rack m 
    ON m.ms_product_business_order_code = lc.sku
    AND m.ms_rack_code = lc.rack_code
    AND m.rec_dateupdate > lc.closing_date
    AND m.rec_status = '1'
GROUP BY lc.sku, lc.rack_code, lc.closing_stock, lc.closing_date
```

### 13.6 Closing Process Workflow

```
┌──────────────────────────────────────────────────────────────────────────────┐
│                         MONTHLY CLOSING WORKFLOW                              │
├──────────────────────────────────────────────────────────────────────────────┤
│                                                                               │
│  Day 1-28: Normal Operations                                                  │
│  ──────────────────────────────                                              │
│  - Transactions recorded normally                                             │
│  - Stock_akhir updated per transaction                                        │
│                                                                               │
│  Day 28-31: Closing Process                                                   │
│  ──────────────────────────────                                              │
│                                                                               │
│  ┌─────────────┐    ┌─────────────┐    ┌─────────────┐    ┌─────────────┐   │
│  │ 1. FREEZE   │    │ 2. STOCK    │    │ 3. RECORD   │    │ 4. CREATE   │   │
│  │    PERIOD   │───▶│    OPNAME   │───▶│    VARIANCE │───▶│    CLOSING  │   │
│  │             │    │  (Optional) │    │  ADJUSTMENT │    │    BALANCE  │   │
│  └─────────────┘    └─────────────┘    └─────────────┘    └─────────────┘   │
│        │                                                          │          │
│        │                                                          ▼          │
│        │                                                   ┌─────────────┐   │
│        │                                                   │ 5. OPEN     │   │
│        └──────────────────────────────────────────────────▶│    NEW      │   │
│                                                            │    PERIOD   │   │
│                                                            └─────────────┘   │
│                                                                               │
└──────────────────────────────────────────────────────────────────────────────┘
```

**Step Details:**

| Step | Action | Description |
|------|--------|-------------|
| 1 | Freeze Period | Mark period sebagai 'closing', blokir transaksi backdate |
| 2 | Stock Opname | Optional: lakukan physical count untuk verify |
| 3 | Record Variance | Jika ada selisih, buat adjustment transaction |
| 4 | Create Closing | Generate `stock_closing_balances` records |
| 5 | Open New Period | Create new period, set opening = previous closing |

### 13.7 Closing Frequency Options

| Frequency | Use Case | Effort | Accuracy |
|-----------|----------|--------|----------|
| **Daily** | High-volume retail, e-commerce | High | Highest |
| **Weekly** | Distribution, wholesale | Medium | High |
| **Monthly** | Manufacturing, low-volume | Low | Medium |

**Recommendation untuk Dome**: **Weekly Closing** (setiap hari Minggu malam)
- Balance antara effort dan accuracy
- 4x closing per bulan
- Query hanya 7 hari transaksi max

### 13.8 Migration Strategy

Untuk transisi dari sistem lama ke sistem closing:

```
Phase 1: Initial Closing (One-time)
─────────────────────────────────────
1. Ambil Stock_akhir terakhir dari RCM sebagai baseline
2. Create closing period untuk bulan sebelumnya
3. Set closing_stock = Stock_akhir dari RCM

Phase 2: Parallel Run (1 bulan)
─────────────────────────────────────
1. Jalankan kedua sistem paralel
2. Compare hasil: Stock_akhir RCM vs Closing + Movements
3. Fix discrepancies

Phase 3: Go Live
─────────────────────────────────────
1. Switch ke sistem closing
2. RCM Stock_akhir tetap update (backup)
3. Dome baca dari closing system
```

### 13.9 Implementation Tasks

- [ ] Create migration for `stock_closing_periods` table
- [ ] Create migration for `stock_closing_balances` table  
- [ ] Create migration for `stock_closing_summary` table (optional)
- [ ] Create Model: StockClosingPeriod
- [ ] Create Model: StockClosingBalance
- [ ] Create Service: StockClosingService
  - [ ] Method: generateClosing(period)
  - [ ] Method: calculateCurrentStock(sku, rack)
  - [ ] Method: openNewPeriod()
- [ ] Create Command: `stock:close-period` (artisan command)
- [ ] Create Filament Page: Closing Period Management
- [ ] Create Filament Page: Closing Balance Report
- [ ] Update DirectStockQueryService to use closing + movements
- [ ] Create initial closing migration from RCM data
- [ ] Add scheduler for automatic weekly closing

### 13.10 Timeline Estimate

| Phase | Task | Duration |
|-------|------|----------|
| 1 | Database schema & migrations | 1 day |
| 2 | Models & relationships | 0.5 day |
| 3 | StockClosingService | 2 days |
| 4 | Artisan commands | 1 day |
| 5 | Filament UI (period & report) | 2 days |
| 6 | Update DirectStockQueryService | 1 day |
| 7 | Initial data migration | 1 day |
| 8 | Testing & parallel run | 2 days |
| **Total** | | **10-11 days** |

### 13.11 Dependencies

```
┌─────────────────────────────────────────────────────────────────┐
│                    IMPLEMENTATION ORDER                          │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  1. Section 12: Adjustment Module                               │
│     └── Needed for variance adjustment during closing           │
│                                                                  │
│  2. Section 13: Stock Closing System                            │
│     └── Depends on adjustment module                            │
│                                                                  │
│  3. Stock Opname Module (Future)                                │
│     └── Depends on closing system                               │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

---

*Document Version: 1.2*  
*Last Updated: 2026-01-22*
