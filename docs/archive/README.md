# DOME Documentation Archive

Folder ini berisi dokumentasi yang **sudah tidak berlaku** (deprecated/archived).

## Purpose

- Menyimpan dokumentasi lama untuk referensi historis
- Dokumen yang digantikan oleh versi baru
- Fitur yang sudah dihapus/discontinued
- Workflow yang sudah tidak dipakai

## Naming Convention

Format: `{YYYY-MM-DD}_{original-name}.md`

Contoh:
- `2026-03-01_old-invoice-flow.md`
- `2026-02-15_legacy-so-import.md`

## Status Tags

Gunakan tag di header dokumen:

```markdown
---
status: archived
archived_date: 2026-04-07
replaced_by: docs/admin/workflows/so-import.md
reason: "Replaced by Lucia Draft Import flow"
---
```

## Archive List

| Document | Archived Date | Replaced By | Reason |
|----------|---------------|-------------|--------|
| [Legacy SO Direct Excel](2026-04-07_legacy-so-direct-excel.md) | 2026-04-07 | [SO Import](../admin/workflows/so-import.md) | Diganti dengan Lucia Draft Import |

## When to Archive

Archive dokumen ketika:
1. ✅ Fitur sudah dihapus dari codebase
2. ✅ Workflow sudah diganti dengan yang baru
3. ✅ API/Schema berubah breaking
4. ✅ Best practice sudah outdated

## Do NOT Archive

Jangan archive jika:
- ❌ Hanya minor update (gunakan CHANGELOG)
- ❌ Typo fix
- ❌ Masih ada user yang pakai fitur lama

## Related

- [CHANGELOG](../CHANGELOG.md) - Catatan perubahan
- [Risk Register](../risks/README.md) - Dokumentasi risiko
