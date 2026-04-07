# R003: Gantungan Query Slow

| Field | Value |
|-------|-------|
| **ID** | R003 |
| **Category** | Performance (PERF) |
| **Status** | 🟡 Open |
| **Likelihood** | Very Likely |
| **Impact** | Medium |
| **Risk Level** | 🟡 Medium |
| **Owner** | Backend Team |
| **Last Review** | 2026-04-07 |

## Description

Query untuk mendapatkan retailer yang punya gantungan (AR outstanding) sangat lambat, menyebabkan:
- Halaman Sales Order timeout (>30 detik)
- User experience buruk
- Server load tinggi

## Technical Details

### Query yang Bermasalah

```sql
-- Query LAMA (12+ detik)
SELECT DISTINCT h.retailer_code
FROM tgu_tr_invoice_h_import h
LEFT JOIN TGU_tr_invoice_d_driver d 
    ON h.invoice_number = d.inv_invoice_number
WHERE h.invoice_date >= '2022-01-01'
  AND d.inv_invoice_number IS NULL
```

### Kenapa Lambat?

1. **LEFT JOIN anti-pattern**: Scan semua invoice + driver
2. **Date range terlalu luas**: 4+ tahun data
3. **No proper index**: Full table scan
4. **Large tables**:
   - `tgu_tr_invoice_h_import`: ~500K rows
   - `TGU_tr_invoice_d_driver`: ~1M rows

## Impact

- 🐌 Halaman Sales Order tidak bisa dibuka
- 💀 PHP Maximum execution time exceeded
- 📉 User abandon task
- 🔄 Harus refresh berulang kali

## Mitigation Strategies

### Implemented ✅

1. **Query Disabled (Temporary)**
   ```php
   // Return empty array, skip SQL Server query
   protected function getGantunganRetailerCodes(): array
   {
       if (Cache::has('gantungan_retailer_codes')) {
           return Cache::get('gantungan_retailer_codes', []);
       }
       // Query disabled - return empty
       Cache::put('gantungan_retailer_codes', [], 300);
       return [];
   }
   ```

2. **Fitur Gantungan Non-Aktif**
   - Tab "Ada Gantungan" tidak menampilkan data
   - Validasi gantungan di-skip

### Planned 📋

1. **Background Job untuk Warm Cache**
   ```php
   // app/Console/Commands/WarmGantunganCache.php
   class WarmGantunganCache extends Command
   {
       protected $signature = 'dome:warm-gantungan-cache';
       
       public function handle()
       {
           // Run query dengan timeout lebih lama
           // Cache hasil untuk 2 jam
       }
   }
   ```

2. **Materialized View di SQL Server**
   ```sql
   -- Request ke DBA
   CREATE VIEW v_retailer_gantungan AS
   SELECT DISTINCT h.retailer_code, SUM(h.net_value) as total
   FROM tgu_tr_invoice_h_import h
   WHERE NOT EXISTS (
       SELECT 1 FROM TGU_tr_invoice_d_driver d 
       WHERE d.inv_invoice_number = h.invoice_number
   )
   GROUP BY h.retailer_code
   ```

3. **Index Request**
   ```sql
   -- Request ke DBA RCM
   CREATE INDEX ix_invoice_h_retailer_date 
   ON tgu_tr_invoice_h_import (retailer_code, invoice_date);
   
   CREATE INDEX ix_invoice_d_driver_inv 
   ON TGU_tr_invoice_d_driver (inv_invoice_number);
   ```

4. **Incremental Update**
   - Hitung delta harian saja
   - Append ke cached result

## Workaround (Current)

User yang butuh info gantungan:
1. Cek langsung di sistem RCM
2. Atau minta report terpisah ke admin

## Related Risks

- [R001: SQL Server Connection Timeout](R001-sqlserver-timeout.md)
- [R004: Stock Data Stale](R004-stock-stale.md)

## History

| Date | Action | By |
|------|--------|-----|
| 2026-04-07 | Query disabled, return empty | AI |
| 2026-04-07 | Attempted NOT EXISTS optimization (still slow) | AI |
| 2026-03-xx | Initial report dari user | Team |
