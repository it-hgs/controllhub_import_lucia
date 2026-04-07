---
description: "Use when working with invoice import, invoice sync, SalesInvoiceHead, invoice validation, or direct invoice flow. Covers CSV invoice import to RCM sync."
applyTo: "**/SalesInvoice*"
---

# Workflow: Direct Invoice Import

## Flow

```
CSV → SalesInvoiceHeadImporter → sales_invoice_heads (staging)
                                        ↓
                               validateAndFlag()
                                        ↓
                               sendOne() / sendMany()
                                        ↓
                            SQL Server (tgu_invoice_import_*)
```

## Validation Checks

| Check | Flag | Logic |
|-------|------|-------|
| Integrity | `is_integrity_valid` | Head has details |
| Retailer | `is_retailer_valid` | Code exists in `tgu_ms_retailer` |
| Terms | `is_terms_valid` | Cash toko → terms=0 |
| Unique | `is_invoice_unique` | Not in RCM yet |
| SKU | `is_sku_valid` | Product exists in master |

## Sync Rules

1. **Pre-check** sebelum insert
2. **Re-check** dalam transaction (race condition)
3. **Insert-only** - tidak update existing data
4. Update `upload_status = 'sent'` setelah berhasil

## Destination Tables

| Table | Purpose |
|-------|---------|
| `tgu_invoice_import_h` | Headers |
| `tgu_invoice_import_d` | Details |
| `TGU_tr_inv_draft_main` | Draft |

## Key Files

- Importer: `app/Filament/Imports/SalesInvoiceHeadImporter.php`
- Service: `app/Services/SalesInvoiceSyncService.php`
- Model: `app/Models/SalesInvoiceHead.php`

## Error Handling

| Error | Solution |
|-------|----------|
| Retailer tidak valid | Check di RCM master |
| Terms tidak valid | Cash toko harus terms=0 |
| Invoice duplikat | Data protected, tidak bisa re-sync |
| SKU tidak valid | Check di ProductBusiness |
