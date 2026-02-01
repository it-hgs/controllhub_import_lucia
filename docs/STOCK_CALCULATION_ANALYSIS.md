# Analisis Stock System & Rekomendasi Arsitektur

> **Last Updated**: 2026-01-22

## Hasil Analisis

### 1. Struktur Data RCM
- Table: `TGU_tr_inv_main_mutasi_rack` (5.7M records)
- Product Table: `tgu_ms_product_Business` (untuk nama produk & principal)
- **Stock_akhir** = Running balance **PER RACK**, bukan total warehouse
- Setiap transaksi: `Stock_akhir_baru = Stock_akhir_lama + Qty_in - Qty_out`

### 2. Kolom SKU yang Digunakan
| Kolom | Format | Keterangan |
|-------|--------|------------|
| `ms_product_code` | `150132-PCS` | SKU dengan suffix satuan |
| `ms_product_business_order_code` | `150132` | ✅ **SKU bersih** (digunakan) |

**Catatan**: Gunakan `ms_product_business_order_code` untuk JOIN dengan `tgu_ms_product_Business.SKU_Business`

### 3. Cara Perhitungan Stock yang BENAR
```sql
-- Total stock per SKU per Warehouse dengan nama produk
SELECT 
    m.ms_product_business_order_code as sku,
    p.SKU_description as product_name,
    p.SKU_brandcode as principal,
    SUM(ISNULL(m.Qty_in, 0) - ISNULL(m.Qty_out, 0)) as stock
FROM TGU_tr_inv_main_mutasi_rack m WITH (NOLOCK)
LEFT JOIN tgu_ms_product_Business p WITH (NOLOCK) 
    ON m.ms_product_business_order_code = p.SKU_Business
WHERE m.rec_status = '1'
  AND m.rec_comcode LIKE 'TGU%'
  AND m.ms_product_business_order_code IS NOT NULL
  AND m.ms_product_business_order_code != 'NONE'
GROUP BY m.ms_product_business_order_code
```

**JANGAN** gunakan `Stock_akhir` langsung karena itu per-rack.

### 4. Transaction Types (main_type_transaksi)
| Type | Category | Qty_in | Qty_out | Keterangan |
|------|----------|--------|---------|------------|
| PICKING_LIST | STOCK_OUT | ❌ | ✅ | Stock keluar untuk sales |
| From Supplier / INV_IN_SUPP | STOCK_IN | ✅ | ❌ | Stock masuk dari supplier |
| Confirm Retur From V | RETURN | ✅ | ❌ | Return dari vehicle |
| Inventory In From Return Vehicle | RETURN | ✅ | ❌ | Return dari vehicle |
| INV_IN_RETURN_TOKO | RETURN | ✅ | ❌ | Return dari toko |
| ADJ-* | ADJUSTMENT | ✅/❌ | ✅/❌ | Adjustment |
| OTHER | OTHER | ✅/❌ | ✅/❌ | Transaksi lain |

### 5. Area Codes (rec_areacode)
Area digunakan untuk memfilter stock berdasarkan lokasi dalam warehouse.

| Area Code | Keterangan |
|-----------|------------|
| TGU0002 | Area utama |
| TGU0003 | Area utama |
| TGU0003-BS | Area khusus |
| TGU0004-BL | Area Bukalapak |
| TGU0006 | Area utama |
| TGU0007-BL | Area Bukalapak |
| TGU0008 | Area utama |
| TGU0009 | Area utama |
| TGU0011 | Area utama |
| TGU0013 | Area utama |
| TGU CIRACAS | Area Ciracas |

### 6. Performance Test Results
| Operation | Time |
|-----------|------|
| Get available areas | ~600ms |
| Top stock (all areas) | ~3.5 detik |
| Top stock (filter area) | ~1.5 detik |
| Search stock (with area) | ~1 detik |
| Single SKU query | 325-370ms |
| Local MySQL cached | <1ms |

---

## Jawaban untuk Pertanyaan User

### Q: Kenapa tidak baca langsung dari MSSQL?

**Bisa!** Direct query sudah diimplementasikan via `DirectStockQueryService`.

| Approach | Use Case | Performance |
|----------|----------|-------------|
| **Direct Query** | SO Approval (real-time), Stock Check | 325ms |
| **Local Cache** | Dashboard, Reports | 0.5ms |

**HYBRID approach** memberikan yang terbaik dari kedua sisi.

### Q: Cara penghitungan stock yang benar?

**SUM(Qty_in - Qty_out)** adalah cara yang benar untuk total stock per SKU/warehouse.

### Q: Jalur stock masuk/keluar/return?

Sudah diimplementasikan dengan kategorisasi:
- **STOCK_IN**: From Supplier, INV_IN_SUPP
- **STOCK_OUT**: PICKING_LIST, Inventory Out, To Toko
- **RETURN**: Confirm Retur, INV_IN_RETURN_TOKO, dll
- **ADJUSTMENT**: ADJ-*

---

## Files yang Dibuat/Diupdate

### Service Files:
1. **`app/Services/DirectStockQueryService.php`** - Service untuk direct query ke RCM
   - `getAreas($warehouse)` - Daftar area yang tersedia
   - `getTopStockWithProductNames($warehouse, $area, $limit)` - Top stock dengan nama produk
   - `getStockByAreaForSku($sku, $warehouse)` - Stock breakdown per area untuk SKU tertentu
   - `getStockByArea($warehouse, $area, $limit)` - Stock per SKU per area
   - `searchStock($search, $warehouse, $area, $limit)` - Search stock by SKU/nama
   - `getStockRealtime()` - Stock real-time untuk SO Approval
   - `getMultipleStockRealtime()` - Batch stock check
   - `validateStockForOrder()` - Validasi stock untuk order
   - `getMovementSummary()` - Summary per kategori transaksi

2. **`app/Services/StockSyncService.php`** - Service untuk sync stock ke local cache

### Filament Pages:
1. **`app/Filament/Pages/StockDashboard.php`** - Dashboard stock dengan filter area
   - Properties: `$selectedWarehouse`, `$selectedArea`, `$availableAreas`, `$topStockItems`
   - Methods: `loadAvailableAreas()`, `loadTopStockItems()`, `updatedSelectedArea()`

### View Files:
1. **`resources/views/filament/pages/stock-dashboard.blade.php`** - UI dashboard
   - Dropdown filter area dengan Livewire (`wire:model.live`)
   - Loading indicator saat filter berubah
   - Tabel stock dengan SKU, Nama Produk, Principal, Stock, Last Update

### Documentation:
1. **`docs/STOCK_CALCULATION_ANALYSIS.md`** - Dokumentasi ini
2. **`docs/WAREHOUSE_MODULE_PLANNING.md`** - Perencanaan module warehouse

---

## Arsitektur Final

```
┌─────────────────────────────────────────────────────────────┐
│                      DOME System                             │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  ┌─────────────────┐    ┌─────────────────────────────────┐ │
│  │ SO Approval     │    │ Dashboard / Reports              │ │
│  │ Stock Check     │    │ Analytics                        │ │
│  └────────┬────────┘    └──────────────┬──────────────────┘ │
│           │                            │                     │
│           ▼                            ▼                     │
│  ┌──────────────────┐    ┌─────────────────────────────────┐ │
│  │ DirectStockQuery │    │ StockSyncService                │ │
│  │ Service          │    │ + stock_summaries table         │ │
│  │ (Real-time)      │    │ (Periodic Sync)                 │ │
│  └────────┬─────────┘    └──────────────┬──────────────────┘ │
│           │                             │                    │
└───────────┼─────────────────────────────┼────────────────────┘
            │                             │
            ▼                             ▼
     ┌──────────────────────────────────────────┐
     │            RCM SQL Server                 │
     │     TGU_tr_inv_main_mutasi_rack          │
     │     (5.7M records)                        │
     └──────────────────────────────────────────┘
```

---

## Cara Penggunaan

### Untuk Dashboard dengan Filter Area
```php
use App\Services\DirectStockQueryService;

$service = new DirectStockQueryService();

// Get available areas
$areas = $service->getAreas('TGU');
// Returns: [{ area_code: 'TGU0002' }, { area_code: 'TGU0003' }, ...]

// Get top stock - all areas
$topStock = $service->getTopStockWithProductNames('TGU', null, 20);

// Get top stock - filter by area
$areaStock = $service->getTopStockWithProductNames('TGU', 'TGU0002', 20);
// Returns: [{ sku, product_name, principal, stock, last_updated }, ...]

// Search stock with area filter
$searchResults = $service->searchStock('ABC', 'TGU', 'TGU0002', 50);
```

### Untuk SO Approval (Real-time)
```php
use App\Services\DirectStockQueryService;

$service = new DirectStockQueryService();

// Validasi stock untuk order
$validation = $service->validateStockForOrder([
    ['sku' => '150132', 'qty' => 100],
    ['sku' => '612094', 'qty' => 50],
], 'TGU SUNTER');

if (!$validation['valid']) {
    // Handle insufficient stock
    foreach ($validation['insufficient'] as $item) {
        echo "SKU {$item['sku']}: requested {$item['requested']}, available {$item['available']}";
    }
}
```

### Untuk Dashboard (Cached)
```php
use App\Models\StockSummary;

// Get stock from local cache (fast)
$stock = StockSummary::where('product_code', '150132')
    ->where('warehouse_id', 1)
    ->value('current_stock');
```

---

## Kesimpulan

1. ✅ **Direct Query sudah tersedia** via `DirectStockQueryService`
2. ✅ **SKU menggunakan `ms_product_business_order_code`** - format bersih tanpa suffix
3. ✅ **JOIN dengan `tgu_ms_product_Business`** untuk nama produk & principal
4. ✅ **Filter area tersedia** untuk mempersempit pencarian stock
5. ✅ **Formula SUM(Qty_in - Qty_out)** adalah yang benar
6. ✅ **Stock movement tracking** sudah dikategorikan (IN/OUT/RETURN/ADJ)
7. ✅ **HYBRID approach** direkomendasikan: direct untuk critical ops, cache untuk dashboard
8. ⚠️ **Performance ~1.5-3.5 detik** untuk top stock, filter area mempercepat query
