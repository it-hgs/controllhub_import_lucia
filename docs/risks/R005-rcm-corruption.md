# R005: RCM Data Corruption

| Field | Value |
|-------|-------|
| **ID** | R005 |
| **Category** | Data (DATA) |
| **Status** | 🟢 Mitigated |
| **Likelihood** | Unlikely |
| **Impact** | Critical |
| **Risk Level** | 🟡 Medium |
| **Owner** | Backend Team |
| **Last Review** | 2026-04-07 |

## Description

Data di SQL Server RCM bisa corrupt atau salah karena:
- Bug di sync logic
- Wrong data mapping
- Partial transaction failure
- Manual intervention gone wrong

## Impact

- 💰 **Financial Loss**: Wrong invoice amounts
- 📊 **Report Error**: Sales/AR reports salah
- 🔄 **Cascade Effect**: Data salah propagate ke sistem lain
- ⏱️ **Recovery Time**: Butuh DBA + manual fix

## Why Critical?

RCM adalah **system of record** untuk:
- Sales transactions
- AR (Account Receivable)
- Inventory movement
- Customer data

Corruption di RCM = impact ke seluruh bisnis

## Mitigation Strategies

### Implemented ✅

1. **INSERT-ONLY Policy**
   ```php
   // NEVER update RCM data from DOME
   // Hanya INSERT baru
   
   // ❌ FORBIDDEN
   SqlServerModel::where('id', $id)->update([...]);
   
   // ✅ ALLOWED
   SqlServerModel::create([...]);
   ```

2. **Double Validation**
   ```php
   // Validate di MySQL staging DULU
   // Baru sync ke RCM
   
   if (!$record->is_retailer_valid) {
       throw new ValidationException();
   }
   if (!$record->is_sku_valid) {
       throw new ValidationException();
   }
   ```

3. **Transaction Wrapping**
   ```php
   DB::connection('sqlsrv_tgu')->transaction(function () {
       // All or nothing
       $this->insertHeader($data);
       $this->insertDetails($data);
   });
   ```

4. **Audit Trail**
   ```php
   // Log semua sync activity
   activity()
       ->causedBy(Auth::user())
       ->performedOn($record)
       ->withProperties(['rcm_data' => $rcmData])
       ->log('synced_to_rcm');
   ```

5. **Soft Delete Only**
   - DOME tidak pernah hard delete RCM data
   - Delete = soft delete di staging saja

### Architectural Safeguards

```
┌─────────────────┐      ┌─────────────────┐      ┌─────────────────┐
│   User Input    │      │  MySQL Staging  │      │   SQL Server    │
│    (CSV/UI)     │ ───▶ │   (Validated)   │ ───▶ │   RCM (Final)   │
└─────────────────┘      └─────────────────┘      └─────────────────┘
        │                        │                        │
        │                        │                        │
   No direct access         Validation           INSERT-ONLY
   to RCM                   happens here         No UPDATE/DELETE
```

### Planned 📋

1. **Checksum Verification**
   - Generate checksum sebelum sync
   - Verify after insert

2. **Automated Reconciliation**
   - Daily job compare MySQL vs RCM
   - Alert jika mismatch

3. **Rollback Procedure**
   - Document step-by-step rollback
   - Test quarterly

## Recovery Procedure

Jika corruption terdeteksi:

1. **STOP**: Disable sync immediately
2. **IDENTIFY**: Find affected records
3. **BACKUP**: Backup current state
4. **NOTIFY**: Alert DBA + management
5. **FIX**: 
   - Jika bisa identify source: Fix di source
   - Jika tidak: Manual correction by DBA
6. **VERIFY**: Cross-check dengan source data
7. **RESUME**: Enable sync after fix confirmed

## Related Risks

- [R002: Duplicate Invoice Sync](R002-duplicate-invoice.md)

## History

| Date | Action | By |
|------|--------|-----|
| 2026-02-xx | Implemented INSERT-ONLY policy | Team |
| 2026-02-xx | Added transaction wrapping | Team |
| 2026-01-xx | Initial risk assessment | Team |
