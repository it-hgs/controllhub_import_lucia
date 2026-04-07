# R001: SQL Server Connection Timeout

| Field | Value |
|-------|-------|
| **ID** | R001 |
| **Category** | Integration (INT) |
| **Status** | 🟡 Mitigated |
| **Likelihood** | Likely |
| **Impact** | High |
| **Risk Level** | 🟠 High |
| **Owner** | Backend Team |
| **Last Review** | 2026-04-07 |

## Description

Koneksi ke SQL Server RCM (`rcm.hgs.co.id:26452`) bisa timeout karena:
- Network latency
- Server load tinggi
- Query berat tanpa index
- Connection pool exhausted

## Impact

- User tidak bisa import/sync data
- Dashboard error 500
- Halaman hang/loading lama
- Data tidak tersinkronisasi

## Likelihood Factors

- SQL Server ada di external network
- Beberapa query kompleks (JOIN banyak table)
- Peak hours traffic tinggi
- Tidak ada connection pooling optimal

## Mitigation Strategies

### Implemented ✅

1. **Connection Timeout Config**
   ```php
   // config/database.php
   'sqlsrv_tgu' => [
       'options' => [
           PDO::ATTR_TIMEOUT => 30, // 30 seconds
       ],
   ],
   ```

2. **Try-Catch dengan Fallback**
   ```php
   try {
       $data = DB::connection('sqlsrv_tgu')->select(...);
   } catch (\Throwable $e) {
       Log::error('SQL Server timeout', ['error' => $e->getMessage()]);
       return []; // Graceful fallback
   }
   ```

3. **Caching Heavy Queries**
   - Gantungan retailer codes: 30 menit cache
   - Retailer lookup: 5 menit cache
   - Stock data: 5 menit cache

4. **Query Optimization**
   - NOT EXISTS daripada LEFT JOIN + NULL
   - Limit date range (1 tahun, bukan sejak 2022)
   - Use `WITH (NOLOCK)` untuk read-only

### Planned 📋

1. **Background Job untuk Heavy Queries**
   - Scheduled command untuk warm cache
   - Queue job untuk sync operations

2. **Circuit Breaker Pattern**
   - Auto-disable SQL Server queries jika error rate tinggi
   - Fallback ke cached data

3. **Health Check Endpoint**
   - `/api/health/sqlserver` untuk monitoring
   - Alert jika response time > 5s

## Monitoring

- Laravel Telescope: Query time tracking
- Log file: `storage/logs/laravel.log`
- Search: "SQL Server timeout" atau "Maximum execution time"

## Recovery Steps

Jika timeout terjadi:

1. **Immediate**: Refresh halaman, coba lagi
2. **Persistent**: Clear cache `php artisan cache:clear`
3. **Extended**: Check SQL Server status di RCM
4. **Critical**: Switch ke read-only mode, disable sync

## Related Risks

- [R003: Gantungan Query Slow](R003-gantungan-slow.md)
- [R004: Stock Data Stale](R004-stock-stale.md)

## History

| Date | Action | By |
|------|--------|-----|
| 2026-04-07 | Query gantungan di-disable, fallback ke empty | AI |
| 2026-04-07 | Add try-catch di service layers | AI |
| 2026-03-xx | Initial identification | Team |
