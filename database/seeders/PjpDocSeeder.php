<?php

namespace Database\Seeders;

use App\Models\DomeDocTable;
use App\Models\DomeDocWorkflow;
use App\Models\DomeDocConcept;
use App\Models\DomeDocErd;
use Illuminate\Database\Seeder;

class PjpDocSeeder extends Seeder
{
    public function run(): void
    {
        $this->info('📅 Seeding PJP (Plan Journey Plan) documentation...');

        // =====================================================
        // CONCEPT DOCUMENTATION
        // =====================================================

        DomeDocConcept::updateOrCreate(
            ['slug' => 'pjp-gps-validation'],
            [
                'title' => 'PJP GPS Validation System',
                'category' => 'rule',
                'summary' => 'GPS-based validation untuk ensure visit authenticity dan prevent fraud check-ins',
                'context' => <<<'MD'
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
MD,
                'solution' => <<<'MD'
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
MD,
                'implementation' => <<<'MD'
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
MD,
            ]
        );

        DomeDocConcept::updateOrCreate(
            ['slug' => 'pjp-import-pattern'],
            [
                'title' => 'PJP Import Pattern - External App Integration',
                'category' => 'pattern',
                'summary' => 'Staging pattern untuk import PJP dari mobile apps eksternal dengan validation & approval',
                'context' => <<<'MD'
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
MD,
                'solution' => <<<'MD'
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
MD,
                'implementation' => <<<'MD'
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
MD,
            ]
        );

        // =====================================================
        // WORKFLOW DOCUMENTATION
        // =====================================================

        DomeDocWorkflow::updateOrCreate(
            ['slug' => 'pjp-weekly-planning-workflow'],
            [
                'title' => 'PJP Weekly Planning Workflow',
                'summary' => 'End-to-end workflow untuk create, submit, approve, dan execute weekly PJP',
                'trigger' => <<<'MD'
## Triggers

- **Weekly**: Salesperson creates PJP untuk minggu depan (Thursday/Friday)
- **Monthly**: Manager sets monthly targets, salespeople create PJPs
- **Ad-hoc**: Follow-up tasks dari Customer Intelligence
MD,
                'steps' => <<<'MD'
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
MD,
            ]
        );

        // =====================================================
        // TABLE DOCUMENTATION
        // =====================================================

        DomeDocTable::updateOrCreate(
            ['table_name' => 'pjp_plans', 'connection' => 'mysql'],
            [
                'display_name' => 'PJP Plans (Master)',
                'purpose' => 'Master planning untuk PJP periode (weekly/monthly) per salesperson dengan approval workflow',
                'fields' => [
                    ['name' => 'id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Primary key', 'relation' => null],
                    ['name' => 'plan_code', 'type' => 'varchar(50)', 'nullable' => false, 'description' => 'Unique plan code: PJP-2026-W08-001', 'relation' => null],
                    ['name' => 'plan_type', 'type' => 'enum(daily,weekly,monthly)', 'nullable' => false, 'description' => 'Tipe planning period', 'relation' => null],
                    ['name' => 'period_start', 'type' => 'date', 'nullable' => false, 'description' => 'Start date of period', 'relation' => null],
                    ['name' => 'period_end', 'type' => 'date', 'nullable' => false, 'description' => 'End date of period', 'relation' => null],
                    ['name' => 'week_number', 'type' => 'int', 'nullable' => true, 'description' => 'Week ke berapa dalam tahun (1-52)', 'relation' => null],
                    ['name' => 'salesperson_id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Salesperson assigned', 'relation' => ['table' => 'users', 'column' => 'id']],
                    ['name' => 'salesperson_name', 'type' => 'varchar(255)', 'nullable' => true, 'description' => 'Salesperson name (denormalized)', 'relation' => null],
                    ['name' => 'status', 'type' => 'enum(draft,submitted,approved,rejected,completed)', 'nullable' => false, 'description' => 'PJP workflow status', 'relation' => null],
                    ['name' => 'approved_by', 'type' => 'bigint', 'nullable' => true, 'description' => 'Manager who approved', 'relation' => ['table' => 'users', 'column' => 'id']],
                    ['name' => 'approved_at', 'type' => 'timestamp', 'nullable' => true, 'description' => 'Approval timestamp', 'relation' => null],
                    ['name' => 'total_planned_visits', 'type' => 'int', 'nullable' => false, 'description' => 'Total visits planned (calculated)', 'relation' => null],
                    ['name' => 'total_completed_visits', 'type' => 'int', 'nullable' => false, 'description' => 'Total visits completed (calculated)', 'relation' => null],
                    ['name' => 'achievement_percentage', 'type' => 'decimal(5,2)', 'nullable' => false, 'description' => 'Achievement % (completed/planned)', 'relation' => null],
                    ['name' => 'created_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Created timestamp', 'relation' => null],
                    ['name' => 'updated_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Updated timestamp', 'relation' => null],
                ],
                'notes' => 'Workflow: draft → submitted → approved → completed. Achievement updated daily by CalculatePjpAchievementJob.',
                'doc_updated_at' => now(),
            ]
        );

        DomeDocTable::updateOrCreate(
            ['table_name' => 'pjp_schedules', 'connection' => 'mysql'],
            [
                'display_name' => 'PJP Schedules (Daily Visits)',
                'purpose' => 'Detail jadwal kunjungan harian dengan check-in/check-out GPS tracking',
                'fields' => [
                    ['name' => 'id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Primary key', 'relation' => null],
                    ['name' => 'pjp_plan_id', 'type' => 'bigint', 'nullable' => false, 'description' => 'FK to pjp_plans', 'relation' => ['table' => 'pjp_plans', 'column' => 'id']],
                    ['name' => 'customer_id', 'type' => 'varchar(50)', 'nullable' => false, 'description' => 'retailer_code from RCM', 'relation' => ['table' => 'tgu_ms_retailer', 'column' => 'retailer_code']],
                    ['name' => 'customer_name', 'type' => 'varchar(255)', 'nullable' => false, 'description' => 'Customer name (denormalized)', 'relation' => null],
                    ['name' => 'visit_date', 'type' => 'date', 'nullable' => false, 'description' => 'Scheduled visit date', 'relation' => null],
                    ['name' => 'visit_time_start', 'type' => 'time', 'nullable' => true, 'description' => 'Planned start time (e.g., 09:00)', 'relation' => null],
                    ['name' => 'visit_sequence', 'type' => 'int', 'nullable' => false, 'description' => 'Route order (1,2,3...)', 'relation' => null],
                    ['name' => 'visit_purpose', 'type' => 'enum(regular,follow_up,collection,new_prospect,complaint)', 'nullable' => false, 'description' => 'Purpose of visit', 'relation' => null],
                    ['name' => 'visit_status', 'type' => 'enum(planned,in_progress,completed,cancelled,rescheduled)', 'nullable' => false, 'description' => 'Current visit status', 'relation' => null],
                    ['name' => 'checkin_at', 'type' => 'timestamp', 'nullable' => true, 'description' => 'Check-in timestamp', 'relation' => null],
                    ['name' => 'checkin_latitude', 'type' => 'decimal(10,8)', 'nullable' => true, 'description' => 'Check-in GPS latitude', 'relation' => null],
                    ['name' => 'checkin_longitude', 'type' => 'decimal(11,8)', 'nullable' => true, 'description' => 'Check-in GPS longitude', 'relation' => null],
                    ['name' => 'checkin_distance_meters', 'type' => 'int', 'nullable' => true, 'description' => 'Distance dari customer location (meters)', 'relation' => null],
                    ['name' => 'checkout_at', 'type' => 'timestamp', 'nullable' => true, 'description' => 'Check-out timestamp', 'relation' => null],
                    ['name' => 'visit_duration_minutes', 'type' => 'int', 'nullable' => true, 'description' => 'Visit duration (auto-calculated)', 'relation' => null],
                    ['name' => 'visit_notes', 'type' => 'text', 'nullable' => true, 'description' => 'Visit notes dari salesperson', 'relation' => null],
                    ['name' => 'visit_result', 'type' => 'enum(success_order,success_no_order,not_met,shop_closed,other)', 'nullable' => true, 'description' => 'Visit outcome', 'relation' => null],
                    ['name' => 'order_value', 'type' => 'decimal(15,2)', 'nullable' => true, 'description' => 'Order value jika success', 'relation' => null],
                    ['name' => 'created_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Created timestamp', 'relation' => null],
                    ['name' => 'updated_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Updated timestamp', 'relation' => null],
                ],
                'notes' => 'GPS validation max 500m. Index: (pjp_plan_id, visit_date), customer_id, visit_status. CASCADE delete when plan deleted.',
                'doc_updated_at' => now(),
            ]
        );

        DomeDocTable::updateOrCreate(
            ['table_name' => 'pjp_imports', 'connection' => 'mysql'],
            [
                'display_name' => 'PJP Imports (Staging)',
                'purpose' => 'Staging table untuk import PJP dari external apps/CSV dengan validation & approval',
                'fields' => [
                    ['name' => 'id', 'type' => 'bigint', 'nullable' => false, 'description' => 'Primary key', 'relation' => null],
                    ['name' => 'import_batch_id', 'type' => 'varchar(50)', 'nullable' => false, 'description' => 'Batch ID: PJPIMP-2026-02-18-001', 'relation' => null],
                    ['name' => 'source', 'type' => 'varchar(100)', 'nullable' => false, 'description' => 'mobile_app, excel, csv, api', 'relation' => null],
                    ['name' => 'external_pjp_id', 'type' => 'varchar(100)', 'nullable' => true, 'description' => 'ID dari external system', 'relation' => null],
                    ['name' => 'external_salesperson_code', 'type' => 'varchar(50)', 'nullable' => true, 'description' => 'Salesperson code dari external', 'relation' => null],
                    ['name' => 'external_customer_code', 'type' => 'varchar(50)', 'nullable' => true, 'description' => 'Customer code dari external', 'relation' => null],
                    ['name' => 'salesperson_id', 'type' => 'bigint', 'nullable' => true, 'description' => 'Matched user ID', 'relation' => ['table' => 'users', 'column' => 'id']],
                    ['name' => 'salesperson_matched', 'type' => 'boolean', 'nullable' => false, 'description' => 'Auto-match success flag', 'relation' => null],
                    ['name' => 'customer_id', 'type' => 'varchar(50)', 'nullable' => true, 'description' => 'Matched retailer_code', 'relation' => ['table' => 'tgu_ms_retailer', 'column' => 'retailer_code']],
                    ['name' => 'customer_matched', 'type' => 'boolean', 'nullable' => false, 'description' => 'Auto-match success flag', 'relation' => null],
                    ['name' => 'visit_date', 'type' => 'date', 'nullable' => false, 'description' => 'Planned visit date', 'relation' => null],
                    ['name' => 'validation_errors', 'type' => 'json', 'nullable' => true, 'description' => 'Array of validation error messages', 'relation' => null],
                    ['name' => 'status', 'type' => 'enum(pending,validated,approved,rejected,imported)', 'nullable' => false, 'description' => 'Import status workflow', 'relation' => null],
                    ['name' => 'approved_by', 'type' => 'bigint', 'nullable' => true, 'description' => 'Admin who approved import', 'relation' => ['table' => 'users', 'column' => 'id']],
                    ['name' => 'pjp_plan_id', 'type' => 'bigint', 'nullable' => true, 'description' => 'Created plan after import', 'relation' => ['table' => 'pjp_plans', 'column' => 'id']],
                    ['name' => 'pjp_schedule_id', 'type' => 'bigint', 'nullable' => true, 'description' => 'Created schedule after import', 'relation' => ['table' => 'pjp_schedules', 'column' => 'id']],
                    ['name' => 'created_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Created timestamp', 'relation' => null],
                    ['name' => 'updated_at', 'type' => 'timestamp', 'nullable' => false, 'description' => 'Updated timestamp', 'relation' => null],
                ],
                'notes' => 'Similar pattern to customer_imports. Auto-matching by codes, preview before commit, audit trail.',
                'doc_updated_at' => now(),
            ]
        );

        // =====================================================
        // ERD DOCUMENTATION
        // =====================================================

        DomeDocErd::updateOrCreate(
            ['slug' => 'pjp-erd'],
            [
                'title' => 'PJP (Plan Journey Plan) ERD',
                'scope' => 'module',
                'description' => 'Entity relationships for PJP planning, visit tracking, and import system',
                'entities' => [
                    ['table' => 'pjp_plans', 'alias' => 'PJP Plans (Master)', 'connection' => 'mysql', 'key_columns' => ['id', 'plan_code', 'status']],
                    ['table' => 'pjp_schedules', 'alias' => 'Visit Schedules', 'connection' => 'mysql', 'key_columns' => ['id', 'visit_date', 'visit_status']],
                    ['table' => 'pjp_imports', 'alias' => 'Import Staging', 'connection' => 'mysql', 'key_columns' => ['id', 'import_batch_id']],
                    ['table' => 'users', 'alias' => 'Users (Salespeople)', 'connection' => 'mysql', 'key_columns' => ['id', 'name']],
                    ['table' => 'tgu_ms_retailer', 'alias' => 'Customers (SQL Server)', 'connection' => 'sqlsrv_tgu', 'key_columns' => ['retailer_code', 'retailer_name']],
                    ['table' => 'customer_health_scores', 'alias' => 'Customer Intelligence', 'connection' => 'mysql', 'key_columns' => ['customer_id', 'health_status']],
                ],
                'relationships' => [
                    ['from_table' => 'pjp_plans', 'from_column' => 'salesperson_id', 'to_table' => 'users', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'Plan assigned to salesperson'],
                    ['from_table' => 'pjp_plans', 'from_column' => 'approved_by', 'to_table' => 'users', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'Plan approved by manager'],
                    ['from_table' => 'pjp_schedules', 'from_column' => 'pjp_plan_id', 'to_table' => 'pjp_plans', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'Schedule belongs to plan'],
                    ['from_table' => 'pjp_schedules', 'from_column' => 'customer_id', 'to_table' => 'tgu_ms_retailer', 'to_column' => 'retailer_code', 'type' => 'many_to_one', 'description' => 'Schedule for customer'],
                    ['from_table' => 'pjp_imports', 'from_column' => 'salesperson_id', 'to_table' => 'users', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'Import matched salesperson'],
                    ['from_table' => 'pjp_imports', 'from_column' => 'pjp_plan_id', 'to_table' => 'pjp_plans', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'Import created plan'],
                    ['from_table' => 'pjp_imports', 'from_column' => 'pjp_schedule_id', 'to_table' => 'pjp_schedules', 'to_column' => 'id', 'type' => 'many_to_one', 'description' => 'Import created schedule'],
                ],
                'mermaid' => <<<'MERMAID'
erDiagram
    pjp_plans }o--|| users : "salesperson"
    pjp_plans }o--o| users : "approved by"
    pjp_schedules }o--|| pjp_plans : "belongs to"
    pjp_schedules }o--|| tgu_ms_retailer : "visit customer"
    pjp_imports }o--o| users : "matched salesperson"
    pjp_imports }o--o| pjp_plans : "created plan"
    pjp_imports }o--o| pjp_schedules : "created schedule"

    pjp_plans {
        bigint id PK
        varchar plan_code UK
        enum plan_type "weekly|monthly"
        date period_start
        date period_end
        bigint salesperson_id FK
        enum status "draft|submitted|approved|completed"
        bigint approved_by FK
        int total_planned_visits
        int total_completed_visits
        decimal achievement_percentage
    }

    pjp_schedules {
        bigint id PK
        bigint pjp_plan_id FK
        varchar customer_id FK
        date visit_date
        time visit_time_start
        int visit_sequence
        enum visit_purpose
        enum visit_status "planned|completed|cancelled"
        timestamp checkin_at
        decimal checkin_latitude
        decimal checkin_longitude
        int checkin_distance_meters
        timestamp checkout_at
        int visit_duration_minutes
        text visit_notes
        enum visit_result
    }

    pjp_imports {
        bigint id PK
        varchar import_batch_id
        varchar source "csv|excel|api"
        varchar external_pjp_id
        varchar external_salesperson_code
        varchar external_customer_code
        bigint salesperson_id FK "Matched"
        boolean salesperson_matched
        varchar customer_id "Matched"
        boolean customer_matched
        date visit_date
        json validation_errors
        enum status "pending|validated|imported"
        bigint pjp_plan_id FK "Created"
        bigint pjp_schedule_id FK "Created"
    }

    users {
        bigint id PK
        varchar name
        varchar employee_code
    }

    tgu_ms_retailer {
        varchar retailer_code PK
        varchar retailer_name
        decimal latitude
        decimal longitude
    }

    customer_health_scores {
        varchar customer_id PK
        enum health_status
        int days_overdue
    }
MERMAID,
                'notes' => <<<'MD'
## Data Flow

### PJP Planning Flow
1. Salesperson creates `pjp_plans` (status=draft)
2. Adds visits to `pjp_schedules` (multiple per plan)
3. Submits for approval (status=submitted)
4. Manager approves (status=approved)
5. Salesperson executes visits (check-in/check-out)
6. System calculates achievement (plan completed)

### Import Flow
1. Upload CSV → parse to `pjp_imports` (status=pending)
2. Auto-match salesperson & customer by codes
3. Validate data, store errors in validation_errors
4. Admin approves import
5. Create `pjp_plans` (grouped by salesperson+week)
6. Create `pjp_schedules` (individual visits)
7. Update `pjp_imports` with created IDs

### Customer Intelligence Integration
- When creating PJP, system suggests customers from `customer_health_scores`
- Priority: health_status=critical, high days_overdue
- Auto-add to schedule with visit_purpose=follow_up

## Key Points

- **Cascade Delete**: Delete pjp_plans → auto delete pjp_schedules
- **GPS Validation**: checkin_distance_meters must be <500m
- **Achievement Calc**: Daily job updates total_completed_visits & achievement_percentage
- **Import Audit**: pjp_imports keeps original data + link to created records
MD,
                'doc_updated_at' => now(),
            ]
        );

        $this->info('✅ PJP documentation seeded!');
        $this->info('   Run: php artisan dome:sync-docs');
    }

    protected function info($message)
    {
        echo $message . PHP_EOL;
    }
}
