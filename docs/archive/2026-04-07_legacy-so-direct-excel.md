---
status: archived
archived_date: 2026-04-07
replaced_by: docs/admin/workflows/so-import.md
reason: "Replaced by Lucia Draft Import flow for better metadata tracking"
---

# [ARCHIVED] Legacy SO Direct Excel Import

> ⚠️ **ARCHIVED**: Dokumen ini sudah tidak berlaku. 
> Lihat [SO Import Workflow](../admin/workflows/so-import.md) untuk dokumentasi terbaru.

## Overview (Historical)

Flow lama untuk import Sales Order langsung dari Excel tanpa staging MySQL.

```
Excel → Direct parse → SQL Server (TGU_tr_ordertake_*)
```

## Kenapa Di-archive?

### Masalah dengan Flow Lama

1. **Tidak ada audit trail** - Tidak bisa track siapa yang import, kapan
2. **Tidak ada validasi lengkap** - SKU/Stock tidak dicek sebelum masuk RCM
3. **Tidak ada rollback** - Sekali masuk RCM, susah untuk undo
4. **Performance issue** - Langsung query SQL Server saat import

### Flow Baru (Lucia Draft)

1. ✅ Import ke staging table SQL Server dulu (`dome_lucia_import_draft_h/d`)
2. ✅ Validasi lengkap (Retailer, SKU, Stock, Duplicate, Gantungan)
3. ✅ Metadata tracking (timestamp, filename, user)
4. ✅ Baru sync ke RCM setelah validated

## Migration

User yang masih pakai flow lama:
1. Gunakan menu "Import SO" yang baru
2. Format CSV sama, tidak perlu ubah file
3. Ada step validasi tambahan sebelum sync

## Related Code (Deprecated)

```php
// DEPRECATED - Jangan pakai lagi
class LegacySoDirectImporter {
    // Code sudah dihapus
}
```

## See Also

- [SO Import Workflow](../admin/workflows/so-import.md) - Flow baru
- [CHANGELOG](../CHANGELOG.md) - History perubahan
