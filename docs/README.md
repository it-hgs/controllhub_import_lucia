# DOME Documentation

Welcome to **DOME** (Data Operations & Management Enterprise) documentation.

## Panels

DOME has 3 panels for different purposes:

| Panel | Path | Purpose | Docs |
|-------|------|---------|------|
| **Admin** | `/admin` | Main operations (import, monitoring, master data) | [📁 docs/admin](admin/) |
| **Sales** | `/sales` | Sales team KPI dashboard | [📁 docs/sales](sales/) |
| **Developer** | `/developer` | Internal documentation | [📁 docs/developer](developer/) |

---

## Admin Panel (`/admin`)

Main operations panel untuk import data, monitoring, dan master data management.

📁 **Location:** [docs/admin/](admin/)

| Document | Description |
|----------|-------------|
| [Overview](admin/README.md) | Panel overview dan navigation |
| [Panel Structure](admin/panel-structure.md) | Resources, pages, widgets |

### Workflows

| Workflow | Description |
|----------|-------------|
| [Customer Import](admin/workflows/customer-import.md) | Import customer/retailer dari CSV |
| [Invoice Import](admin/workflows/invoice-import.md) | Import invoice dari CSV |
| [SO Import](admin/workflows/so-import.md) | Import Sales Order dengan validasi |

---

## Sales Panel (`/sales`)

Dashboard khusus untuk tim sales dengan focus pada KPI dan performance.

📁 **Location:** [docs/sales/](sales/)

| Document | Description |
|----------|-------------|
| [Overview](sales/README.md) | Panel overview dan features |
| [Panel Structure](sales/panel-structure.md) | Pages dan widgets |
| [Widgets](sales/widgets.md) | Detail semua KPI widgets |

---

## Developer Panel (`/developer`)

Panel untuk dokumentasi internal dan debugging.

📁 **Location:** [docs/developer/](developer/)

| Document | Description |
|----------|-------------|
| [Overview](developer/README.md) | Panel overview |
| [Panel Structure](developer/panel-structure.md) | Resources dan pages |

---

## Shared Documentation

| Document | Description |
|----------|-------------|
| [Database Schema](database-schema.md) | Schema database MySQL dan SQL Server |
| [Workflow Overview](workflow-overview.md) | Overview arsitektur semua workflow |

---

## Quick Links by Flow

| Flow | Staging | Destination | Docs |
|------|---------|-------------|------|
| Invoice | `sales_invoice_heads` | `tgu_invoice_import_*` | [Invoice Import](admin/workflows/invoice-import.md) |
| Sales Order | `vendor_sales_order_h` | `TGU_tr_ordertake_*` | [SO Import](admin/workflows/so-import.md) |
| Customer | `customer_imports` | `tgu_ms_retailer` | [Customer Import](admin/workflows/customer-import.md) |

---

## Directory Structure

```
docs/
├── README.md                    # <- You are here
├── admin/                       # Admin Panel docs
│   ├── README.md
│   ├── panel-structure.md
│   └── workflows/
│       ├── customer-import.md
│       ├── invoice-import.md
│       └── so-import.md
├── sales/                       # Sales Panel docs
│   ├── README.md
│   ├── panel-structure.md
│   └── widgets.md
├── developer/                   # Developer Panel docs
│   ├── README.md
│   └── panel-structure.md
├── database-schema.md           # Shared
└── workflow-overview.md         # Shared
```

---

## For AI/Copilot

AI Instructions ada di `.github/instructions/`

---

## Author

Hagi Ihsan - [GitHub](https://github.com/hagiik)
