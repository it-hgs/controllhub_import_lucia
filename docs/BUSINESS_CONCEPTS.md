# DOME Business Concepts & Rules

> Auto-generated on 2026-02-18 13:53:00
> Total Concepts: 6

---
## Sales Dashboard Caching Strategy

**Slug:** `sales-dashboard-caching-strategy`
**Category:** architecture

Multi-layer caching for high-performance sales dashboard with real-time feel

### Context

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

### Solution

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

### Implementation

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

---

## Sales Dashboard KPI Design Pattern

**Slug:** `sales-dashboard-kpi-design`
**Category:** pattern

Effective KPI card design with comparison metrics for quick insights

### Context

## Goal

Sales team should understand performance in <5 seconds:
- Current status (absolute value)
- Trend (up/down)
- Comparison (vs yesterday/last month/target)
- Achievement level (color-coded)

### Solution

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

### Implementation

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

---

## Sales Dashboard Row-Level Security

**Slug:** `sales-dashboard-permissions`
**Category:** rule

Enforce data visibility based on user role and organizational hierarchy

### Context

## Requirement

Different roles see different data scopes:
- **Director**: All branches, all salespeople
- **Sales Manager**: All branches, all salespeople
- **Branch Manager**: Own branch only
- **Salesperson**: Own sales only
- **Finance**: All data (read-only)

### Solution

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

---

## Customer Intelligence - RFM Analysis

**Slug:** `customer-intelligence-rfm-analysis`
**Category:** analytics

RFM (Recency-Frequency-Monetary) scoring untuk customer segmentation dan dormant detection

### Context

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

### Solution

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

### Implementation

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

---

## PJP GPS Validation System

**Slug:** `pjp-gps-validation`
**Category:** rule

GPS-based validation untuk ensure visit authenticity dan prevent fraud check-ins

### Context

## Business Problem

- Salesperson claim sudah visit tapi sebenarnya tidak ke lokasi
- Fake check-ins dari jarak jauh
- Tidak ada bukti fisik kunjungan
- Sulit verify productivity salesperson

## Business Impact

- Visit fraud bisa 20-30% dari total visits
- Lost sales opportunity karena visit tidak genuine
- Manager tidak bisa trust visit reports
- Inaccurate performance metrics

### Solution

## GPS Validation Rules

### Rule 1: Distance Validation
Check-in harus dalam radius maximum dari customer location:

```
Maximum Distance:
- Urban area: 100 meters
- Suburban: 200 meters  
- Rural area: 500 meters
- Default: 500 meters (configurable)
```

### Rule 2: Location Source Validation
Check GPS accuracy dari device:

```php
if ($gpsAccuracy > 50) { // meters
    return "GPS signal too weak. Please move to open area.";
}

if ($locationProvider == 'network') {
    return "Please enable GPS for accurate location.";
}
```

### Rule 3: Time Validation
Check-in time harus dalam business hours:

```
Valid Check-in Time:
- Monday-Friday: 08:00-17:00
- Saturday: 08:00-12:00
- Exception: Customer request (requires approval)
```

### Rule 4: Duplicate Prevention
Tidak boleh check-in 2x dalam waktu dekat:

```php
if ($lastCheckin < 30 minutes ago && $sameCustomer) {
    return "You already checked in at this customer recently.";
}
```

### Rule 5: Photo Requirement
For critical customers atau random audit:

```php
if ($customer->health_status == 'critical' || random(1, 10) <= 2) {
    $requirePhoto = true; // 20% random atau critical customer
}
```

### Implementation

## Implementation

### Mobile App Check-in Flow

```php
// PjpVisitService::checkIn()
public function checkIn($scheduleId, $latitude, $longitude, $accuracy, $photo = null)
{
    $schedule = PjpSchedule::findOrFail($scheduleId);
    
    // 1. Calculate distance
    $distance = $this->calculateDistance(
        $latitude, 
        $longitude,
        $schedule->customer_latitude,
        $schedule->customer_longitude
    );
    
    // 2. Validate distance
    $maxDistance = config('pjp.max_checkin_distance', 500); // meters
    if ($distance > $maxDistance) {
        throw new ValidationException(
            "You are {$distance}m away. Maximum allowed: {$maxDistance}m"
        );
    }
    
    // 3. Validate GPS accuracy
    if ($accuracy > 50) {
        throw new ValidationException("GPS accuracy too low: {$accuracy}m");
    }
    
    // 4. Check duplicate
    $recent = PjpSchedule::where('pjp_plan_id', $schedule->pjp_plan_id)
        ->where('visit_status', 'in_progress')
        ->where('checkin_at', '>', now()->subMinutes(30))
        ->exists();
        
    if ($recent) {
        throw new ValidationException("Another visit in progress");
    }
    
    // 5. Update schedule
    $schedule->update([
        'visit_status' => 'in_progress',
        'checkin_at' => now(),
        'checkin_latitude' => $latitude,
        'checkin_longitude' => $longitude,
        'checkin_distance_meters' => $distance,
        'checkin_photo_url' => $photo ? $this->uploadPhoto($photo) : null,
    ]);
    
    return [
        'success' => true,
        'distance' => $distance,
        'message' => "Check-in successful at {$schedule->customer_name}",
    ];
}
```

### Distance Calculation (Haversine Formula)

```php
private function calculateDistance($lat1, $lon1, $lat2, $lon2)
{
    $earthRadius = 6371000; // meters
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
         
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return round($earthRadius * $c); // meters
}
```

---

## PJP Import Pattern - External App Integration

**Slug:** `pjp-import-pattern`
**Category:** pattern

Staging pattern untuk import PJP dari mobile apps eksternal dengan validation & approval

### Context

## Use Case

- Sales team sudah pakai mobile app lain untuk PJP
- Perlu migrate existing PJP data ke DOME
- Import recurring (weekly/monthly)
- Data dari multiple sources (app A, app B, Excel)

## Requirements

1. **Flexible Format** - Support CSV, Excel, JSON API
2. **Auto-matching** - Match salesperson & customer codes
3. **Validation** - Detect errors before import
4. **Preview** - Show what will be imported
5. **Approval** - Manager review before commit
6. **Audit Trail** - Track import history

### Solution

## Import Flow Pattern

```
┌──────────────────────────────────────────────────┐
│ Step 1: Upload & Parse                           │
│ - Upload CSV/Excel file                          │
│ - Parse rows → insert to pjp_imports (pending)  │
│ - Store original data                            │
└──────────────────────────────────────────────────┘
                    ↓
┌──────────────────────────────────────────────────┐
│ Step 2: Auto-Matching                            │
│ - Match external_salesperson_code → users       │
│ - Match external_customer_code → customers      │
│ - Set matched flags (true/false)                │
└──────────────────────────────────────────────────┘
                    ↓
┌──────────────────────────────────────────────────┐
│ Step 3: Validation                               │
│ - Check date validity (not in past)             │
│ - Check duplicates (same day, same customer)    │
│ - Check overlapping times                        │
│ - Store errors in validation_errors (JSON)      │
└──────────────────────────────────────────────────┘
                    ↓
┌──────────────────────────────────────────────────┐
│ Step 4: Preview                                  │
│ - Show table: valid vs error rows               │
│ - Highlight mismatches                           │
│ - Allow manual correction                        │
└──────────────────────────────────────────────────┘
                    ↓
┌──────────────────────────────────────────────────┐
│ Step 5: Approval                                 │
│ - Admin/manager approve import                   │
│ - Can approve all valid or select specific rows │
│ - Reject rows with errors                        │
└──────────────────────────────────────────────────┘
                    ↓
┌──────────────────────────────────────────────────┐
│ Step 6: Create PJP Plans & Schedules            │
│ - Group by salesperson + week                    │
│ - Create pjp_plans records                       │
│ - Create pjp_schedules for each visit           │
│ - Link back to pjp_imports                       │
└──────────────────────────────────────────────────┘
```

## CSV Format Standard

```csv
external_pjp_id,external_salesperson_code,external_customer_code,visit_date,visit_time_start,visit_purpose,visit_notes
PJP2026001,SALES001,CUST12345,2026-02-20,09:00,regular,Regular monthly visit
PJP2026002,SALES001,CUST12346,2026-02-20,10:30,follow_up,Follow up pending order
PJP2026003,SALES002,CUST12347,2026-02-21,08:00,collection,Collect payment due
```

## Validation Rules

```php
$validationRules = [
    'visit_date' => [
        'required',
        'date',
        'after_or_equal:today', // No past dates
        'before:' . now()->addMonths(3), // Max 3 months ahead
    ],
    'visit_time_start' => [
        'required',
        'date_format:H:i',
    ],
    'external_salesperson_code' => [
        'required',
        'exists_or_matchable:users,employee_code', // Custom rule
    ],
    'external_customer_code' => [
        'required',
        'exists_or_matchable:tgu_ms_retailer,retailer_code',
    ],
];
```

### Implementation

## Service Implementation

```php
// PjpImportService::parseAndStage()
public function parseAndStage($file, $source, $userId)
{
    $batchId = 'PJPIMP-' . now()->format('Y-m-d-His');
    $rows = $this->parseFile($file); // CSV/Excel parser
    
    foreach ($rows as $row) {
        // Auto-match salesperson
        $salesperson = $this->matchSalesperson($row['external_salesperson_code']);
        
        // Auto-match customer
        $customer = $this->matchCustomer($row['external_customer_code']);
        
        // Validate
        $errors = $this->validateRow($row, $salesperson, $customer);
        
        // Insert to staging
        PjpImport::create([
            'import_batch_id' => $batchId,
            'source' => $source,
            'external_pjp_id' => $row['external_pjp_id'],
            'external_salesperson_code' => $row['external_salesperson_code'],
            'external_customer_code' => $row['external_customer_code'],
            'salesperson_id' => $salesperson?->id,
            'salesperson_matched' => $salesperson !== null,
            'customer_id' => $customer?->retailer_code,
            'customer_matched' => $customer !== null,
            'visit_date' => $row['visit_date'],
            'visit_time_start' => $row['visit_time_start'],
            'visit_purpose' => $row['visit_purpose'],
            'visit_notes' => $row['visit_notes'],
            'validation_errors' => $errors,
            'status' => empty($errors) ? 'validated' : 'pending',
            'import_by' => $userId,
        ]);
    }
    
    return $batchId;
}
```

---

