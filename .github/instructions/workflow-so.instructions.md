---
description: "Use when working with Sales Order, SO sync, ordertake, stock check, credit limit, approval flow, or SoHead/VendorSalesOrder. Covers SO import to RCM ordertake sync."
applyTo: ["**/So*", "**/VendorSalesOrder*", "**/Ordertake*"]
---

# Workflow: Sales Order → Approval → Invoice

## Flow

```
CSV → VendorSalesOrderHImporter → so_heads (staging)
                                       ↓
                              Stock Check (MutasiRak)
                                       ↓
                              validateBeforeSync()
                                       ↓
                              syncToRcmWithDetails()
                                       ↓
                         SQL Server (tgu_ordertake_*)
                                       ↓
                          ⚠️ APPROVAL DI RCM (bukan DOME)
```

## Validation Checks

| Check | Logic | Error |
|-------|-------|-------|
| SKU Valid | `is_sku_valid == true` | "SKU belum divalidasi" |
| Stock | `available >= order_qty` | "Stok tidak mencukupi" |
| Duplicate | SO not in Ordertake | "SO sudah pernah dikirim" |
| Min Order | `SUM(order_amt) >= 55000` | "Minimal Rp 55.000" |
| Credit | `SO <= credit limit` | "Melebihi credit limit" |
| 1 Retailer | 1 SO = 1 retailer | "SO harus 1 retailer" |

⚠️ **ALL-OR-NOTHING**: Jika 1 SO gagal, SEMUA tidak dikirim

## Dual Stock System

```php
// Two sources:
'Heinz'          // Main stock
'Heinz Project'  // Project allocation

// Query:
MutasiRak::where('prod_code', $sku)
    ->where('unit_bisnis', $preferred_unit_bisnis)->sum('qty');
```

## Destination Tables

| Table | Purpose |
|-------|---------|
| `TGU_tr_ordertake_sales_h` | 1 per SO Number |
| `TGU_tr_ordertake_sales_d` | 1 per Retailer + Unit |
| `TGU_tr_ordertake_prod_d` | 1 per SKU |

## Key Files

- Importer: `app/Filament/Imports/VendorSalesOrderHImporter.php`
- Service: `app/Services/SoSyncService.php`
- Model: `app/Models/SoHead.php`
