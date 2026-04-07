# Admin Panel Documentation

## Overview

Panel utama DOME untuk operasional: import data, monitoring, dan master data management.

| Info | Value |
|------|-------|
| **Path** | `/admin` |
| **Color** | Blue |
| **Purpose** | Main operations panel |

## Navigation Structure

```
🏠 Dashboard
│
├── 📦 Vendor SO & Draft Ready
│   ├── VendorSoDashboard
│   ├── SoTracking
│   ├── SalesOrderH/D Resource
│   ├── InvoiceReadyH/D Resource
│   ├── SkuHistory Resource
│   └── SoRejected Resource
│
├── 📄 Invoice Management
│   └── Cekremaks Resource
│
├── 💰 Finance
│   ├── ArDashboard
│   ├── ArCustomerList
│   ├── ArCustomer Resource
│   └── PaymentHistory Resource
│
├── 📊 Analytics
│   ├── VendorAnalyticsDashboard
│   ├── SalesAnalytics
│   └── CustomerAnalytics
│
├── 🏭 Warehouse
│   ├── StockDashboard
│   ├── StockRealtime
│   ├── SkuTracking
│   ├── DispatchDashboard
│   └── DispatchMonitoring Resource
│
├── 📍 PJP Management
│   └── PjpAssignment Resource
│
├── 👥 Customer Management
│   └── CustomerImport Resource
│
├── 📁 Master Data
│   ├── Retailer Resource
│   └── SkuReplacement Resource
│
├── ⚙️ App Settings
│   ├── User Resource
│   ├── Role Resource (Shield)
│   └── ActivityLog Resource
│
└── ❓ Bantuan
    └── TutorialImport
```

## Quick Links

### Workflows

| Document | Description |
|----------|-------------|
| [Customer Import](workflows/customer-import.md) | Import customer/retailer dari CSV |
| [Invoice Import](workflows/invoice-import.md) | Import invoice dari CSV |
| [SO Import](workflows/so-import.md) | Import Sales Order dengan validasi |

### References

| Document | Description |
|----------|-------------|
| [Panel Structure](panel-structure.md) | Detail struktur panel Admin |
| [Database Schema](../database-schema.md) | Schema database |

## Features by Navigation Group

### 📦 Vendor SO & Draft Ready

Import dan tracking Sales Order dari vendor.

| Feature | Type | Description |
|---------|------|-------------|
| VendorSoDashboard | Page | Overview SO imports |
| SoTracking | Page | Track SO status |
| SalesOrderH Resource | Resource | Manage SO headers |
| SalesOrderD Resource | Resource | Manage SO details |
| InvoiceReadyH Resource | Resource | Ready invoices |
| SkuHistory Resource | Resource | SKU history |
| SoRejected Resource | Resource | Rejected SOs |

**Workflow:** [SO Import](workflows/so-import.md)

### 📄 Invoice Management

Import dan validasi invoice langsung.

| Feature | Type | Description |
|---------|------|-------------|
| Cekremaks Resource | Resource | Compare CSV vs RCM |

**Workflow:** [Invoice Import](workflows/invoice-import.md)

### 💰 Finance

AR (Account Receivable) dan payment tracking.

| Feature | Type | Description |
|---------|------|-------------|
| ArDashboard | Page | AR summary |
| ArCustomerList | Page | List AR per customer |
| ArCustomer Resource | Resource | AR management |
| PaymentHistory Resource | Resource | Payment history |

### 📊 Analytics

Dashboard analitik untuk berbagai metrics.

| Feature | Type | Description |
|---------|------|-------------|
| VendorAnalyticsDashboard | Page | Vendor performance |
| SalesAnalytics | Page | Sales analysis |
| CustomerAnalytics | Page | Customer analysis |

### 🏭 Warehouse

Stock monitoring dan dispatch tracking.

| Feature | Type | Description |
|---------|------|-------------|
| StockDashboard | Page | Stock overview |
| StockRealtime | Page | Real-time stock |
| SkuTracking | Page | Track SKU movement |
| DispatchDashboard | Page | Dispatch overview |
| DispatchMonitoring Resource | Resource | Monitor dispatch |

### 👥 Customer Management

Import dan manage customer data.

| Feature | Type | Description |
|---------|------|-------------|
| CustomerImport Resource | Resource | Import customers |

**Workflow:** [Customer Import](workflows/customer-import.md)

### 📁 Master Data

Master data management (mostly read from RCM).

| Feature | Type | Description |
|---------|------|-------------|
| Retailer Resource | Resource | View retailers (SQL Server) |
| SkuReplacement Resource | Resource | Manage SKU replacements |

### ⚙️ App Settings

User dan permission management via Filament Shield.

| Feature | Type | Description |
|---------|------|-------------|
| User Resource | Resource | Manage users |
| Role Resource | Resource | Manage roles (Shield) |
| ActivityLog Resource | Resource | View activity logs |

---

## Widgets

### Dashboard Widgets

| Widget | Purpose |
|--------|---------|
| ClockWidget | Current time |
| AccountWidget | User info |

### Vendor SO Widgets

| Widget | Purpose |
|--------|---------|
| VendorSoDailyImportWidget | Daily import stats |
| VendorSoFlowChartWidget | Flow visualization |
| VendorSoRejectedByStoreWidget | Rejected by store |
| VendorSoRejectedSkuWidget | Rejected SKUs |
| VendorSoRejectionTypeWidget | Rejection types |
| VendorSoStatsWidget | SO statistics |

### Finance Widgets

| Widget | Purpose |
|--------|---------|
| ArSummaryWidget | AR summary |
| ArByStoreTypeWidget | AR by store type |
| ArTopCustomersWidget | Top AR customers |
| CollectionPerformanceWidget | Collection rate |
| PaymentMethodWidget | Payment breakdown |
| PaymentSourceWidget | Payment source |

### Analytics Widgets

| Widget | Purpose |
|--------|---------|
| CustomerOverviewWidget | Customer overview |
| CustomerSegmentWidget | Customer segmentation |
| PaymentAgingWidget | Payment aging |
| SalesByCityWidget | Sales by city |
| SalesBySalespersonWidget | Sales by salesperson |
| SalesComparisonWidget | Period comparison |
| SalesTrendWidget | Sales trend |
| TopCustomersWidget | Top customers |
| TopProductsWidget | Top products |

---

**Last Updated:** April 2026
