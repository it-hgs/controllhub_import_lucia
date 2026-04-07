# Sales Panel Documentation

## Overview

Dashboard khusus untuk tim sales dengan focus pada KPI, performance tracking, dan leaderboards.

| Info | Value |
|------|-------|
| **Path** | `/sales` |
| **Color** | Emerald |
| **Purpose** | Sales team KPI dashboard |

> ⚠️ **Note:** Panel ini **hanya untuk view/dashboard**. Fungsi import ada di [Admin Panel](/admin).

## Navigation Structure

```
🏠 Sales Dashboard
│
├── 📈 Dashboard
│   └── Main KPI Overview
│
├── 🎯 Performance
│   ├── Sales KPI
│   ├── Visit KPI
│   ├── Collection KPI
│   └── Basket Size
│
├── 👥 Customers
│   ├── Top Customers
│   ├── NOO (New Open Outlet)
│   └── Customer Segments
│
└── 📊 Reports
    ├── Sales Trend
    ├── AR Aging
    └── Leaderboards
```

## Quick Links

| Document | Description |
|----------|-------------|
| [Panel Structure](panel-structure.md) | Detail struktur panel Sales |
| [KPI Widgets](widgets.md) | Penjelasan semua KPI widgets |

## Main Features

### 📈 Dashboard

Halaman utama dengan semua KPI dalam satu view.

**Filters:**
- Date Range (Today, This Week, This Month, Custom)
- Area (TGU0008, TGU0011, TGU0012, TGU0013)
- Salesperson

### 🎯 Performance KPIs

| KPI | Description | Target |
|-----|-------------|--------|
| **Sales Value** | Total nilai penjualan | Per target period |
| **Visit** | Jumlah kunjungan | Effective call rate |
| **Collection** | Penagihan AR | % collected vs target |
| **Basket Size** | Rata-rata nilai per transaksi | Per outlet type |
| **NOO** | New Open Outlet | Jumlah outlet baru |
| **Extra Call** | Kunjungan tambahan | Bonus productivity |

### 👥 Customer Insights

| Feature | Description |
|---------|-------------|
| **Top Customers** | Ranking customer by sales value |
| **NOO List** | List outlet baru bulan ini |
| **NOO Trend** | Trend pembukaan outlet |

### 📊 Charts & Analysis

| Chart | Description |
|-------|-------------|
| **Sales Trend** | Trend penjualan harian/mingguan |
| **AR Aging** | Aging analysis by bucket |
| **Credit vs Cash** | Breakdown cash/credit sales |

### 🏆 Leaderboards

| Leaderboard | Ranking By |
|-------------|------------|
| **Salesperson** | Total sales value |
| **Top Collectors** | Collection rate |
| **Top Products** | Units sold |

---

## Widgets Overview

### Filter Widget

```
┌──────────────────────────────────────────────────────────────────┐
│  📅 Date Range    📍 Area          👤 Salesperson               │
│  [This Month ▼]   [All Areas ▼]   [All ▼]                       │
└──────────────────────────────────────────────────────────────────┘
```

### KPI Cards

```
┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌─────────────┐
│ 💰 Sales    │ │ 👣 Visit    │ │ 💵 Collect  │ │ 🛒 Basket   │
│   Rp 1.2B   │ │    1,234    │ │    85%      │ │   Rp 450K   │
│   ▲ +12%    │ │   ▲ +5%     │ │   ▼ -3%     │ │   ▲ +8%     │
└─────────────┘ └─────────────┘ └─────────────┘ └─────────────┘
```

### Trend Charts

```
┌──────────────────────────────────────────────────────────────────┐
│  Sales Trend                                                     │
│                                                          ╭───    │
│                                              ╭───────────╯       │
│                          ╭───────────────────╯                   │
│  ────────────────────────╯                                       │
│  1   5   10   15   20   25   30                                 │
└──────────────────────────────────────────────────────────────────┘
```

### Leaderboard

```
┌──────────────────────────────────────────────────────────────────┐
│  🏆 Top Salesperson                                              │
│  ┌────┬──────────────────┬────────────┬───────────┐             │
│  │ #  │ Name             │ Sales      │ Target %  │             │
│  ├────┼──────────────────┼────────────┼───────────┤             │
│  │ 1  │ Ahmad Rifai      │ Rp 245.5M  │ 112%      │             │
│  │ 2  │ Budi Santoso     │ Rp 198.2M  │ 98%       │             │
│  │ 3  │ Citra Dewi       │ Rp 187.8M  │ 95%       │             │
│  └────┴──────────────────┴────────────┴───────────┘             │
└──────────────────────────────────────────────────────────────────┘
```

---

## Access Control

| Role | Access |
|------|--------|
| Sales Manager | Full access |
| Sales Supervisor | Area-restricted |
| Salesperson | Own data only |

---

## Data Sources

| Data | Source | Connection |
|------|--------|------------|
| Sales | `TGU_dispatch_*` | sqlsrv_tgu |
| AR | `tgu_ms_retailer` | sqlsrv_tgu |
| Visit | `dispatch_main` | sqlsrv_tgu |
| Targets | `sales_targets` | mysql |

---

**Last Updated:** April 2026
