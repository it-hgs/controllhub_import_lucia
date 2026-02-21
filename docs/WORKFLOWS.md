# DOME Workflows Documentation

> Auto-generated on 2026-02-18 13:53:00
> Total Workflows: 4

---
## Sales Dashboard Data Flow

**Slug:** `sales-dashboard-data-flow`

End-to-end data flow from SQL Server to user browser with caching layers

### Steps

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

---

## Sales Dashboard Export Process

**Slug:** `sales-dashboard-export`

Export dashboard data to Excel, PDF, or CSV with formatting and branding

### Steps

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

---

## Customer Health Monitoring Workflow

**Slug:** `customer-health-monitoring-workflow`

Automated workflow untuk deteksi customer at-risk dan generate follow-up tasks

### Steps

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

---

## PJP Weekly Planning Workflow

**Slug:** `pjp-weekly-planning-workflow`

End-to-end workflow untuk create, submit, approve, dan execute weekly PJP

### Steps

## Workflow Steps

### Step 1: Create PJP Plan (Thursday/Friday for next week)
**Actor**: Salesperson

**Actions:**
1. Klik "Create New PJP"
2. Select period: Week 9 (Feb 26 - Mar 4, 2026)
3. System generates empty plan (status=draft)
4. Plan code: PJP-2026-W09-SALES001

### Step 2: Add Customers (Auto-Suggest + Manual)
**System Auto-Suggest:**
```php
// High-priority customers dari Customer Intelligence
$suggestions = CustomerHealthScore::where('health_status', 'critical')
    ->orWhere('days_overdue', '>', 30)
    ->where('salesperson_territory', $user->territory)
    ->orderBy('potential_lost_revenue', 'desc')
    ->limit(10)
    ->get();
```

**Salesperson Actions:**
- Review suggested customers
- Add to specific days (Monday 3 visits, Tuesday 4 visits, etc.)
- Set visit time & purpose
- Add additional customers manually

### Step 3: Route Optimization (Optional)
**System Process:**
```php
// Simple nearest-neighbor algorithm
foreach ($dailyVisits as $day => $visits) {
    $optimizedSequence = $this->optimizeRoute($visits);
    // Update visit_sequence: 1, 2, 3, ...
}
```

**Output:**
- Optimized visit order untuk minimize travel
- Estimated total distance & duration
- Google Maps link untuk route

### Step 4: Save Draft
**System:**
- Update pjp_plans (status=draft)
- Calculate total_planned_visits
- Salesperson dapat edit kapan saja

### Step 5: Submit for Approval
**Actor**: Salesperson

**Actions:**
- Click "Submit PJP"
- System validates:
  - Minimum 15 visits per week (configurable)
  - No overlapping times
  - All customers valid
- Update status: draft → submitted
- Noti manager

### Step 6: Manager Review
**Actor**: Sales Manager

**View:**
- Team PJP dashboard
- Coverage analysis (which customers not visited)
- Territory gaps
- Visit distribution (balanced across week?)

**Actions:**
- **Approve**: status → approved, PJP active
- **Reject**: status → rejected, add notes, back to salesperson

### Step 7: Execute Visits (Daily)
**Actor**: Field Salesperson (Mobile App)

**Morning:**
1. Open mobile app
2. View today's schedule (sorted by sequence)
3. Navigate to first customer (GPS)

**At Customer:**
4. Arrive → Click "Check-in"
5. System validates GPS (max 500m)
6. Capture location + optional photo
7. Status: planned → in_progress

**During Visit:**
8. Discuss with customer, take order, collect payment
9. Add notes to PJP

**After Visit:**
10. Click "Check-out"
11. Select visit result (success_order, success_no_order, not_met, shop_closed)
12. If order: enter order value
13. Status: in_progress → completed
14. System calculates duration

**End of Day:**
15. Review completed visits
16. Update achievement stats
17. Mark uncompleted as cancelled/rescheduled

### Step 8: Daily Monitoring
**Actor**: Sales Manager

**Dashboard:**
- Real-time visit progress (3/8 completed)
- Team achievement today
- GPS trail map
- Visit duration analysis

### Step 9: Weekly Completion
**System (Auto):**
- Calculate achievement: (completed / planned) × 100%
- Update pjp_plans: status → completed
- Generate weekly report
- Send to manager

### Step 10: Performance Review
**Actor**: Sales Manager

**Analytics:**
- Achievement rate per salesperson
- Customer coverage (visited vs not visited)
- Visit quality (duration, order conversion)
- Route efficiency (km/visit)

**Actions:**
- Feedback to underperformers
- Reward top performers
- Adjust territory if needed

---

