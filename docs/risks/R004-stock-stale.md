# R004: Stock Data Stale

| Field | Value |
|-------|-------|
| **ID** | R004 |
| **Category** | Data (DATA) |
| **Status** | 🟢 Accepted |
| **Likelihood** | Likely |
| **Impact** | Medium |
| **Risk Level** | 🟡 Medium |
| **Owner** | Business Team |
| **Last Review** | 2026-04-07 |

## Description

Data stock di `temp_stock_sku` bisa tidak akurat karena:
- Update dari warehouse tidak real-time
- Cache di Laravel (5 menit)
- Concurrent orders mengurangi stock

## Impact

- ⚠️ SO approved tapi stock habis saat picking
- 📦 Partial fulfillment
- 😤 Customer complaint
- 🔄 Manual adjustment needed

## Technical Details

### Data Flow

```
Warehouse System → Manual/Batch Update → temp_stock_sku → DOME Cache → UI
        │                  │                    │              │
        │             1-2x/hari            real-time      5 menit
        │                  │                    │              │
        └──────────────────┴────────────────────┴──────────────┘
                    Total delay: 1-2 jam + 5 menit
```

### Stock Query

```php
// Cached 5 menit
Cache::remember("stock_{$sku}_{$area}", 300, function () {
    return DB::connection('sqlsrv_tgu')
        ->table('temp_stock_sku')
        ->where('sku_order', $sku)
        ->where('areacode', $area)
        ->orderByDesc('created_at')
        ->first();
});
```

## Why Accepted?

1. **Business Decision**: Real-time stock sync terlalu expensive
2. **Current Process**: Warehouse update 1-2x sehari sudah cukup
3. **Fallback**: Manual check sebelum picking
4. **Low Frequency**: Conflict jarang terjadi

## Current Safeguards

1. **Stock Warning (Non-Blocking)**
   - User tetap bisa proceed jika stock kurang
   - Warning ditampilkan di UI

2. **Picking Validation**
   - Warehouse check actual stock saat picking
   - Reject jika tidak tersedia

3. **Stock Buffer**
   - Target stock dijaga 10% buffer
   - Reduce chance of stockout

## Potential Improvements (Future)

1. **Near Real-Time Sync**
   - Webhook dari warehouse system
   - Update setiap transaksi

2. **Shorter Cache TTL**
   - Reduce dari 5 menit ke 1 menit
   - Trade-off: more SQL Server load

3. **Reservation System**
   - Lock stock saat SO approved
   - Release jika cancelled

## Monitoring

- Daily report: Stock discrepancy
- Alert: Jika reject rate > 5%

## Related Risks

- [R001: SQL Server Connection Timeout](R001-sqlserver-timeout.md)
- [R003: Gantungan Query Slow](R003-gantungan-slow.md)

## History

| Date | Action | By |
|------|--------|-----|
| 2026-03-xx | Risk accepted by business | Management |
| 2026-02-xx | Add cache for stock queries | Team |
