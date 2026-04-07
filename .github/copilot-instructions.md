# DOME Project Guidelines

## Overview

**DOME** (Data Operations & Management Enterprise) - Sistem sync Sales Invoice/SO dari Excel/CSV ke SQL Server RCM.

**Stack:** Laravel 12 + Filament 5 + Filament Shield + Spatie Activity Log

## Database (Multi-Connection)

| Connection | Purpose |
|------------|--------|
| `mysql` | Default - staging, cache, sessions |
| `sqlsrv_tgu` | SQL Server RCM (READ master, WRITE sync) |
| `mysql_hr` | HR Master data |

**Rules:** Default → mysql | External → `Model::on('sqlsrv_tgu')` | **Never UPDATE RCM data**

## Key Business Rules

1. **Use Filament 5** - Selalu gunakan syntax dan pattern Filament 5 (bukan v3/v4)
2. **Strict Insert-Only** - Data di RCM tidak boleh di-update (double protection)
3. **Soft Deletes + Auto-Restore** - Import CSV akan restore jika invoice_number sama
4. **Validation Before Sync** - Integrity, Retailer, Terms, Unique

→ Detail workflow lihat: `workflow-*.instructions.md`

## Directory Structure

| Path | Purpose |
|------|---------|
| `app/Filament/Imports/` | CSV/Excel importers |
| `app/Filament/Resources/` | CRUD resources |
| `app/Models/SqlServer/` | SQL Server models |
| `app/Services/` | Business logic & sync |

## Area Mapping

| Code | Area |
|------|------|
| `TGU0012` | Cengkareng |
| `TGU0011` | Jonggol |
| `TGU0013` | Permata |
| `TGU0008` | Sunter |

## Commands

```bash
composer dev              # Start dev server
php artisan migrate       # Run migrations
php artisan test          # Run tests
```

## Author

Hagi Ihsan - [GitHub](https://github.com/hagiik)
