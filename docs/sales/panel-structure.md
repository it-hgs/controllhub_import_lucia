# Sales Panel Structure

## Panel Configuration

| Setting | Value |
|---------|-------|
| **Panel ID** | `sales` |
| **Path** | `/sales` |
| **Brand** | Sales Dashboard |
| **Color** | Emerald |
| **Provider** | `SalesPanelProvider.php` |

## Pages (1)

| Page | Path | Description |
|------|------|-------------|
| `SalesDashboard` | `/sales` | Main dashboard with all KPI widgets |

## Widgets (16)

### Location: `app/Filament/Sales/Widgets/`

| Widget | Category | Description |
|--------|----------|-------------|
| `DashboardFilterWidget` | Filter | Date, area, salesperson filters |
| `SalesKpiWidget` | KPI | Sales value card |
| `SalesTrendChartWidget` | Chart | Sales trend line chart |
| `VisitKpiWidget` | KPI | Visit/call card |
| `NooKpiWidget` | KPI | New Open Outlet card |
| `NooTrendChartWidget` | Chart | NOO trend line chart |
| `NooListWidget` | List | List of new outlets |
| `CollectionKpiWidget` | KPI | Collection rate card |
| `BasketSizeKpiWidget` | KPI | Average basket size |
| `ExtraCallWidget` | KPI | Extra calls tracking |
| `SalespersonLeaderboardWidget` | Leaderboard | Top salesperson ranking |
| `TopCustomersWidget` | List | Top customers by value |
| `TopProductsWidget` | List | Top products by units |
| `TopCollectorsWidget` | Leaderboard | Top collectors ranking |
| `ArAgingChartWidget` | Chart | AR aging donut chart |
| `CreditCashChartWidget` | Chart | Credit vs Cash pie chart |

## Widget Layout

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                        DashboardFilterWidget                                │
│  📅 Date Range    📍 Area    👤 Salesperson    🔄 Refresh                   │
└─────────────────────────────────────────────────────────────────────────────┘

┌───────────────┐ ┌───────────────┐ ┌───────────────┐ ┌───────────────┐
│ SalesKpi      │ │ VisitKpi      │ │ CollectionKpi │ │ BasketSizeKpi │
│ Widget        │ │ Widget        │ │ Widget        │ │ Widget        │
└───────────────┘ └───────────────┘ └───────────────┘ └───────────────┘

┌───────────────┐ ┌───────────────┐ ┌───────────────────────────────────────┐
│ NooKpi        │ │ ExtraCall     │ │ SalesTrendChartWidget                 │
│ Widget        │ │ Widget        │ │                                       │
└───────────────┘ └───────────────┘ └───────────────────────────────────────┘

┌─────────────────────────────────┐ ┌─────────────────────────────────────────┐
│ SalespersonLeaderboardWidget    │ │ TopCustomersWidget                      │
│                                 │ │                                         │
│ 1. Ahmad Rifai    Rp 245.5M     │ │ 1. Toko ABC      Rp 45.2M               │
│ 2. Budi Santoso   Rp 198.2M     │ │ 2. Warung XYZ    Rp 38.1M               │
│ 3. Citra Dewi     Rp 187.8M     │ │ 3. Grosir 123    Rp 32.5M               │
└─────────────────────────────────┘ └─────────────────────────────────────────┘

┌─────────────────────────────────┐ ┌─────────────────────────────────────────┐
│ NooTrendChartWidget             │ │ NooListWidget                           │
│                                 │ │                                         │
│  ╭──────────────╮               │ │ • Toko Baru 1 - Cengkareng - 07 Apr     │
│  │              │               │ │ • Toko Baru 2 - Sunter - 06 Apr         │
│  ╰──────────────╯               │ │ • Toko Baru 3 - Jonggol - 05 Apr        │
└─────────────────────────────────┘ └─────────────────────────────────────────┘

┌───────────────────────┐ ┌───────────────────────┐ ┌─────────────────────────┐
│ ArAgingChartWidget    │ │ CreditCashChartWidget │ │ TopProductsWidget       │
│                       │ │                       │ │                         │
│   ╭───╮               │ │      ╭───╮            │ │ 1. SKU001  5,000 pcs    │
│   │   │               │ │      │   │            │ │ 2. SKU002  4,200 pcs    │
│   ╰───╯               │ │      ╰───╯            │ │ 3. SKU003  3,800 pcs    │
│ 0-30 31-60 61-90 90+  │ │   Cash   Credit       │ │                         │
└───────────────────────┘ └───────────────────────┘ └─────────────────────────┘
```

## File Structure

```
app/Filament/Sales/
├── Pages/
│   └── SalesDashboard.php
├── Resources/
│   └── (auto-discovered)
└── Widgets/
    ├── ArAgingChartWidget.php
    ├── BasketSizeKpiWidget.php
    ├── CollectionKpiWidget.php
    ├── CreditCashChartWidget.php
    ├── DashboardFilterWidget.php
    ├── ExtraCallWidget.php
    ├── NooKpiWidget.php
    ├── NooListWidget.php
    ├── NooTrendChartWidget.php
    ├── SalesKpiWidget.php
    ├── SalespersonLeaderboardWidget.php
    ├── SalesTrendChartWidget.php
    ├── TopCollectorsWidget.php
    ├── TopCustomersWidget.php
    ├── TopProductsWidget.php
    └── VisitKpiWidget.php
```

## Navigation Groups

```php
->navigationGroups([
    'Dashboard',
    'Performance',
    'Customers',
    'Reports',
])
```

## Data Queries

### Sales KPI

```php
// Total sales value
DispatchH::whereBetween('dispatch_date', [$startDate, $endDate])
    ->where('area_code', $areaCode)
    ->sum('dispatch_value');
```

### Visit KPI

```php
// Total visits (effective calls)
DispatchMain::whereBetween('dispatch_date', [$startDate, $endDate])
    ->where('area_code', $areaCode)
    ->count();
```

### NOO KPI

```php
// New outlets this period
Retailer::whereBetween('created_at', [$startDate, $endDate])
    ->where('area_code', $areaCode)
    ->count();
```

### AR Aging

```php
// AR by aging bucket
Retailer::selectRaw("
    CASE 
        WHEN aging_days <= 30 THEN '0-30'
        WHEN aging_days <= 60 THEN '31-60'
        WHEN aging_days <= 90 THEN '61-90'
        ELSE '90+'
    END as bucket,
    SUM(ar_balance) as total
")
->groupBy('bucket')
->get();
```

## Access Control

Panel access diatur via middleware:

```php
->middleware(['auth', 'verified', 'can:access_sales_panel'])
```

| Role | Access Level |
|------|-------------|
| `super_admin` | Full access |
| `sales_manager` | Full access |
| `sales_supervisor` | Area-restricted |
| `salesperson` | Own data only |

## Filter State

Filter state disimpan di session untuk persistensi:

```php
session()->put('sales_filter', [
    'date_range' => [
        'start' => $startDate,
        'end' => $endDate,
    ],
    'area' => $areaCode,
    'salesperson' => $salespersonId,
]);
```

---

**Last Updated:** April 2026
