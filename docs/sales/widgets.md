# Sales Panel Widgets

## Overview

Sales Panel memiliki 16 widgets yang dibagi dalam beberapa kategori:

| Category | Count | Purpose |
|----------|-------|---------|
| Filter | 1 | Date, area, salesperson filter |
| KPI | 6 | Key performance indicator cards |
| Chart | 4 | Trend dan analysis charts |
| List | 2 | Data lists |
| Leaderboard | 3 | Rankings |

---

## Filter Widget

### DashboardFilterWidget

Widget untuk filter semua data di dashboard.

```php
// Location: app/Filament/Sales/Widgets/DashboardFilterWidget.php
```

**Fields:**

| Filter | Type | Options |
|--------|------|---------|
| Date Range | DatePicker | Today, This Week, This Month, Custom |
| Area | Select | TGU0008, TGU0011, TGU0012, TGU0013, All |
| Salesperson | Select | Dynamic from user role |

**Behavior:**
- Filter state disimpan di session
- Auto-refresh widgets saat filter berubah
- Reset ke default saat page refresh

---

## KPI Widgets

### SalesKpiWidget

Total nilai penjualan periode terpilih.

| Metric | Description |
|--------|-------------|
| **Value** | Sum of dispatch value |
| **Comparison** | vs previous period (%) |
| **Target** | vs sales target (%) |

```php
// Query
DispatchH::whereBetween('date', $range)->sum('value');
```

### VisitKpiWidget

Jumlah kunjungan/effective calls.

| Metric | Description |
|--------|-------------|
| **Total Visits** | Count of dispatch records |
| **Effective Call** | Visits with transaction |
| **EC Rate** | Effective call percentage |

### CollectionKpiWidget

Performance penagihan AR.

| Metric | Description |
|--------|-------------|
| **Collected** | Amount collected this period |
| **Target** | Collection target |
| **Rate** | Collection rate (%) |

### BasketSizeKpiWidget

Rata-rata nilai per transaksi.

| Metric | Description |
|--------|-------------|
| **Average** | Total value / total transactions |
| **By Type** | Cash vs Credit breakdown |

### NooKpiWidget

New Open Outlet tracking.

| Metric | Description |
|--------|-------------|
| **Count** | New outlets this period |
| **Target** | NOO target |
| **Rate** | Achievement (%) |

### ExtraCallWidget

Tracking kunjungan tambahan.

| Metric | Description |
|--------|-------------|
| **Extra Calls** | Calls beyond route |
| **Conversion** | Extra calls with transaction |

---

## Chart Widgets

### SalesTrendChartWidget

Line chart trend penjualan.

```
Chart Type: Line
X-Axis: Date
Y-Axis: Sales Value
Period: Daily/Weekly based on date range
```

**Options:**
- Hover untuk detail per titik
- Click untuk drill-down (future)

### NooTrendChartWidget

Line chart trend NOO.

```
Chart Type: Line/Area
X-Axis: Date
Y-Axis: NOO Count
Period: Daily/Weekly
```

### ArAgingChartWidget

Donut chart AR by aging bucket.

```
Chart Type: Donut/Doughnut
Segments:
  - 0-30 days
  - 31-60 days  
  - 61-90 days
  - 90+ days
```

### CreditCashChartWidget

Pie chart breakdown pembayaran.

```
Chart Type: Pie
Segments:
  - Cash
  - Credit
```

---

## List Widgets

### NooListWidget

List outlet baru terbaru.

| Column | Description |
|--------|-------------|
| Outlet Name | Business name |
| Area | Area code |
| Date | Registration date |
| Salesperson | Who opened |

**Limit:** 10 latest entries

### TopProductsWidget

Top selling products.

| Column | Description |
|--------|-------------|
| SKU | Product code |
| Name | Product name |
| Qty | Units sold |
| Value | Total value |

**Limit:** 10 top products

---

## Leaderboard Widgets

### SalespersonLeaderboardWidget

Ranking salesperson by sales value.

| Column | Description |
|--------|-------------|
| Rank | Position |
| Name | Salesperson name |
| Sales | Total sales value |
| Target % | Achievement percentage |
| Trend | ▲/▼ vs previous period |

**Features:**
- Color coding: Green (>100%), Yellow (80-100%), Red (<80%)
- Medal icons untuk top 3

### TopCustomersWidget

Ranking customer by purchase value.

| Column | Description |
|--------|-------------|
| Rank | Position |
| Customer | Business name |
| Code | Retailer code |
| Value | Total purchase |
| Visits | Visit count |

### TopCollectorsWidget

Ranking by collection performance.

| Column | Description |
|--------|-------------|
| Rank | Position |
| Name | Salesperson name |
| Collected | Total collected |
| Rate | Collection rate (%) |

---

## Widget Refresh

Widgets auto-refresh saat:
1. Filter berubah
2. Page di-reload
3. Manual refresh button clicked

```php
// In widget class
protected static string $pollingInterval = '30s';
```

---

## Widget Permissions

| Widget | Required Permission |
|--------|---------------------|
| All widgets | `view_sales_dashboard` |
| Filter by salesperson | `view_all_salesperson` |
| Leaderboard | `view_leaderboard` |

---

## Customization

### Adding New KPI

1. Create widget class di `app/Filament/Sales/Widgets/`
2. Implement `Widget` interface
3. Add to `SalesDashboard` page widgets array

```php
// In SalesDashboard.php
public function getWidgets(): array
{
    return [
        // ...existing widgets
        NewKpiWidget::class,
    ];
}
```

### Styling

Widgets menggunakan Tailwind CSS classes:
- `bg-emerald-*` untuk positive
- `bg-red-*` untuk negative
- `bg-amber-*` untuk warning

---

**Last Updated:** April 2026
