# DOME Changelog

Semua perubahan penting pada project DOME dicatat di file ini.

Format berdasarkan [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

---

## [Unreleased]

### Added
- Lucia Draft Import ke SQL Server langsung (`dome_lucia_import_draft_h/d`)
- `LuciaDraftValidationService` untuk validasi SO draft
- Dokumentasi archive, changelog, dan risk management

### Changed
- Gantungan query dioptimasi dari LEFT JOIN ke NOT EXISTS
- Cache TTL gantungan dari 5 menit ke 30 menit

### Fixed
- Timeout issue pada halaman Sales Order HS (query gantungan)

---

## [2026-04-07] - Lucia Draft Import

### Added
- **SQL Server Tables:**
  - `dome_lucia_import_draft_h` - Header staging
  - `dome_lucia_import_draft_d` - Detail staging
  
- **Models:**
  - `DomeLuciaImportDraftH` 
  - `DomeLuciaImportDraftD`
  
- **Services:**
  - `LuciaDraftImportService` - Import CSV ke SQL Server
  - `LuciaDraftValidationService` - Validasi draft SO

- **Validasi:**
  - Retailer valid (`tgu_ms_retailer`)
  - SKU valid (`tgu_ms_product_Business`)
  - Stock tersedia (`temp_stock_sku`)
  - Duplicate SO (`TGU_tr_ordertake_sales_h`)
  - Gantungan AR (invoice belum bayar)
  - Minimum order Rp 55.000

- **Configuration:**
  - `config/csv_formats.php` - CSV format definitions
  - `ValidatesCsvFormat` trait

- **Documentation:**
  - `.github/instructions/` - Copilot instructions
  - `docs/database-schema.md` - Schema documentation
  - `docs/admin/workflows/so-import.md` - SO import workflow

### Changed
- Gantungan query disabled untuk performa (return empty array)
- Session/Cache driver diganti ke `file` untuk dev

### Fixed
- SQL Server credentials (`sa` account)
- Login timeout karena Vite/Node.js version

---

## [2026-03-xx] - Vendor SO Import Enhancement

### Added
- Deprecated SKU detection dan replacement suggestion
- Duplicate SKU by product name detection
- ALL-OR-NOTHING sync logic
- Credit limit validation

### Changed
- Minimum order value Rp 55.000

---

## [2026-02-xx] - Initial Setup

### Added
- Laravel 12 + Filament 5 + Shield setup
- Multi-database: MySQL + SQL Server
- Basic import flow: Invoice, SO, Customer
- Admin, Sales, Developer panels

---

## Version History

| Version | Date | Description |
|---------|------|-------------|
| 0.3.0 | 2026-04-07 | Lucia Draft Import + Validasi |
| 0.2.0 | 2026-03-xx | Vendor SO Enhancement |
| 0.1.0 | 2026-02-xx | Initial Release |

---

## Migration Notes

### v0.2 → v0.3 (Lucia Draft)

**SQL Server:**
```sql
-- Run database/sql/dome_lucia_import_draft.sql di SQL Server
```

**Config:**
```bash
# Update .env jika perlu
SESSION_DRIVER=file
CACHE_STORE=file
```

---

## Related Documents

- [Database Schema](database-schema.md)
- [SO Import Workflow](admin/workflows/so-import.md)
- [Risk Register](risks/README.md)
- [Archive](archive/README.md)
