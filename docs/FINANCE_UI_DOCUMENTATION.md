# Finance UI Documentation

**Last Updated:** 2026-01-21

## Overview

Finance UI adalah modul Filament untuk visualisasi dan manajemen AR (Account Receivable) dan Payment History. Modul ini menggunakan **Page-based approach** dengan Livewire karena Filament 4 Resource membutuhkan Eloquent Builder, sedangkan kita menggunakan raw Query Builder untuk SQL Server (`sqlsrv_tgu`).

## Architecture

```
app/Filament/
├── Pages/
│   ├── ArDashboard.php           # Dashboard utama AR
│   ├── ArCustomerList.php        # List AR per customer (Page-based)
│   ├── ArCustomerDetail.php      # Detail customer dengan payment history
│   └── PaymentHistoryList.php    # List payment history (Page-based)
├── Widgets/
│   ├── ArSummaryWidget.php       # Stats overview
│   ├── ArByStoreTypeWidget.php   # Chart by store type
│   ├── CollectionPerformanceWidget.php  # Bar chart collection
│   ├── PaymentMethodWidget.php   # Pie chart payment method
│   ├── PaymentSourceWidget.php   # Stats by source (Driver/Sales/Direct)
│   └── ArTopCustomersWidget.php  # Top 10 outstanding customers
└── Resources/
    ├── ArCustomers/ (disabled)   # Old resource - deprecated
    └── PaymentHistory/ (disabled) # Old resource - deprecated

resources/views/filament/
├── pages/
│   ├── ar-customer-list.blade.php
│   ├── ar-customer-detail.blade.php
│   └── payment-history-list.blade.php
└── widgets/
    └── ar-top-customers-widget.blade.php
```

## Navigation Structure

```
Finance (Navigation Group)
├── AR Dashboard        → /admin/ar-dashboard
├── AR per Customer     → /admin/ar-customers
└── Payment History     → /admin/payment-history
```

---

## Pages

### 1. AR Dashboard (`ArDashboard.php`)

**URL:** `/admin/ar-dashboard`

**Description:** Dashboard utama yang menampilkan ringkasan AR dan collection performance.

**Widgets:**
| Widget | Position | Description |
|--------|----------|-------------|
| ArSummaryWidget | Header | Total Outstanding, Total Customers, Avg per Customer |
| PaymentSourceWidget | Header | Stats by Driver/Sales/Direct |
| ArByStoreTypeWidget | Body | Doughnut chart: Credit vs Cash outstanding |
| CollectionPerformanceWidget | Body | Bar chart: Collection by source per month |
| PaymentMethodWidget | Body | Pie chart: Cash, Giro, Transfer, Dompet |
| ArTopCustomersWidget | Footer | Table: Top 10 customers with highest outstanding |

**Code:**
```php
protected function getHeaderWidgets(): array
{
    return [
        ArSummaryWidget::class,
        PaymentSourceWidget::class,
    ];
}

protected function getFooterWidgets(): array
{
    return [
        ArByStoreTypeWidget::class,
        CollectionPerformanceWidget::class,
        PaymentMethodWidget::class,
        ArTopCustomersWidget::class,
    ];
}
```

---

### 2. AR Customer List (`ArCustomerList.php`)

**URL:** `/admin/ar-customers`

**Description:** Daftar AR per customer dengan fitur tabs, sorting, dan filtering.

**Features:**

#### Tabs
| Tab | Filter | Badge |
|-----|--------|-------|
| Semua | All customers | Total count |
| Credit | `sales_attribute = 'Credit'` | Credit count |
| Cash | `sales_attribute = 'Cash'` | Cash count |
| Over Limit | `credit_limit - outstanding < 0` | Over limit count |

#### Sorting Options
| Option | Column | Description |
|--------|--------|-------------|
| Outstanding | `SUM(inv_value - inv_valuepay)` | Default, Descending |
| Retailer Code | `inv_retailer_code` | Alphabetical |
| Nama Toko | `business_name` | Alphabetical |
| Jumlah Invoice | `COUNT(*)` | Number of unpaid invoices |
| Credit Limit | `credit_limit` | Credit limit amount |
| Sisa Limit | `credit_limit - outstanding` | Remaining limit |

#### Filters
| Filter | Type | Description |
|--------|------|-------------|
| Min Outstanding | Number input | Minimum outstanding amount |
| Max Outstanding | Number input | Maximum outstanding amount |

#### URL Parameters (Bookmarkable)
```
/admin/ar-customers?activeTab=credit&sortBy=outstanding&sortDirection=desc&filterMinOutstanding=5000000
```

**Properties:**
```php
#[Url] public string $activeTab = 'all';
#[Url] public string $search = '';
#[Url] public int $perPage = 25;
#[Url] public string $sortBy = 'outstanding';
#[Url] public string $sortDirection = 'desc';
#[Url] public string $filterMinOutstanding = '';
#[Url] public string $filterMaxOutstanding = '';
```

**Query Logic:**
```php
$query = DB::connection('sqlsrv_tgu')->table('tgu_tr_invoice_d as inv')
    ->leftJoin('tgu_ms_retailer as r', 'inv.inv_retailer_code', '=', 'r.code')
    ->select([
        'inv.inv_retailer_code',
        'r.business_name',
        DB::raw("ISNULL(r.sales_attribute, 'Unknown') as tipe_toko"),
        'r.credit_limit',
        DB::raw('COUNT(*) as invoice_count'),
        DB::raw('SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) as outstanding'),
        DB::raw('ISNULL(r.credit_limit, 0) - SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) as sisa_limit'),
    ])
    ->where('inv.inv_statuspay', '01')
    ->groupBy('inv.inv_retailer_code', 'r.business_name', 'r.sales_attribute', 'r.credit_limit');
```

---

### 3. AR Customer Detail (`ArCustomerDetail.php`)

**URL:** `/admin/ar-customer-detail/{record}`

**Description:** Detail lengkap AR untuk satu customer, termasuk outstanding invoices dan payment history.

**Sections:**

#### Customer Information
- Retailer Code
- Business Name
- Store Type (Badge: Credit=danger, Cash=success)
- Credit Limit

#### Outstanding Summary
| Metric | Description |
|--------|-------------|
| Unpaid Invoices | Count of invoices with `inv_statuspay = '01'` |
| Total Invoice | Sum of `inv_value` |
| Partial Paid | Sum of `inv_valuepay` |
| Outstanding | `inv_value - inv_valuepay` (highlighted in red) |

#### Payment Collection Summary
- Breakdown by source: Driver, Sales, Direct
- Payment count and total per source

#### Outstanding Invoices Table
| Column | Description |
|--------|-------------|
| Invoice Number | `inv_invoice_number` |
| Date | `inv_invoice_date` |
| Invoice Value | `inv_value` |
| Paid | `inv_valuepay` |
| Outstanding | `inv_value - inv_valuepay` |

#### Payment History Table (Last 50)
| Column | Description |
|--------|-------------|
| Invoice | `inv_invoice_number` |
| Date | `inv_invoice_date` |
| Source | Badge: Driver/Sales/Direct |
| Method | Badge: `inv_type` |
| Cash | `value_faktur_cash` |
| Giro | `inv_value_giro` |

---

### 4. Payment History List (`PaymentHistoryList.php`)

**URL:** `/admin/payment-history`

**Description:** Daftar semua payment dengan breakdown by source dan method.

**Features:**

#### Summary Cards
Cards showing totals per payment source:
- Driver: Cash + Giro totals
- Sales: Cash + Giro totals
- Direct: Cash + Giro totals

#### Tabs
| Tab | Filter | Color |
|-----|--------|-------|
| Semua | All payments | Primary |
| Driver | `invsales_from = 'Driver'` | Success (green) |
| Sales | `invsales_from = 'Sales'` | Info (blue) |
| Direct/Legacy | `invsales_from IS NULL OR ''` | Warning (yellow) |

#### Table Columns
| Column | Source | Description |
|--------|--------|-------------|
| Invoice | `inv_invoice_number` | Invoice number |
| Retailer | `inv_retailer_code` | Link to customer detail |
| Nama Toko | `business_name` | Store name |
| Date | `inv_invoice_date` | Payment date |
| Source | `invsales_from` | Badge |
| Type | `inv_type` | Badge |
| Cash | `value_faktur_cash` | Cash amount |
| Giro | `inv_value_giro` | Giro amount |
| Total | Cash + Giro | Total payment |

---

## Widgets

### ArSummaryWidget

**Type:** StatsOverviewWidget

**Stats:**
1. **Total Outstanding** - Sum of all unpaid invoices
2. **Total Customers** - Distinct retailers with outstanding
3. **Avg per Customer** - Outstanding / Customer count

**Query:**
```php
DB::connection('sqlsrv_tgu')->table('tgu_tr_invoice_d')
    ->select([
        DB::raw('SUM(inv_value - ISNULL(inv_valuepay, 0)) as total_outstanding'),
        DB::raw('COUNT(DISTINCT inv_retailer_code) as total_customers'),
    ])
    ->where('inv_statuspay', '01')
    ->first();
```

---

### PaymentSourceWidget

**Type:** StatsOverviewWidget

**Stats:**
1. **Driver Collection** - Payments from drivers (count & total)
2. **Sales Collection** - Payments from sales team (count & total)
3. **Direct/Legacy** - Direct payments without source (count & total)

**Query:**
```php
DB::connection('sqlsrv_tgu')->table('tgu_tr_invsales_pay_d')
    ->select([
        'invsales_from',
        DB::raw('COUNT(*) as payment_count'),
        DB::raw('SUM(ISNULL(value_faktur_cash, 0) + ISNULL(inv_value_giro, 0)) as total_paid'),
    ])
    ->groupBy('invsales_from')
    ->get();
```

---

### ArByStoreTypeWidget

**Type:** ChartWidget (Doughnut)

**Data:** Outstanding grouped by `sales_attribute` (Credit/Cash)

---

### CollectionPerformanceWidget

**Type:** ChartWidget (Bar)

**Data:** Monthly collection comparison between Driver and Sales

---

### PaymentMethodWidget

**Type:** ChartWidget (Pie)

**Data:** Payment breakdown by `inv_type` (Cash, Giro, Transfer, Dompet)

---

### ArTopCustomersWidget

**Type:** Custom Widget with Blade view

**Data:** Top 10 customers with highest outstanding amount

**View:** `resources/views/filament/widgets/ar-top-customers-widget.blade.php`

---

## Database Queries

### Outstanding Calculation
```sql
SELECT 
    inv_retailer_code,
    r.business_name,
    r.sales_attribute as tipe_toko,
    r.credit_limit,
    COUNT(*) as invoice_count,
    SUM(inv_value - ISNULL(inv_valuepay, 0)) as outstanding,
    ISNULL(r.credit_limit, 0) - SUM(inv_value - ISNULL(inv_valuepay, 0)) as sisa_limit
FROM tgu_tr_invoice_d inv
LEFT JOIN tgu_ms_retailer r ON inv.inv_retailer_code = r.code
WHERE inv_statuspay = '01'
GROUP BY inv_retailer_code, r.business_name, r.sales_attribute, r.credit_limit
ORDER BY outstanding DESC
```

### Payment by Source
```sql
SELECT 
    ISNULL(invsales_from, 'Direct') as source,
    COUNT(*) as payment_count,
    SUM(ISNULL(value_faktur_cash, 0)) as total_cash,
    SUM(ISNULL(inv_value_giro, 0)) as total_giro
FROM tgu_tr_invsales_pay_d
GROUP BY invsales_from
```

### Over Limit Count
```sql
SELECT COUNT(*) as cnt FROM (
    SELECT inv_retailer_code
    FROM tgu_tr_invoice_d inv
    LEFT JOIN tgu_ms_retailer r ON inv.inv_retailer_code = r.code
    WHERE inv_statuspay = '01'
    GROUP BY inv_retailer_code, r.credit_limit
    HAVING ISNULL(r.credit_limit, 0) - SUM(inv_value - ISNULL(inv_valuepay, 0)) < 0
) as over_limit
```

---

## Key Tables Used

| Table | Records | Purpose |
|-------|---------|---------|
| `tgu_tr_invoice_d` | 347K | Outstanding source (inv_statuspay='01') |
| `tgu_ms_retailer` | 13K | Customer master (credit_limit, sales_attribute) |
| `tgu_tr_invsales_pay_d` | 1.06M | Payment history master |

---

## Technical Notes

### Why Page-based instead of Resource?

Filament 4 Resource requires **Eloquent Builder**, but we use **raw Query Builder** for SQL Server connection. Using Resource would cause this error:

```
Filament\Tables\Table::applyQueryScopes(): Argument #1 ($query) must be of type 
Illuminate\Database\Eloquent\Builder, Illuminate\Database\Query\Builder given
```

**Solution:** Use Filament Page with custom Blade views and Livewire for full control over queries.

### URL Persistence

All filter/sort parameters use `#[Url]` attribute for:
- Bookmarkable URLs
- Shareable links with filters
- Browser back/forward navigation support

### Livewire Features Used
- `WithPagination` - Built-in pagination
- `#[Computed]` - Cached computed properties
- `#[Url]` - URL query string binding
- `wire:model.live.debounce` - Real-time search with debounce

---

## Routes

| Route | Name | Handler |
|-------|------|---------|
| `GET /admin/ar-dashboard` | `filament.admin.pages.ar-dashboard` | ArDashboard |
| `GET /admin/ar-customers` | `filament.admin.pages.ar-customers` | ArCustomerList |
| `GET /admin/ar-customer-detail/{record}` | `filament.admin.pages.ar-customer-detail.{record}` | ArCustomerDetail |
| `GET /admin/payment-history` | `filament.admin.pages.payment-history` | PaymentHistoryList |

---

## Styling

### Badge Colors
| Value | Color |
|-------|-------|
| Credit | `danger` (red) |
| Cash | `success` (green) |
| CASH/ TRANSFER | `info` (blue) |
| Driver | `success` (green) |
| Sales | `info` (blue) |
| Direct/NONE | `warning` (yellow) |
| Unknown | `gray` |

### Number Formatting
- Currency: `Rp {{ number_format($value, 0, ',', '.') }}`
- Count: `{{ number_format($count) }}`

### Conditional Styling
```blade
<td class="{{ $customer->sisa_limit < 0 ? 'text-danger-600 font-bold' : 'text-success-600' }}">
    Rp {{ number_format($customer->sisa_limit, 0, ',', '.') }}
</td>
```
