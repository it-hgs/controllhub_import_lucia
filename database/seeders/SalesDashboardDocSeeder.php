<?php

namespace Database\Seeders;

use App\Models\DomeDocTable;
use App\Models\DomeDocWorkflow;
use App\Models\DomeDocConcept;
use App\Models\DomeDocErd;
use Illuminate\Database\Seeder;

class SalesDashboardDocSeeder extends Seeder
{
    public function run(): void
    {
        $this->info('📊 Seeding Sales Dashboard documentation...');

        // =====================================================
        // CONCEPT DOCUMENTATION
        // =====================================================

        DomeDocConcept::updateOrCreate(
            ['slug' => 'sales-dashboard-caching-strategy'],
            [
                'title' => 'Sales Dashboard Caching Strategy',
                'category' => 'architecture',
                'summary' => 'Multi-layer caching for high-performance sales dashboard with real-time feel',
                'context' => <<<'MD'
## Problem

Sales dashboard queries aggregate large datasets (millions of invoices):
- Direct SQL Server queries too slow (5-10 seconds)
- Real-time calculation impacts database performance
- Multiple users accessing simultaneously causes load spikes
- Mobile users need fast response times

## Business Need

1. **Performance** - Dashboard loads in <3 seconds
2. **Scalability** - Handle 50+ concurrent users
3. **Freshness** - Data updated every 15 minutes (acceptable lag)
4. **Reliability** - No database timeout errors
MD,
                'solution' => <<<'MD'
## Solution: Three-Layer Cache

```
Layer 1: Application Cache (Redis) - TTL 15min
         ↓
Layer 2: Database Cache Table - Expires timestamp
         ↓
Layer 3: SQL Server Direct Query - Fallback only
```

### Layer 1: Application Cache (Redis/Memcached)
- **Purpose**: Ultra-fast in-memory retrieval
- **TTL**: 15 minutes for KPIs and charts, 5 minutes for recent transactions
- **Keys**: `sales:kpi:{filters_hash}`, `sales:trend:{date_range}:{filters}`
- **Size**: ~50MB for typical usage
- **Invalidation**: Manual refresh button, or auto on target update

### Layer 2: Database Cache Table
- **Purpose**: Persistent cache for complex aggregations
- **Table**: `sales_dashboard_cache`
- **Benefits**: Survives Redis restart, can be queried/analyzed
- **Cleanup**: Daily job removes expired entries

### Layer 3: Direct Query (Fallback)
- **Purpose**: Cache miss or forced refresh
- **Optimization**: Database views, indexes, query optimization
- **After Query**: Result stored in Layer 1 and Layer 2
MD,
                'implementation' => <<<'MD'
## Implementation

### Service Method Example
```php
public function getDashboardKPIs($filters)
{
    $cacheKey = 'sales:kpi:' . md5(serialize($filters));
    
    // Try Layer 1: Redis
    if ($cached = cache()->get($cacheKey)) {
        return $cached;
    }
    
    // Try Layer 2: Database cache
    $dbCache = SalesDashboardCache::where('cache_key', $cacheKey)
        ->where('expires_at', '>', now())
        ->first();
    
    if ($dbCache) {
        cache()->put($cacheKey, $dbCache->cache_data, 900); // 15 min
        return $dbCache->cache_data;
    }
    
    // Layer 3: Calculate from source
    $data = $this->calculateKPIsFromDatabase($filters);
    
    // Store in both layers
    cache()->put($cacheKey, $data, 900);
    SalesDashboardCache::create([
        'cache_key' => $cacheKey,
        'cache_data' => $data,
        'period_type' => 'daily',
        'expires_at' => now()->addMinutes(15),
    ]);
    
    return $data;
}
```

### Background Job (Warm-Up Cache)
```php
// UpdateSalesDashboardCache.php job runs every 15 minutes
- Pre-calculate common filter combinations
- Warm up cache before peak hours (07:00-09:00)
- Update achievement percentages
```

### Cache Invalidation Strategy
- **On target update**: Invalidate related caches
- **On manual refresh**: Clear specific user's filter cache
- **Daily**: Full cache warm-up at 06:00
MD,
            ]
        );

        DomeDocConcept::updateOrCreate(
            ['slug' => 'sales-dashboard-kpi-design'],
            [
                'title' => 'Sales Dashboard KPI Design Pattern',
                'category' => 'pattern',
                'summary' => 'Effective KPI card design with comparison metrics for quick insights',
                'context' => <<<'MD'
## Goal

Sales team should understand performance in <5 seconds:
- Current status (absolute value)
- Trend (up/down)
- Comparison (vs yesterday/last month/target)
- Achievement level (color-coded)
MD,
                'solution' => <<<'MD'
## KPI Card Pattern

Each KPI card contains 4 elements:

### 1. Primary Metric (Large, Bold)
- Today: Rp 145,200,000
- MTD: Rp 2,450,000,000
- YTD: Rp 4,850,000,000

### 2. Trend Indicator (Icon + Percentage)
- ↑ 12.5% (green) - improvement
- ↓ 5.2% (red) - decline
- → 0.3% (gray) - flat

### 3. Comparison Basis
- "vs Yesterday"
- "vs Last Month Same Period"
- "YoY Growth"

### 4. Target Achievement (Progress Bar or %)
- 🎯 85% of Daily Target
- Color: Green (≥100%), Yellow (80-99%), Red (<80%)

## Visual Hierarchy
```
┌─────────────────────────────────┐
│ 💰 Sales Today         [icon]  │  ← Label
│                                 │
│ Rp 145,200,000                  │  ← PRIMARY (48px, bold)
│                                 │
│ ↑ 12.5% vs Yesterday            │  ← Trend (24px, green)
│                                 │
│ 🎯 85% of Daily Target          │  ← Achievement (18px)
│ [████████████░░░░░░░]           │  ← Progress bar
└─────────────────────────────────┘
```
MD,
                'implementation' => <<<'MD'
## Filament Widget Implementation

```php
// SalesKpiWidget.php
protected function getCards(): array
{
    return [
        Card::make('Sales Today', $this->formatCurrency($todaySales))
            ->description($this->getTrendText($change, 'vs Yesterday'))
            ->descriptionIcon($change >= 0 ? 'heroicon-s-arrow-trending-up' : 'heroicon-s-arrow-trending-down')
            ->descriptionColor($change >= 0 ? 'success' : 'danger')
            ->chart($sparklineData)
            ->extraAttributes([
                'class' => $achievementClass, // bg-success-50, bg-warning-50, bg-danger-50
            ]),
    ];
}
```

## Best Practices
- Use sparkline charts in background for trend visualization
- Animate value changes (count-up effect)
- Update via polling every 5 minutes
- Click to drill down to details
MD,
            ]
        );

        DomeDocConcept::updateOrCreate(
            ['slug' => 'sales-dashboard-permissions'],
            [
                'title' => 'Sales Dashboard Row-Level Security',
                'category' => 'rule',
                'summary' => 'Enforce data visibility based on user role and organizational hierarchy',
                'context' => <<<'MD'
## Requirement

Different roles see different data scopes:
- **Director**: All branches, all salespeople
- **Sales Manager**: All branches, all salespeople
- **Branch Manager**: Own branch only
- **Salesperson**: Own sales only
- **Finance**: All data (read-only)
MD,
                'solution' => <<<'MD'
## Implementation: Query Scope

### Service Layer Filtering
```php
// SalesDashboardService.php
protected function applyScopeFilters($query, $user)
{
    if ($user->hasRole('director') || $user->hasRole('sales-manager')) {
        // No restrictions - see all data
        return $query;
    }
    
    if ($user->hasRole('branch-manager')) {
        // Filter by user's branch
        return $query->where('branch_id', $user->branch_id);
    }
    
    if ($user->hasRole('salesperson')) {
        // Filter by user's own data
        return $query->where('salesperson_id', $user->salesperson_id);
    }
    
    // Default: no data
    return $query->whereRaw('1 = 0');
}
```

### Filament Policy
```php
// SalesDashboardPolicy.php
public function viewAny(User $user)
{
    return $user->can('view-sales-dashboard');
}

public function viewBranchData(User $user, $branchId)
{
    if ($user->hasRole(['director', 'sales-manager'])) {
        return true;
    }
    
    if ($user->hasRole('branch-manager')) {
        return $user->branch_id === $branchId;
    }
    
    return false;
}
```

### Filter Panel Restrictions
- Branch managers: Branch dropdown disabled (auto-selected)
- Salespeople: Both branch and salesperson dropdowns disabled
- Hide sensitive metrics (profit margin) from salespeople
MD,
            ]
        );

        // =====================================================
        // WORKFLOW DOCUMENTATION
        // =====================================================

        DomeDocWorkflow::updateOrCreate(
            ['slug' => 'sales-dashboard-data-flow'],
            [
                'title' => 'Sales Dashboard Data Flow',
                'summary' => 'End-to-end data flow from SQL Server to user browser with caching layers',
                'trigger' => <<<'MD'
## Triggers

- User opens sales dashboard page
- User applies filters and clicks "Apply"
- User clicks refresh button
- Background job runs every 15 minutes
- User exports dashboard to Excel/PDF
MD,
                'steps' => <<<'MD'
## Data Flow Steps

### 1. User Request
**User Action:**
- Navigate to `/sales-dashboard`
- Select filters (date range, branch, salesperson)
- Click "Apply" or auto-submit

**System:**
- Validate filter inputs
- Generate cache key from filters hash
- Check user permissions (row-level security)

### 2. Cache Check (Layer 1: Redis)
**System Process:**
```php
$cacheKey = "sales:dashboard:{$filterHash}:{$userId}";
$ttl = 900; // 15 minutes

if ($cached = Cache::get($cacheKey)) {
    return response()->json($cached);
}
```

**If Cache Hit:**
- Return data immediately (< 100ms response)
- Log cache hit for monitoring

**If Cache Miss:**
- Proceed to Layer 2

### 3. Database Cache Check (Layer 2)
**System Process:**
```php
$dbCache = SalesDashboardCache::where('cache_key', $cacheKey)
    ->where('expires_at', '>', now())
    ->first();

if ($dbCache) {
    Cache::put($cacheKey, $dbCache->cache_data, $ttl);
    return $dbCache->cache_data;
}
```

**If Cache Hit:**
- Load from database (~500ms)
- Store in Redis for next request
- Return to user

**If Cache Miss:**
- Proceed to Layer 3

### 4. SQL Server Query (Layer 3)
**System Process:**
```php
// Query with optimized views and indexes
$kpis = DB::connection('sqlsrv_tgu')
    ->table('v_daily_sales_summary')
    ->whereBetween('sale_date', [$startDate, $endDate])
    ->where('branch_id', $branchId)
    ->selectRaw('
        SUM(total_sales) as total,
        COUNT(DISTINCT customer_id) as customers,
        AVG(avg_invoice_value) as avg_value
    ')
    ->first();
```

**Optimizations:**
- Use database views (pre-aggregated data)
- Use indexed columns in WHERE clause
- Limit date ranges (max 1 year)
- Use pagination for large result sets

### 5. Data Transformation
**System Process:**
- Calculate derived metrics (growth %, achievement %)
- Format currency values
- Generate trend indicators (↑↓→)
- Prepare chart data series

**Example:**
```php
$todaySales = $kpis->total;
$yesterdaySales = $this->getYesterdaySales($filters);
$changePercent = (($todaySales - $yesterdaySales) / $yesterdaySales) * 100;
$trendIcon = $changePercent >= 0 ? '↑' : '↓';
```

### 6. Store in Cache (Both Layers)
**System Process:**
```php
// Store in Redis (Layer 1)
Cache::put($cacheKey, $dashboardData, $ttl);

// Store in Database (Layer 2)
SalesDashboardCache::create([
    'cache_key' => $cacheKey,
    'cache_data' => $dashboardData,
    'period_type' => 'daily',
    'filter_hash' => $filterHash,
    'expires_at' => now()->addMinutes(15),
]);
```

### 7. Return to Frontend
**Response Format:**
```json
{
    "kpis": {
        "today": {"value": 145200000, "change": 12.5, "trend": "up"},
        "mtd": {"value": 2450000000, "change": 8.3, "trend": "up"},
        "ytd": {"value": 4850000000, "change": 15.2, "trend": "up"}
    },
    "charts": {
        "trend": {"labels": [...], "data": [...]},
        "branches": {"labels": [...], "data": [...]}
    },
    "cached_at": "2026-02-18T10:30:00Z",
    "expires_at": "2026-02-18T10:45:00Z"
}
```

### 8. Frontend Rendering
**Livewire/Filament:**
- Render KPI cards with animations
- Initialize ApexCharts with data
- Populate data tables
- Show "Last updated" timestamp
- Enable polling (auto-refresh every 5 minutes)

### 9. Background Cache Warm-Up
**Scheduled Job (Every 15 minutes):**
```php
// UpdateSalesDashboardCache.php
- Calculate common filter combinations
- Pre-warm cache for all branches
- Update target achievement calculations
- Clean up expired cache entries
```

**Runs at:**
- Every 15 minutes: `:00, :15, :30, :45`
- Peak hours prioritized: 07:00-17:00

## Error Handling

### SQL Server Connection Error
- Retry 3 times with exponential backoff
- If still fails: Return cached data with warning banner
- Log error for monitoring
- Send alert to admin

### Cache Server Down (Redis)
- Graceful degradation to Layer 2 (database cache)
- If Layer 2 also fails: Direct query with loading indicator
- No user-facing errors

### Query Timeout
- Timeout set to 30 seconds
- If timeout: Return partial data with warning
- Suggest narrowing filter range
- Queue background job to calculate and cache

### Invalid Filter Parameters
- Validate on frontend (client-side)
- Validate on backend (server-side)
- Return 422 with clear error message
- Log suspicious activity (potential attack)
MD,
                'validations' => <<<'MD'
## Validations

### Filter Validations
- **Date Range**: Required, max 1 year span, not future dates
- **Branch ID**: Exists in ms_cabang table, user has access
- **Salesperson ID**: Exists in users table, user has access
- **Product Category**: Exists in product_categories
- **Customer Type**: Enum (retail, wholesale, distributor)

### Data Validations
- **Sales Amount**: Numeric, >= 0, max 999,999,999,999
- **Invoice Count**: Integer, >= 0
- **Customer Count**: Integer, >= 0
- **Achievement %**: Numeric, >= 0, max 999 (for display)

### Permission Validations
- User has `view-sales-dashboard` permission
- User can access requested branch data
- User can access requested salesperson data
- Export frequency limit: Max 10 per hour per user
MD,
                'error_handling' => <<<'MD'
## Error Handling

### Connection Errors
- **SQL Server Timeout**: Retry 3x, then show cached data
- **Redis Down**: Fall back to database cache
- **Database Cache Corrupt**: Recalculate from source

### Data Errors
- **Missing Data**: Show "No data available" with date range
- **Corrupt Cache**: Invalidate and recalculate
- **Negative Sales**: Flag for review, show with warning icon

### User Errors
- **Invalid Filter**: Show validation message, reset to defaults
- **No Permission**: Redirect to access denied page
- **Export Too Large**: Suggest narrowing filters, queue instead

### Performance Issues
- **Slow Query**: Show loading spinner, timeout at 30s
- **High Load**: Rate limit requests, show queue position
- **Out of Memory**: Reduce data points, paginate results
MD,
                'related_code' => <<<'MD'
## Related Code

### Services
- `app/Services/SalesDashboardService.php`
- `app/Services/SalesTargetService.php`
- `app/Services/SalesCacheService.php`

### Jobs
- `app/Jobs/UpdateSalesDashboardCache.php`
- `app/Jobs/CalculateSalesTargetAchievement.php`

### Models
- `app/Models/SalesTarget.php`
- `app/Models/SalesDashboardCache.php`
- `app/Models/SqlServer/TguTrInvoiceHDriver.php`

### Filament Pages
- `app/Filament/Pages/SalesDashboard.php`

### Filament Widgets
- `app/Filament/Widgets/SalesKpiWidget.php`
- `app/Filament/Widgets/SalesTrendChartWidget.php`
- `app/Filament/Widgets/SalesByBranchWidget.php`

### Database Views
- `v_daily_sales_summary` (MySQL view on SQL Server data)
- `v_mtd_sales_summary`
- `v_ytd_sales_summary`
MD,
                'notes' => <<<'MD'
## Performance Notes

1. **Cache TTL Strategy**: 15min for KPIs, 5min for transactions, 1hr for historical
2. **Peak Hours**: Cache warm-up at 06:00 before office hours
3. **Rate Limiting**: Max 100 requests/min per user
4. **Pagination**: Max 100 records per page for tables
5. **Date Range Limits**: Max 1 year to prevent memory issues

## Mermaid Diagram
```mermaid
sequenceDiagram
    participant U as User Browser
    participant F as Filament Dashboard
    participant S as Service Layer
    participant R as Redis Cache
    participant D as DB Cache
    participant SQL as SQL Server

    U->>F: Open Dashboard + Filters
    F->>S: getDashboardData(filters)
    S->>R: Check Cache (Layer 1)
    alt Cache Hit
        R-->>S: Return Cached Data
        S-->>F: Dashboard Data
    else Cache Miss
        S->>D: Check DB Cache (Layer 2)
        alt Cache Hit
            D-->>S: Return Cached Data
            S->>R: Store in Redis
            S-->>F: Dashboard Data
        else Cache Miss
            S->>SQL: Query Sales Data
            SQL-->>S: Raw Data
            S->>S: Transform & Calculate
            S->>R: Store in Redis
            S->>D: Store in DB Cache
            S-->>F: Dashboard Data
        end
    end
    F-->>U: Render Dashboard

    Note over S,SQL: Background Job every 15min
    loop Every 15 minutes
        S->>SQL: Warm-up Common Queries
        SQL-->>S: Data
        S->>R: Pre-cache
        S->>D: Update Cache
    end
```
MD,
            ]
        );

        DomeDocWorkflow::updateOrCreate(
            ['slug' => 'sales-dashboard-export'],
            [
                'title' => 'Sales Dashboard Export Process',
                'summary' => 'Export dashboard data to Excel, PDF, or CSV with formatting and branding',
                'trigger' => <<<'MD'
## Triggers

- User clicks "Export" button → selects format (Excel/PDF/CSV)
- Scheduled report job runs (daily/weekly/monthly)
- API request for automated export
MD,
                'steps' => <<<'MD'
## Export Steps

### 1. User Initiates Export
**User Action:**
- Click "Export" dropdown button
- Select format: Excel, PDF, or CSV
- Optionally: Select specific sections to export

**System:**
- Validate user has `export-sales-dashboard` permission
- Check rate limit (max 10 exports/hour)
- Get current applied filters

### 2. Data Collection
**System Process:**
```php
// Gather all dashboard data
$exportData = [
    'kpis' => $this->getKPIs($filters),
    'charts' => $this->getChartData($filters),
    'transactions' => $this->getRecentTransactions($filters, limit: 1000),
    'summary' => $this->getSummaryStats($filters),
];
```

**Data Limits:**
- Excel: Max 50,000 rows
- PDF: Max 1,000 rows (performance)
- CSV: Max 100,000 rows

**If over limit:**
- Show warning dialog
- Offer to queue export (background job)

### 3. Format-Specific Generation

#### Excel Export (.xlsx)
```php
// Using Maatwebsite/Laravel-Excel
return Excel::download(new SalesDashboardExport($exportData), 
    "Sales_Dashboard_{$period}_{$timestamp}.xlsx"
);
```

**Sheets:**
1. Summary (KPIs + Charts as images)
2. Sales Trend Data (table)
3. Branch Performance (table)
4. Product Mix (table)
5. Transactions (detailed list)

**Formatting:**
- Company logo in header
- Branded color scheme
- Currency formatting (Rp)
- Percentage formatting (%)
- Conditional formatting (green/yellow/red for achievement)
- Auto-width columns
- Freeze header row

#### PDF Export (.pdf)
```php
// Using Barryvdh/Laravel-DomPDF
$pdf = PDF::loadView('exports.sales-dashboard-pdf', [
    'data' => $exportData,
    'filters' => $filters,
    'generatedAt' => now(),
]);

return $pdf->download("Sales_Dashboard_{$period}.pdf");
```

**Layout:**
- Landscape A4
- Company header with logo
- Filter summary (date range, branch, etc.)
- KPI cards (grid layout)
- Charts (embedded images)
- Top 20 transactions table
- Footer with page numbers and confidentiality notice

#### CSV Export (.csv)
```php
// Raw transaction data only
$csv = new StreamedResponse(function() use ($transactions) {
    $handle = fopen('php://output', 'w');
    fputcsv($handle, ['Invoice No', 'Date', 'Customer', 'Amount', ...]);
    foreach ($transactions as $row) {
        fputcsv($handle, $row);
    }
    fclose($handle);
});

$csv->headers->set('Content-Type', 'text/csv; charset=UTF-8');
$csv->headers->set('Content-Disposition', 'attachment; filename="...');
```

**Format:**
- UTF-8 with BOM (Excel compatible)
- Comma delimiter
- Double-quote text qualifier
- No formatting (raw data)

### 4. Chart Image Generation
**For Excel and PDF exports:**

```php
// Generate chart images from ApexCharts data
$chartImage = ChartImageService::generateFromData([
    'type' => 'line',
    'data' => $trendData,
    'width' => 800,
    'height' => 400,
]);

// Embed in Excel/PDF
$sheet->drawImage($chartImage, 'A1');
```

**Using:** QuickChart.io API or headless Chrome

### 5. File Generation
**System Process:**
- Generate file in memory or temp storage
- Add metadata (author, creation date, title)
- Compress if large (>10MB)

**For Large Exports:**
- Queue background job: `GenerateSalesExportJob`
- Show "Export queued" notification
- Email download link when ready
- Store in temporary storage (auto-delete after 24 hours)

### 6. Download Delivery
**Immediate Download:**
```php
return response()->download($filePath, $filename)
    ->deleteFileAfterSend(true);
```

**Queued Download:**
- Send email with download link
- Link expires after 24 hours
- Track download (analytics)

### 7. Audit Logging
**System Process:**
```php
SalesDashboardView::create([
    'user_id' => auth()->id(),
    'dashboard_type' => 'export',
    'export_format' => 'excel',
    'filters_applied' => json_encode($filters),
    'file_size' => $fileSize,
    'viewed_at' => now(),
]);
```

**Logged:**
- Who exported
- What format
- What filters applied
- File size
- Timestamp

## Error Handling

### Generation Errors
- **Too much data**: Offer to narrow filters or queue export
- **Chart generation fails**: Export without charts, show warning
- **Timeout**: Queue as background job
- **Out of memory**: Reduce data points, paginate

### Download Errors
- **File not found**: Regenerate if possible
- **Link expired**: Offer to re-export
- **Browser download blocked**: Show download button

### Email Delivery Errors
- **Email fails**: Show download link in-app notification
- **Queue failed**: Retry 3 times, then notify admin
MD,
                'validations' => <<<'MD'
## Validations

### Pre-Export
- User has `export-sales-dashboard` permission
- Rate limit: Max 10 exports/hour per user
- Data size within limits for format
- Valid filters applied

### Data
- No null values in required columns
- Currency values properly formatted
- Dates in correct format (YYYY-MM-DD)
- No invalid characters in filenames

### File
- File size < 50MB (for email delivery)
- Valid MIME type
- No malware (virus scan for uploaded templates)
MD,
                'error_handling' => <<<'MD'
## Error Handling

- **Generation Timeout**: Queue job, notify when ready
- **Invalid Data**: Skip problematic rows, add error sheet
- **Chart Render Fail**: Continue without charts, log error
- **Email Fail**: Provide in-app download link
- **Storage Full**: Clean old exports, retry
MD,
                'related_code' => <<<'MD'
## Related Code

### Exports
- `app/Exports/SalesDashboardExport.php` (Excel)
- `app/Views/exports/sales-dashboard-pdf.blade.php` (PDF)

### Jobs
- `app/Jobs/GenerateSalesExportJob.php` (queued exports)
- `app/Jobs/SendScheduledSalesReport.php` (automated reports)

### Services
- `app/Services/ChartImageService.php` (chart to image)
- `app/Services/SalesExportService.php` (export logic)

### Controllers
- `app/Http/Controllers/SalesDashboardExportController.php`
MD,
                'notes' => <<<'MD'
## Notes

1. **Performance**: Excel generation faster than PDF
2. **File Size**: Compress if >10MB before download
3. **Branding**: Use company template for professional look
4. **Security**: Watermark with "Confidential" and username
5. **Automation**: Scheduled reports sent via email at configured time

## Mermaid Diagram
```mermaid
graph TD
    A[User Clicks Export] --> B{Select Format}
    B -->|Excel| C[Collect Data]
    B -->|PDF| C
    B -->|CSV| C
    C --> D{Data Size Check}
    D -->|Small| E[Generate Immediately]
    D -->|Large| F[Queue Background Job]
    E --> G[Generate Charts]
    G --> H[Apply Formatting]
    H --> I[Add Branding]
    I --> J[Download File]
    F --> K[Send Email Notification]
    K --> L[User Downloads from Link]
    J --> M[Log Export Activity]
    L --> M
```
MD,
            ]
        );

        // =====================================================
        // TABLE DOCUMENTATION
        // =====================================================

        DomeDocTable::updateOrCreate(
            ['table_name' => 'sales_targets', 'connection' => 'mysql'],
            [
                'display_name' => 'Sales Targets',
                'purpose' => 'Master data target penjualan per periode (company/branch/salesperson/product level)',
                'fields' => [
                    ['name' => 'id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Primary key', 'relation' => null],
                    ['name' => 'target_period', 'type' => 'varchar(7)', 'nullable' => false, 'description' => 'Periode target (YYYY-MM format)', 'relation' => null],
                    ['name' => 'target_type', 'type' => 'enum(company,branch,salesperson,product)', 'nullable' => false, 'description' => 'Level target', 'relation' => null],
                    ['name' => 'target_entity_id', 'type' => 'bigint', 'nullable' => true, 'description' => 'ID entity (NULL untuk company-wide)', 'relation' => null],
                    ['name' => 'entity_name', 'type' => 'varchar(255)', 'nullable' => true, 'description' => 'Nama entity (denormalized untuk performance)', 'relation' => null],
                    ['name' => 'target_amount', 'type' => 'decimal(18,2)', 'nullable' => false, 'description' => 'Target amount dalam rupiah', 'relation' => null],
                    ['name' => 'achieved_amount', 'type' => 'decimal(18,2)', 'nullable' => false, 'description' => 'Realisasi amount (calculated)', 'relation' => null],
                    ['name' => 'achievement_percentage', 'type' => 'decimal(5,2)', 'nullable' => false, 'description' => 'Persentase pencapaian (calculated)', 'relation' => null],
                    ['name' => 'notes', 'type' => 'text', 'nullable' => true, 'description' => 'Catatan tambahan', 'relation' => null],
                    ['name' => 'created_by', 'type' => 'bigint', 'nullable' => false, 'description' => 'User yang membuat target', 'relation' => ['table' => 'users', 'column' => 'id']],
                    ['name' => 'updated_by', 'type' => 'bigint', 'nullable' => true, 'description' => 'User yang update terakhir', 'relation' => ['table' => 'users', 'column' => 'id']],
                    ['name' => 'created_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Waktu pembuatan', 'relation' => null],
                    ['name' => 'updated_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Waktu update terakhir', 'relation' => null],
                ],
                'notes' => 'achievement_percentage di-update otomatis oleh CalculateSalesTargetAchievement job (daily). Index: UNIQUE (target_period, target_type, target_entity_id)',
                'doc_updated_at' => now(),
            ]
        );

        DomeDocTable::updateOrCreate(
            ['table_name' => 'sales_dashboard_cache', 'connection' => 'mysql'],
            [
                'display_name' => 'Sales Dashboard Cache',
                'purpose' => 'Cache persistent untuk dashboard data. Layer 2 caching setelah Redis.',
                'fields' => [
                    ['name' => 'id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Primary key', 'relation' => null],
                    ['name' => 'cache_key', 'type' => 'varchar(255)', 'nullable' => false, 'description' => 'Unique cache key (UNIQUE index)', 'relation' => null],
                    ['name' => 'cache_data', 'type' => 'json', 'nullable' => false, 'description' => 'Cached dashboard data', 'relation' => null],
                    ['name' => 'period_type', 'type' => 'enum(hourly,daily,monthly,yearly)', 'nullable' => false, 'description' => 'Tipe periode cache', 'relation' => null],
                    ['name' => 'filter_hash', 'type' => 'varchar(32)', 'nullable' => true, 'description' => 'MD5 hash dari filter parameters', 'relation' => null],
                    ['name' => 'cached_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Waktu cache dibuat', 'relation' => null],
                    ['name' => 'expires_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Waktu cache expire (indexed)', 'relation' => null],
                    ['name' => 'hit_count', 'type' => 'int', 'nullable' => false, 'description' => 'Jumlah cache hit untuk monitoring', 'relation' => null],
                ],
                'notes' => 'Auto-cleanup oleh CleanupOldDashboardCache job (daily at 02:00). Index pada cache_key (UNIQUE), expires_at, period_type.',
                'doc_updated_at' => now(),
            ]
        );

        DomeDocTable::updateOrCreate(
            ['table_name' => 'sales_dashboard_views', 'connection' => 'mysql'],
            [
                'display_name' => 'Sales Dashboard View Logs',
                'purpose' => 'Audit log untuk tracking dashboard usage dan popular filters',
                'fields' => [
                    ['name' => 'id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Primary key', 'relation' => null],
                    ['name' => 'user_id', 'type' => 'bigint', 'nullable' => false, 'description' => 'User yang view dashboard', 'relation' => ['table' => 'users', 'column' => 'id']],
                    ['name' => 'dashboard_type', 'type' => 'varchar(50)', 'nullable' => false, 'description' => 'Tipe dashboard: main, branch, personal, export', 'relation' => null],
                    ['name' => 'filters_applied', 'type' => 'json', 'nullable' => true, 'description' => 'Filter yang diapply user (analytics)', 'relation' => null],
                    ['name' => 'export_format', 'type' => 'varchar(20)', 'nullable' => true, 'description' => 'Format export jika dashboard_type=export', 'relation' => null],
                    ['name' => 'file_size', 'type' => 'bigint', 'nullable' => true, 'description' => 'File size untuk export (bytes)', 'relation' => null],
                    ['name' => 'viewed_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Waktu view/export', 'relation' => null],
                ],
                'notes' => 'Untuk analytics: user adoption, popular filters, export usage. Index pada user_id, viewed_at. Auto-archive data >90 hari.',
                'doc_updated_at' => now(),
            ]
        );

        DomeDocTable::updateOrCreate(
            ['table_name' => 'customer_health_scores', 'connection' => 'mysql'],
            [
                'display_name' => 'Customer Health Scores',
                'purpose' => 'Customer Intelligence: RFM analysis dan health monitoring untuk identifikasi customer at-risk',
                'fields' => [
                    ['name' => 'id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Primary key', 'relation' => null],
                    ['name' => 'customer_id', 'type' => 'varchar(50)', 'nullable' => false, 'description' => 'retailer_code dari RCM (UNIQUE)', 'relation' => ['table' => 'tgu_ms_retailer', 'column' => 'retailer_code']],
                    ['name' => 'customer_name', 'type' => 'varchar(255)', 'nullable' => false, 'description' => 'Nama customer', 'relation' => null],
                    ['name' => 'rfm_score', 'type' => 'decimal(3,1)', 'nullable' => false, 'description' => 'RFM score (1-10): average of R+F+M', 'relation' => null],
                    ['name' => 'recency_score', 'type' => 'int', 'nullable' => false, 'description' => 'Recency score (1-10): days since last order', 'relation' => null],
                    ['name' => 'frequency_score', 'type' => 'int', 'nullable' => false, 'description' => 'Frequency score (1-10): order count 6mo', 'relation' => null],
                    ['name' => 'monetary_score', 'type' => 'int', 'nullable' => false, 'description' => 'Monetary score (1-10): total value 6mo', 'relation' => null],
                    ['name' => 'health_status', 'type' => 'enum(healthy,at_risk,critical)', 'nullable' => false, 'description' => 'Health status berdasarkan order pattern', 'relation' => null],
                    ['name' => 'segment', 'type' => 'varchar(50)', 'nullable' => true, 'description' => 'champion|loyal|potential|need_attention|hibernating', 'relation' => null],
                    ['name' => 'last_order_date', 'type' => 'date', 'nullable' => true, 'description' => 'Tanggal order terakhir', 'relation' => null],
                    ['name' => 'expected_next_order_date', 'type' => 'date', 'nullable' => true, 'description' => 'Expected order date (dari pattern historical)', 'relation' => null],
                    ['name' => 'days_overdue', 'type' => 'int', 'nullable' => false, 'description' => 'Days overdue dari expected date', 'relation' => null],
                    ['name' => 'avg_order_cycle_days', 'type' => 'int', 'nullable' => true, 'description' => 'Average hari antara order (historical pattern)', 'relation' => null],
                    ['name' => 'total_value_6mo', 'type' => 'decimal(15,2)', 'nullable' => false, 'description' => 'Total value 6 bulan terakhir (Rp)', 'relation' => null],
                    ['name' => 'avg_order_value', 'type' => 'decimal(15,2)', 'nullable' => false, 'description' => 'Average order value (Rp)', 'relation' => null],
                    ['name' => 'order_count_6mo', 'type' => 'int', 'nullable' => false, 'description' => 'Jumlah order 6 bulan terakhir', 'relation' => null],
                    ['name' => 'potential_lost_revenue', 'type' => 'decimal(15,2)', 'nullable' => false, 'description' => 'Estimasi lost revenue jika dormant (Rp)', 'relation' => null],
                    ['name' => 'last_calculated_at', 'type' => 'timestamp', 'nullable' => true, 'description' => 'Waktu terakhir di-calculate', 'relation' => null],
                    ['name' => 'created_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Created timestamp', 'relation' => null],
                    ['name' => 'updated_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Updated timestamp', 'relation' => null],
                ],
                'notes' => 'Updated daily by UpdateCustomerHealthScoresJob (02:00). Index: customer_id (UNIQUE), health_status, segment, days_overdue, rfm_score.',
                'doc_updated_at' => now(),
            ]
        );

        DomeDocTable::updateOrCreate(
            ['table_name' => 'sales_follow_up_tasks', 'connection' => 'mysql'],
            [
                'display_name' => 'Sales Follow-up Tasks',
                'purpose' => 'Task management untuk sales follow-up actions (call, visit, email) berdasarkan Customer Intelligence',
                'fields' => [
                    ['name' => 'id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Primary key', 'relation' => null],
                    ['name' => 'customer_id', 'type' => 'varchar(50)', 'nullable' => false, 'description' => 'retailer_code dari RCM', 'relation' => ['table' => 'tgu_ms_retailer', 'column' => 'retailer_code']],
                    ['name' => 'customer_name', 'type' => 'varchar(255)', 'nullable' => false, 'description' => 'Nama customer', 'relation' => null],
                    ['name' => 'task_type', 'type' => 'enum(call,visit,email,cross_sell,quote_followup)', 'nullable' => false, 'description' => 'Tipe task action', 'relation' => null],
                    ['name' => 'priority', 'type' => 'enum(urgent,high,medium,low)', 'nullable' => false, 'description' => 'Priority level', 'relation' => null],
                    ['name' => 'reason', 'type' => 'enum(dormant,declining,overdue,cross_sell_opportunity,quote_pending)', 'nullable' => false, 'description' => 'Alasan task dibuat', 'relation' => null],
                    ['name' => 'description', 'type' => 'text', 'nullable' => true, 'description' => 'Detail task (auto-generated atau manual)', 'relation' => null],
                    ['name' => 'potential_revenue', 'type' => 'decimal(15,2)', 'nullable' => false, 'description' => 'Estimasi revenue impact (Rp)', 'relation' => null],
                    ['name' => 'assigned_to', 'type' => 'bigint', 'nullable' => true, 'description' => 'User ID salesperson assigned', 'relation' => ['table' => 'users', 'column' => 'id']],
                    ['name' => 'due_date', 'type' => 'date', 'nullable' => false, 'description' => 'Task due date', 'relation' => null],
                    ['name' => 'status', 'type' => 'enum(pending,in_progress,completed,cancelled)', 'nullable' => false, 'description' => 'Task status', 'relation' => null],
                    ['name' => 'completed_at', 'type' => 'timestamp', 'nullable' => true, 'description' => 'Completion timestamp', 'relation' => null],
                    ['name' => 'completion_notes', 'type' => 'text', 'nullable' => true, 'description' => 'Notes saat complete task', 'relation' => null],
                    ['name' => 'created_by', 'type' => 'bigint', 'nullable' => true, 'description' => 'User yang create task', 'relation' => ['table' => 'users', 'column' => 'id']],
                    ['name' => 'created_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Created timestamp', 'relation' => null],
                    ['name' => 'updated_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Updated timestamp', 'relation' => null],
                ],
                'notes' => 'Auto-generated by GenerateFollowUpTasksJob (daily 07:00). Manual task juga bisa. Index: customer_id, assigned_to, status, priority, due_date, task_type.',
                'doc_updated_at' => now(),
            ]
        );

        DomeDocConcept::updateOrCreate(
            ['slug' => 'customer-intelligence-rfm-analysis'],
            [
                'title' => 'Customer Intelligence - RFM Analysis',
                'category' => 'analytics',
                'summary' => 'RFM (Recency-Frequency-Monetary) scoring untuk customer segmentation dan dormant detection',
                'context' => <<<'MD'
## Business Problem

- Sales tidak tahu customer mana yang berisiko churn
- Customer high-value tiba-tiba stop order tanpa early warning
- Potensi revenue loss dari customer dormant
- Sulit identifikasi peluang cross-sell
- Follow-up reaktif, bukan proaktif

## Business Impact

- Lost revenue dari dormant customers: Rp 100M-500M/bulan (estimated)
- Customer churn rate bisa dikurangi 30-50% dengan early intervention
- Sales lebih fokus ke customer dengan ROI tinggi
MD,
                'solution' => <<<'MD'
## RFM Scoring System

### R - Recency (Days since last order)
Semakin baru order → semakin tinggi score

| Days | Score | Segment |
|------|-------|---------|
| 0-15 | 10 | Very Recent |
| 16-30 | 8 | Recent |
| 31-60 | 6 | Moderate |
| 61-90 | 4 | Old |
| 91-180 | 2 | Very Old |
| 180+ | 1 | Dormant |

### F - Frequency (Order count in 6 months)
Semakin sering order → semakin tinggi score

| Orders | Score | Segment |
|--------|-------|---------|
| 20+ | 10 | Very Frequent |
| 15-19 | 8 | Frequent |
| 10-14 | 6 | Regular |
| 5-9 | 4 | Occasional |
| 2-4 | 2 | Rare |
| 1 | 1 | One-time |

### M - Monetary (Total value in 6 months)
Semakin besar value → semakin tinggi score

| Value (Rp) | Score | Segment |
|------------|-------|---------|
| 100M+ | 10 | Very High |
| 50M-99M | 8 | High |
| 20M-49M | 6 | Medium |
| 10M-19M | 4 | Low |
| 5M-9M | 2 | Very Low |
| < 5M | 1 | Minimal |

### Combined RFM Score
Average of R + F + M (scale 1-10)

**Customer Segments:**
- **Champions** (9-10): Best customers. Loyal + High value + Recent
- **Loyal** (7-8): Frequent buyers. Good value
- **Potential** (5-6): Recent but low frequency/value. Growth opportunity
- **Need Attention** (3-4): Declining or at risk
- **Hibernating** (1-2): Lost or dormant. Urgent intervention needed

### Health Status Rules
```php
if (days_overdue > 60 && monetary_score >= 7) {
    health_status = 'critical'; // High-value dormant
} elseif (days_overdue > 30 || rfm_score < 4) {
    health_status = 'at_risk';
} else {
    health_status = 'healthy';
}
```
MD,
                'implementation' => <<<'MD'
## Implementation

### Daily Calculation Job
```php
// UpdateCustomerHealthScoresJob.php (runs at 02:00 daily)
- Query semua customers + invoice history 6 bulan
- Calculate R, F, M scores
- Calculate expected_next_order_date (dari avg cycle)
- Calculate days_overdue
- Calculate potential_lost_revenue (avg monthly × months lost)
- Update customer_health_scores table
```

### Expected Order Date Prediction
```php
// Statistical pattern detection
$orders = Invoice::where('customer_id', $customerId)
    ->where('invoice_date', '>=', now()->subMonths(6))
    ->orderBy('invoice_date')
    ->pluck('invoice_date');

$intervals = [];
for ($i=1; $i<count($orders); $i++) {
    $intervals[] = $orders[$i]->diffInDays($orders[$i-1]);
}

$avgCycleDays = array_sum($intervals) / count($intervals);
$expectedNextOrderDate = $lastOrderDate->addDays($avgCycleDays);
$daysOverdue = now()->diffInDays($expectedNextOrderDate);
```

### Widgets
- **Customer Health Monitor**: Overview (🟢🟡🔴 counts)
- **Dormant High-Value**: Table of at-risk high-value customers
- **RFM Segmentation**: Pie chart of customer segments
- **Follow-up Tasks**: Action items for sales team
MD,
            ]
        );

        DomeDocWorkflow::updateOrCreate(
            ['slug' => 'customer-health-monitoring-workflow'],
            [
                'title' => 'Customer Health Monitoring Workflow',
                'summary' => 'Automated workflow untuk deteksi customer at-risk dan generate follow-up tasks',
                'trigger' => <<<'MD'
## Automated Triggers

- **Daily 02:00**: UpdateCustomerHealthScoresJob calculates RFM scores
- **Daily 07:00**: GenerateFollowUpTasksJob creates action items
- **Real-time**: When customer places order (update health status)
MD,
                'steps' => <<<'MD'
## Workflow Steps

### Step 1: Calculate RFM Scores (02:00 Daily)
**System Process:**
```sql
-- Query customer invoice history
SELECT 
    customer_id,
    customer_name,
    DATEDIFF(NOW(), MAX(invoice_date)) as days_since_last,
    COUNT(invoice_no) as order_count_6mo,
    SUM(total_amount) as total_value_6mo,
    AVG(total_amount) as avg_order_value
FROM tgu_tr_invoice_h_driver
WHERE invoice_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
GROUP BY customer_id, customer_name
```

**For each customer:**
1. Calculate Recency Score (1-10)
2. Calculate Frequency Score (1-10)
3. Calculate Monetary Score (1-10)
4. Calculate RFM Score (average)
5. Assign segment (champion, loyal, potential, need_attention, hibernating)

### Step 2: Detect Order Patterns
**System Process:**
- Get all order dates for customer (6 months)
- Calculate interval between orders
- Calculate average order cycle days
- Predict expected_next_order_date
- Calculate days_overdue

**Example:**
```
Customer: Toko ABC
Orders: [2025-12-01, 2025-12-15, 2026-01-02, 2026-01-16]
Intervals: [14 days, 18 days, 14 days]
Avg Cycle: 15.33 days
Last Order: 2026-01-16
Expected Next: 2026-01-31
Today: 2026-02-18
Days Overdue: 18 days → Status: at_risk
```

### Step 3: Calculate Health Status
**System Logic:**
```php
if ($daysOverdue > 60 && $monetaryScore >= 7) {
    $healthStatus = 'critical';  // 🔴 High-value dormant
    $segment = 'need_attention';
} elseif ($daysOverdue > 30 || $rfmScore < 4) {
    $healthStatus = 'at_risk';   // 🟡 Declining or overdue
} else {
    $healthStatus = 'healthy';   // 🟢 Normal
}
```

### Step 4: Calculate Potential Lost Revenue
**Formula:**
```
potential_lost_revenue = (avg_order_value × 2) × (days_overdue / avg_order_cycle_days)

Example:
- avg_order_value: Rp 10,000,000
- days_overdue: 45 days
- avg_order_cycle_days: 15 days
- potential_lost_revenue: (10M × 2) × (45/15) = Rp 60,000,000
```

### Step 5: Update Database
**System Action:**
```php
CustomerHealthScore::updateOrCreate(
    ['customer_id' => $customerId],
    [
        'customer_name' => $customerName,
        'rfm_score' => $rfmScore,
        'recency_score' => $recencyScore,
        'frequency_score' => $frequencyScore,
        'monetary_score' => $monetaryScore,
        'health_status' => $healthStatus,
        'segment' => $segment,
        'last_order_date' => $lastOrderDate,
        'expected_next_order_date' => $expectedDate,
        'days_overdue' => $daysOverdue,
        'avg_order_cycle_days' => $avgCycle,
        'total_value_6mo' => $totalValue,
        'avg_order_value' => $avgValue,
        'order_count_6mo' => $orderCount,
        'potential_lost_revenue' => $potentialLoss,
        'last_calculated_at' => now(),
    ]
);
```

### Step 6: Generate Follow-up Tasks (07:00 Daily)
**System Process:**
```php
// Get critical and at-risk customers
$criticalCustomers = CustomerHealthScore::critical()
    ->highValue(7)
    ->get();

foreach ($criticalCustomers as $customer) {
    // Auto-assign to salesperson based on territory
    $salesperson = $this->getSalespersonForCustomer($customer->customer_id);
    
    // Calculate priority (urgent, high, medium, low)
    $priority = $this->calculatePriority($customer);
    
    // Create task
    SalesFollowUpTask::create([
        'customer_id' => $customer->customer_id,
        'customer_name' => $customer->customer_name,
        'task_type' => $customer->days_overdue > 60 ? 'visit' : 'call',
        'priority' => $priority,
        'reason' => 'dormant',
        'description' => "Customer dormant {$customer->days_overdue} days. Last order: {$customer->last_order_date}. Potential loss: {$customer->formatted_potential_loss}",
        'potential_revenue' => $customer->potential_lost_revenue,
        'assigned_to' => $salesperson->id,
        'due_date' => now()->addDays($priority === 'urgent' ? 1 : 3),
        'status' => 'pending',
        'created_by' => null, // System-generated
    ]);
}
```

### Step 7: Task Priority Calculation
**System Logic:**
```php
function calculatePriority($customer) {
    $priorityScore = 0;
    
    // Factor 1: Monetary value
    $priorityScore += $customer->monetary_score;
    
    // Factor 2: Days overdue (weighted)
    $priorityScore += min(10, $customer->days_overdue / 6);
    
    // Factor 3: Historical frequency
    $priorityScore += $customer->frequency_score * 0.5;
    
    if ($priorityScore >= 18) return 'urgent';  // 🔴
    if ($priorityScore >= 14) return 'high';    // 🟡
    if ($priorityScore >= 10) return 'medium';  // 🔵
    return 'low';                                 // ⚪
}
```

### Step 8: Notify Sales Team
**System Action:**
- Send email summary: "You have X urgent follow-up tasks today"
- Push notification (optional)
- Tasks visible in dashboard widget

### Step 9: Sales Action
**User Action:**
- View tasks in "Sales Follow-up Tasks" widget
- Click task → See customer details + RFM scores
- Take action (call, visit, email)
- Mark task "in_progress" or "completed"
- Add completion notes

### Step 10: Monitor Results
**System Metrics:**
- Task completion rate by salesperson
- Conversion rate (task → order placed)
- Revenue recovered from dormant customers
- Average response time per priority level

**Dashboard KPIs:**
- Tasks completed today: 15/23 (65%)
- Revenue recovered this month: Rp 125M
- Customer reactivation rate: 38%
MD,
            ]
        );

        // =====================================================
        // ERD DOCUMENTATION
        // =====================================================

        DomeDocErd::updateOrCreate(
            ['slug' => 'sales-dashboard-erd'],
            [
                'title' => 'Sales Dashboard ERD',
                'scope' => 'module',
                'description' => 'Entity relationships for sales dashboard with caching, target management, and customer intelligence',
                'entities' => [
                    ['table' => 'sales_targets', 'alias' => 'Sales Targets', 'connection' => 'mysql', 'key_columns' => ['id', 'target_period', 'target_type']],
                    ['table' => 'sales_dashboard_cache', 'alias' => 'Dashboard Cache', 'connection' => 'mysql', 'key_columns' => ['id', 'cache_key']],
                    ['table' => 'sales_dashboard_views', 'alias' => 'View Logs', 'connection' => 'mysql', 'key_columns' => ['id', 'user_id']],
                    ['table' => 'customer_health_scores', 'alias' => 'Customer Health (RFM)', 'connection' => 'mysql', 'key_columns' => ['id', 'customer_id']],
                    ['table' => 'sales_follow_up_tasks', 'alias' => 'Follow-up Tasks', 'connection' => 'mysql', 'key_columns' => ['id', 'customer_id']],
                    ['table' => 'users', 'alias' => 'Users', 'connection' => 'mysql', 'key_columns' => ['id', 'name', 'email']],
                    ['table' => 'tgu_tr_invoice_h_driver', 'alias' => 'Invoice Headers (SQL Server)', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['invoice_no', 'invoice_date', 'branch_id']],
                    ['table' => 'tgu_ms_retailer', 'alias' => 'Customers (SQL Server)', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['retailer_code', 'retailer_name']],
                ],
                'relationships' => [
                    ['from_table' => 'sales_targets', 'from_column' => 'created_by', 'to_table' => 'users', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'User who created target'],
                    ['from_table' => 'sales_targets', 'from_column' => 'updated_by', 'to_table' => 'users', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'User who updated target'],
                    ['from_table' => 'sales_dashboard_views', 'from_column' => 'user_id', 'to_table' => 'users', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'User who viewed dashboard'],
                    ['from_table' => 'customer_health_scores', 'from_column' => 'customer_id', 'to_table' => 'tgu_ms_retailer', 'to_column' => 'retailer_code', 'type' => 'many_to_one', 'description' => 'Customer reference from RCM'],
                    ['from_table' => 'sales_follow_up_tasks', 'from_column' => 'customer_id', 'to_table' => 'tgu_ms_retailer', 'to_column' => 'retailer_code', 'type' => 'many_to_one', 'description' => 'Customer reference'],
                    ['from_table' => 'sales_follow_up_tasks', 'from_column' => 'assigned_to', 'to_table' => 'users', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'Salesperson assigned'],
                    ['from_table' => 'sales_follow_up_tasks', 'from_column' => 'created_by', 'to_table' => 'users', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'User who created task'],
                ],
                'mermaid' => <<<'MERMAID'
erDiagram
    sales_targets }o--|| users : "created by"
    sales_targets }o--|| users : "updated by"
    sales_dashboard_views }o--|| users : "viewed by"
    customer_health_scores }o--|| tgu_ms_retailer : "references"
    sales_follow_up_tasks }o--|| tgu_ms_retailer : "for customer"
    sales_follow_up_tasks }o--|| users : "assigned to"
    sales_follow_up_tasks }o--|| users : "created by"

    sales_targets {
        bigint id PK
        varchar target_period
        enum target_type
        bigint target_entity_id
        varchar entity_name
        decimal target_amount
        decimal achieved_amount
        decimal achievement_percentage
        bigint created_by FK
        bigint updated_by FK
        timestamp created_at
        timestamp updated_at
    }

    sales_dashboard_cache {
        bigint id PK
        varchar cache_key UK
        json cache_data
        enum period_type
        varchar filter_hash
        timestamp cached_at
        timestamp expires_at
        int hit_count
    }

    sales_dashboard_views {
        bigint id PK
        bigint user_id FK
        varchar dashboard_type
        json filters_applied
        varchar export_format
        bigint file_size
        timestamp viewed_at
    }

    customer_health_scores {
        bigint id PK
        varchar customer_id UK "FK to RCM"
        varchar customer_name
        decimal rfm_score "1-10"
        int recency_score "1-10"
        int frequency_score "1-10"
        int monetary_score "1-10"
        enum health_status "healthy|at_risk|critical"
        varchar segment "champion|loyal etc"
        date last_order_date
        date expected_next_order_date
        int days_overdue
        int avg_order_cycle_days
        decimal total_value_6mo
        decimal avg_order_value
        int order_count_6mo
        decimal potential_lost_revenue
        timestamp last_calculated_at
        timestamp created_at
        timestamp updated_at
    }

    sales_follow_up_tasks {
        bigint id PK
        varchar customer_id "FK to RCM"
        varchar customer_name
        enum task_type "call|visit|email etc"
        enum priority "urgent|high|medium|low"
        enum reason "dormant|declining etc"
        text description
        decimal potential_revenue
        bigint assigned_to FK
        date due_date
        enum status "pending|completed etc"
        timestamp completed_at
        text completion_notes
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
    }

    users {
        bigint id PK
        varchar name
        varchar email UK
        bigint branch_id
        bigint salesperson_id
    }

    tgu_tr_invoice_h_driver {
        varchar invoice_no PK
        date invoice_date
        varchar customer_id
        bigint salesperson_id
        bigint branch_id
        decimal total_amount
        varchar payment_status
    }

    tgu_ms_retailer {
        varchar retailer_code PK
        varchar retailer_name
        varchar branch_id
        varchar customer_type
    }
MERMAID,
                'notes' => <<<'MD'
## Data Flow

### Sales Dashboard
1. **Background Job** queries `tgu_tr_invoice_h_driver` (SQL Server)
2. Calculates KPIs and stores in `sales_dashboard_cache`
3. Also updates `sales_targets.achieved_amount` and `achievement_percentage`
4. User views dashboard → reads from cache
5. Logs access in `sales_dashboard_views` for analytics

### Customer Intelligence
1. **UpdateCustomerHealthScoresJob** (daily 02:00):
   - Query `tgu_tr_invoice_h_driver` for 6-month customer history
   - Calculate RFM scores per customer from `tgu_ms_retailer`
   - Update `customer_health_scores` table
   
2. **GenerateFollowUpTasksJob** (daily 07:00):
   - Read critical/at-risk customers from `customer_health_scores`
   - Create tasks in `sales_follow_up_tasks`
   - Assign to salesperson based on territory

3. **Sales User**:
   - View tasks in dashboard widget
   - Complete task with notes
   - System tracks in `completion_notes` and `completed_at`

## Key Points

- **sales_targets**: Master data, updated daily by job
- **sales_dashboard_cache**: Performance optimization, TTL management
- **sales_dashboard_views**: Analytics and audit trail
- **customer_health_scores**: RFM analysis, updated daily at 02:00
- **sales_follow_up_tasks**: Action items for salespeople, auto-generated + manual
- **tgu_tr_invoice_h_driver**: Source of truth (SQL Server, read-only)
- **tgu_ms_retailer**: Customer master (SQL Server, read-only)

## Indexes

- `sales_targets`: UNIQUE (target_period, target_type, target_entity_id)
- `sales_dashboard_cache`: UNIQUE (cache_key), INDEX (expires_at)
- `sales_dashboard_views`: INDEX (user_id, viewed_at)
- `customer_health_scores`: UNIQUE (customer_id), INDEX (health_status, segment, days_overdue, rfm_score)
- `sales_follow_up_tasks`: INDEX (customer_id, assigned_to, status, priority, due_date, task_type)
MD,
                'doc_updated_at' => now(),
            ]
        );

        $this->info('✅ Sales Dashboard documentation seeded!');
        $this->info('   Run: php artisan dome:sync-docs');
    }

    protected function info($message)
    {
        echo $message . PHP_EOL;
    }
}
