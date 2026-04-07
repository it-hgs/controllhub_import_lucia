# R002: Duplicate Invoice Sync

| Field | Value |
|-------|-------|
| **ID** | R002 |
| **Category** | Data (DATA) |
| **Status** | 🟢 Mitigated |
| **Likelihood** | Possible |
| **Impact** | Critical |
| **Risk Level** | 🟠 High |
| **Owner** | Backend Team |
| **Last Review** | 2026-04-07 |

## Description

Invoice yang sama bisa ter-sync dua kali ke SQL Server RCM, menyebabkan:
- Duplikasi data di `tgu_tr_invoice_h_import`
- Accounting error
- Report salah

## Root Causes

1. **Race Condition**: User klik sync 2x cepat
2. **Network Retry**: Timeout tapi data sudah masuk
3. **Re-import**: CSV di-import ulang tanpa clear
4. **System Bug**: Logic check duplicate gagal

## Impact

- 💰 **Financial**: Invoice double-counted
- 📊 **Reporting**: Sales report inflated
- 🔄 **Manual Fix**: Harus delete manual di RCM
- ⏱️ **Downtime**: Fix memerlukan DBA intervention

## Mitigation Strategies

### Implemented ✅

1. **Double Check Before Insert**
   ```php
   DB::connection('sqlsrv_tgu')->transaction(function () {
       // Re-check inside transaction
       if ($this->existsInRcm($invoice->invoice_number)) {
           throw new DuplicateException();
       }
       SqlServerModel::create([...]);
   });
   ```

2. **Unique Constraint di MySQL**
   ```sql
   UNIQUE KEY (user_id, invoice_number)
   ```

3. **Status Tracking**
   ```php
   // Check sync_status sebelum sync
   if ($invoice->sync_status === 'synced') {
       throw new AlreadySyncedException();
   }
   ```

4. **Soft Delete + Auto-Restore**
   - Re-import akan restore soft-deleted record
   - Tidak create duplicate

### Planned 📋

1. **Idempotent Sync Key**
   - Generate unique sync_id per batch
   - Check di RCM sebelum insert

2. **Debounce di UI**
   - Disable button setelah click
   - Show loading state

## Detection

Cara detect duplicate:
```sql
-- Check duplicate invoice di RCM
SELECT invoice_number, COUNT(*) as cnt
FROM tgu_tr_invoice_h_import
WHERE import_date >= '2026-01-01'
GROUP BY invoice_number
HAVING COUNT(*) > 1
```

## Recovery

Jika duplicate terdeteksi:

1. **Identify**: Find duplicate records di RCM
2. **Verify**: Confirm which one is correct
3. **Request**: Submit ticket ke DBA untuk delete
4. **Prevent**: Check why duplicate happened

## Related Risks

- [R005: RCM Data Corruption](R005-rcm-corruption.md)

## History

| Date | Action | By |
|------|--------|-----|
| 2026-03-xx | Add transaction + re-check | Team |
| 2026-02-xx | Initial unique constraint | Team |
