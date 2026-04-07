---
description: "Use when asking about business workflows, data flow overview, or need to understand which workflow applies. This is the INDEX/POINTER to specific workflow docs."
applyTo: ""
---

# DOME Workflow Index

Pointer ke workflow docs berdasarkan konteks:

| Data | Workflow | Keywords |
|------|----------|----------|
| Invoice jadi dari sistem lain | `workflow-invoice.instructions.md` | invoice, import CSV, sync |
| Sales Order (butuh approval) | `workflow-so.instructions.md` | SO, ordertake, stock check |
| Customer/Retailer baru | `workflow-customer.instructions.md` | customer, retailer, toko |

## Quick Comparison

| Aspek | Invoice | SO | Customer |
|-------|---------|-----|----------|
| **Staging** | `sales_invoice_heads` | `so_heads` | `customer_imports` |
| **Destination** | `tgu_invoice_import_*` | `tgu_ordertake_*` | `tgu_ms_retailer` |
| **Approval** | ❌ | ✅ | ❌ |
| **Stock Check** | ❌ | ✅ | ❌ |
           ▼              ▼              ▼
     ┌────────────┐ ┌───────────┐ ┌──────────────┐
     │ staging    │ │ so_heads  │ │ customer_    │
     │ _heads     │ │           │ │ imports      │
     └─────┬──────┘ └─────┬─────┘ └──────┬───────┘
           │              │              │
           ▼              ▼              ▼
     ┌────────────────────────────────────────────┐
     │           SQL SERVER (RCM)                 │
     │  ┌──────────┐ ┌──────────┐ ┌───────────┐  │
     │  │invoice_  │ │ordertake_│ │ms_retailer│  │
     │  │import_*  │ │sales_*   │ │           │  │
     │  └──────────┘ └──────────┘ └───────────┘  │
     └────────────────────────────────────────────┘
```

## Detailed Documentation (docs/)

Untuk dokumentasi lengkap dengan flow diagram, table structure, dan code examples:

| Document | Description |
|----------|-------------|
| [`docs/workflow-overview.md`](../../docs/workflow-overview.md) | Overview arsitektur dan semua workflow |
| [`docs/customer_import.md`](../../docs/customer_import.md) | Detail flow Customer Import |
| [`docs/invoice_import.md`](../../docs/invoice_import.md) | Detail flow Sales Invoice Import |
| [`docs/so_import.md`](../../docs/so_import.md) | Detail flow Sales Order Import |
| [`docs/database-schema.md`](../../docs/database-schema.md) | Database schema semua tabel |

## AI Instructions (Quick Reference)

| File | ApplyTo | Purpose |
|------|---------|---------|
| `workflow-customer.instructions.md` | - | Quick ref customer flow |
| `workflow-invoice.instructions.md` | `**/SalesInvoice*` | Quick ref invoice flow |
| `workflow-so.instructions.md` | `**/So*`, `**/VendorSalesOrder*` | Quick ref SO flow |
| `services.instructions.md` | `**/Services/**` | Service guidelines |
| `importers.instructions.md` | `**/Imports/**` | Importer guidelines |
| `sqlserver.instructions.md` | `**/SqlServer/**` | SQL Server model guidelines |
| `filament.instructions.md` | `**/Filament/**` | Filament component guidelines |

## Related Files

- Main Instructions: `.github/copilot-instructions.md`
