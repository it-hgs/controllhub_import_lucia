# PJP UI Planning - Separate Dashboard

**Document Version**: 1.0  
**Created**: February 18, 2026  
**Module**: Plan Journey Plan (PJP)  
**Dashboard Type**: Standalone (Separate from Sales Dashboard)

---

## 1. Overview

### Dashboard Positioning
**PJP Dashboard** adalah dashboard **terpisah** dari Sales Dashboard dengan fokus pada:
- **Planning**: Weekly/monthly PJP creation & approval
- **Execution**: Real-time visit tracking dengan GPS
- **Performance**: Visit achievement & route efficiency
- **Import**: CSV/Excel import dari external apps

**Why Separate?**
- Different user personas (Field salespeople vs managers)
- Different workflows (Planning vs Analytics)
- Different update frequency (Real-time vs Daily batch)
- Avoid performance bottleneck di Sales Dashboard

---

## 2. Dashboard Structure

### 2.1 Navigation Position

```
┌─ Main Navigation ─────────────────────────────────┐
│                                                     │
│  Dashboard (Home)                                  │
│  Sales Dashboard  ← Analytics-focus                │
│  PJP Dashboard    ← PLANNING & EXECUTION-focus     │
│  Customer Import                                   │
│  Invoice Management                                │
│  ...                                               │
└────────────────────────────────────────────────────┘
```

**Route**: `/pjp-dashboard`  
**Icon**: `heroicon-o-map` atau `heroicon-o-calendar`  
**Menu Group**: "Sales Operations"

### 2.2 Page Components

```php
// PjpDashboardPage.php
protected function getHeaderWidgets(): array
{
    return [
        // Row 1: KPI Cards
        PjpWeeklyProgressWidget::class,    // This Week Progress
        PjpAchievementRateWidget::class,   // Achievement vs Target
        PjpTodayVisitsWidget::class,       // Today's Visit Status
        PjpRouteEfficiencyWidget::class,   // Avg km/visit
    ];
}

protected function getFooterWidgets(): array
{
    return [
        // Row 2: Charts & Maps
        PjpVisitTrendChartWidget::class,        // Line: Daily visits
        PjpCustomerCoverageChartWidget::class,  // Pie: Visited vs Not
        
        // Row 3: Tables
        PjpUpcomingVisitsTableWidget::class,    // Next 3 days schedule
        PjpTeamAchievementTableWidget::class,   // Team leaderboard
        
        // Row 4: Quick Actions
        PjpQuickActionsWidget::class,           // Buttons: Create PJP, Import, etc
    ];
}
```

---

## 3. Widget Specifications

### Widget 1: Weekly Progress Card
**Component**: `PjpWeeklyProgressWidget`  
**Type**: Stats Widget (Single KPI)  
**Size**: 1/4 width (col-span-1)

**Data**:
```php
$weekNumber = now()->weekOfYear;
$plan = PjpPlan::where('salesperson_id', auth()->id())
    ->where('week_number', $weekNumber)
    ->first();

return [
    'label' => 'This Week Progress',
    'value' => $plan->total_completed_visits . ' / ' . $plan->total_planned_visits,
    'description' => 'Week ' . $weekNumber . ' (' . $plan->period_start->format('M d') . ' - ' . $plan->period_end->format('M d') . ')',
    'chart' => [8, 12, 15, 18, 20], // Daily cumulative
    'color' => $plan->achievement_percentage >= 80 ? 'success' : 'warning',
];
```

**Appearance**:
```
┌─ This Week Progress ─────────────┐
│                                   │
│  18 / 25                          │
│  Week 8 (Feb 19 - Feb 25)        │
│                                   │
│  [Mini trend chart: 📈]          │
│                                   │
│  Achievement: 72%                 │
└──────────────────────────────────┘
```

---

### Widget 2: Achievement Rate Card
**Component**: `PjpAchievementRateWidget`  
**Type**: Stats Widget with Progress Bar  
**Size**: 1/4 width

**Data**:
```php
$thisWeek = PjpPlan::currentWeek(auth()->id())->first();
$lastWeek = PjpPlan::lastWeek(auth()->id())->first();

return [
    'label' => 'Achievement Rate',
    'value' => round($thisWeek->achievement_percentage) . '%',
    'description' => ($thisWeek->achievement_percentage > $lastWeek->achievement_percentage)
        ? '↑ ' . round($thisWeek->achievement_percentage - $lastWeek->achievement_percentage) . '% vs last week'
        : '↓ ' . round($lastWeek->achievement_percentage - $thisWeek->achievement_percentage) . '% vs last week',
    'color' => $thisWeek->achievement_percentage >= 90 ? 'success' : 
               ($thisWeek->achievement_percentage >= 75 ? 'warning' : 'danger'),
];
```

---

### Widget 3: Today's Visits Card
**Component**: `PjpTodayVisitsWidget`  
**Type**: Stats Widget with List  
**Size**: 1/4 width

**Data**:
```php
$today = PjpSchedule::whereHas('plan', fn($q) => $q->where('salesperson_id', auth()->id()))
    ->whereDate('visit_date', today())
    ->get();

$completed = $today->where('visit_status', 'completed')->count();
$inProgress = $today->where('visit_status', 'in_progress')->count();
$pending = $today->where('visit_status', 'planned')->count();

return [
    'label' => "Today's Visits",
    'value' => $completed . ' / ' . $today->count(),
    'description' => $inProgress . ' in progress, ' . $pending . ' pending',
    'extraAttributes' => [
        'class' => $completed >= $today->count() ? 'border-success-500' : '',
    ],
];
```

**Appearance**:
```
┌─ Today's Visits ────────────┐
│                              │
│  5 / 8                       │
│  2 in progress, 1 pending    │
│                              │
│  ● 5 Completed               │
│  ⏳ 2 In Progress            │
│  ○ 1 Planned                 │
└─────────────────────────────┘
```

---

### Widget 4: Route Efficiency Card
**Component**: `PjpRouteEfficiencyWidget`  
**Type**: Stats Widget  
**Size**: 1/4 width

**Data**:
```php
// Calculate average km per visit this week
$schedules = PjpSchedule::thisWeek(auth()->id())->completed()->get();
$totalDistance = $schedules->sum('calculated_distance_km');
$totalVisits = $schedules->count();

return [
    'label' => 'Route Efficiency',
    'value' => $totalVisits > 0 ? round($totalDistance / $totalVisits, 1) . ' km/visit' : 'N/A',
    'description' => 'Total: ' . round($totalDistance) . ' km this week',
    'icon' => 'heroicon-o-map',
];
```

---

### Widget 5: Visit Trend Chart
**Component**: `PjpVisitTrendChartWidget`  
**Type**: Line Chart Widget  
**Size**: 1/2 width (col-span-2)

**Chart Data**:
```php
protected function getData(): array
{
    $weeks = PjpPlan::where('salesperson_id', auth()->id())
        ->where('week_number', '>=', now()->subWeeks(12)->weekOfYear)
        ->orderBy('week_number')
        ->get();

    return [
        'datasets' => [
            [
                'label' => 'Planned Visits',
                'data' => $weeks->pluck('total_planned_visits'),
                'borderColor' => '#9333ea', // purple
            ],
            [
                'label' => 'Completed Visits',
                'data' => $weeks->pluck('total_completed_visits'),
                'borderColor' => '#22c55e', // green
            ],
        ],
        'labels' => $weeks->map(fn($w) => 'Week ' . $w->week_number),
    ];
}
```

**Appearance**:
```
┌─ Visit Trend (Last 12 Weeks) ─────────────────────────────┐
│                                                             │
│  40 ┤                                    ●                 │
│  30 ┤                      ●           ●   ●               │
│  20 ┤          ●         ●   ●       ●       ●             │
│  10 ┤    ●   ●   ●     ●       ●   ●           ●           │
│   0 └─────────────────────────────────────────────────     │
│      W1  W2  W3  W4  W5  W6  W7  W8  W9  W10 W11 W12      │
│                                                             │
│  ─── Planned Visits     ─── Completed Visits               │
└────────────────────────────────────────────────────────────┘
```

---

### Widget 6: Customer Coverage Chart
**Component**: `PjpCustomerCoverageChartWidget`  
**Type**: Pie/Donut Chart  
**Size**: 1/2 width

**Chart Data**:
```php
protected function getData(): array
{
    $territory = auth()->user()->territory;
    
    // Total customers in territory
    $totalCustomers = DB::connection('sqlsrv_tgu')
        ->table('tgu_ms_retailer')
        ->where('territory_code', $territory)
        ->where('active_flag', 'Y')
        ->count();
    
    // Visited customers (last 30 days)
    $visitedCustomers = PjpSchedule::whereHas('plan', fn($q) => $q->where('salesperson_id', auth()->id()))
        ->where('visit_date', '>=', now()->subDays(30))
        ->where('visit_status', 'completed')
        ->distinct('customer_id')
        ->count();
    
    $notVisited = $totalCustomers - $visitedCustomers;
    
    return [
        'datasets' => [
            [
                'data' => [$visitedCustomers, $notVisited],
                'backgroundColor' => ['#22c55e', '#ef4444'],
            ],
        ],
        'labels' => [
            'Visited (Last 30 Days)',
            'Not Visited',
        ],
    ];
}
```

**Appearance**:
```
┌─ Customer Coverage (Last 30 Days) ────┐
│                                        │
│          ██████                        │
│      ███░░░░░░███                      │
│    ██░░░░░░░░░░░██                    │
│   ██░░░░░░░░░░░░░██                   │
│   ██░░░░░░░░░░░░░██                   │
│    ██░░░░░░░░░░░██                    │
│      ███░░░░░███                      │
│          ██████                        │
│                                        │
│  ■ Visited: 142 (65%)                 │
│  ■ Not Visited: 78 (35%)              │
└───────────────────────────────────────┘
```

---

### Widget 7: Upcoming Visits Table
**Component**: `PjpUpcomingVisitsTableWidget`  
**Type**: Table Widget  
**Size**: Full width (col-span-3)

**Columns**:
- Date (with day name)
- Customer Name
- Visit Time
- Purpose
- Status Badge
- Quick Action (Check-in button)

**Data**:
```php
protected function getTableQuery(): Builder
{
    return PjpSchedule::query()
        ->whereHas('plan', fn($q) => $q->where('salesperson_id', auth()->id()))
        ->where('visit_date', '>=', today())
        ->where('visit_date', '<=', today()->addDays(3))
        ->orderBy('visit_date')
        ->orderBy('visit_sequence');
}
```

**Actions**:
- **Check-in** (if visit_date = today)
- **View Route** (Google Maps)
- **Edit Schedule**
- **Cancel Visit**

**Appearance**:
```
┌─ Upcoming Visits (Next 3 Days) ──────────────────────────────────────┐
│                                                                        │
│  Date           Customer           Time    Purpose      Status        │
│  ─────────────────────────────────────────────────────────────────   │
│  Mon, Feb 19    Toko Jaya Abadi   09:00   Regular      [Planned]     │
│  Mon, Feb 19    TB Maju Jaya      10:30   Follow-up    [Planned]     │
│  Mon, Feb 19    Warung Bahagia    14:00   Collection   [Planned]     │
│  Tue, Feb 20    Toko Sentosa      08:30   Regular      [Planned]     │
│  Tue, Feb 20    TB Sinar Jaya     11:00   New Prospect [Planned]     │
│                                                                        │
│  ⟳ Refresh          + Add Visit          📥 Import                   │
└───────────────────────────────────────────────────────────────────────┘
```

---

### Widget 8: Team Achievement Table (Manager View)
**Component**: `PjpTeamAchievementTableWidget`  
**Type**: Table Widget  
**Size**: Full width  
**Visibility**: Managers only

**Columns**:
- Salesperson Name
- This Week (Completed / Planned)
- Achievement %
- Avg Duration per Visit
- Total Distance (km)
- Trend (vs last week)
- Quick Action (View Details)

**Data**:
```php
protected function getTableQuery(): Builder
{
    return PjpPlan::query()
        ->where('week_number', now()->weekOfYear)
        ->whereHas('salesperson', fn($q) => $q->where('manager_id', auth()->id()))
        ->with('salesperson')
        ->orderByDesc('achievement_percentage');
}
```

**Appearance**:
```
┌─ Team Achievement (Week 8) ───────────────────────────────────────────┐
│                                                                         │
│  Salesperson        This Week    Achievement  Avg Duration  Trend      │
│  ────────────────────────────────────────────────────────────────────  │
│  Ahmad Salim        18 / 20      90%         45 min        ↑ +5%      │
│  Budi Santoso       15 / 18      83%         38 min        ↑ +2%      │
│  Cahyo Wibowo       12 / 15      80%         52 min        ↓ -3%      │
│  Dewi Lestari       10 / 16      63%         41 min        ↓ -12%     │
│                                                                         │
│  🏆 Top Performer   📉 Need Attention                                  │
└────────────────────────────────────────────────────────────────────────┘
```

---

### Widget 9: Quick Actions Panel
**Component**: `PjpQuickActionsWidget`  
**Type**: Custom View Widget  
**Size**: Full width

**Buttons**:
1. ➕ **Create New PJP** → Opens PjpPlanResource create page
2. 📥 **Import PJP** → Opens PjpImportResource
3. 📊 **View My PJP History** → Filters PjpPlanResource by user
4. 🗺️ **Today's Route Map** → Opens map view with all today's visits
5. 📱 **Open Mobile App** (Optional) → QR code for mobile app

**Appearance**:
```
┌─ Quick Actions ───────────────────────────────────────────────┐
│                                                                 │
│  [➕ Create New PJP]  [📥 Import PJP]  [📊 View History]      │
│  [🗺️ Today's Route]  [📱 Mobile App]                          │
│                                                                 │
└────────────────────────────────────────────────────────────────┘
```

---

## 4. Page Layout (Full Structure)

```php
// app/Filament/Pages/PjpDashboard.php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard;

class PjpDashboard extends Dashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-map';
    protected static ?string $navigationLabel = 'PJP Dashboard';
    protected static ?string $title = 'Plan Journey Plan Dashboard';
    protected static ?string $navigationGroup = 'Sales Operations';
    protected static ?int $navigationSort = 2;
    
    protected static string $view = 'filament.pages.pjp-dashboard';
    
    public function getColumns(): int | string | array
    {
        return [
            'default' => 1,
            'sm' => 2,
            'md' => 3,
            'lg' => 4,
        ];
    }
    
    protected function getHeaderWidgets(): array
    {
        return [
            Widgets\PjpWeeklyProgressWidget::class,
            Widgets\PjpAchievementRateWidget::class,
            Widgets\PjpTodayVisitsWidget::class,
            Widgets\PjpRouteEfficiencyWidget::class,
        ];
    }
    
    protected function getFooterWidgets(): array
    {
        return [
            Widgets\PjpVisitTrendChartWidget::class,
            Widgets\PjpCustomerCoverageChartWidget::class,
            Widgets\PjpUpcomingVisitsTableWidget::class,
            Widgets\PjpTeamAchievementTableWidget::class, // Only for managers
            Widgets\PjpQuickActionsWidget::class,
        ];
    }
}
```

---

## 5. Filters & Customization

### 5.1 Filter Panel (Top of Dashboard)

```php
public array $filters = [
    'week_number' => null,    // Dropdown: Week 1-52
    'period_type' => 'week',  // Toggle: week|month
    'salesperson_id' => null, // Only for managers
];

protected function getHeaderActions(): array
{
    return [
        FiltersAction::make()
            ->form([
                Forms\Components\Select::make('week_number')
                    ->options(range(1, 52))
                    ->label('Week Number')
                    ->placeholder('Current Week'),
                    
                Forms\Components\ToggleButtons::make('period_type')
                    ->options([
                        'week' => 'Weekly',
                        'month' => 'Monthly',
                    ])
                    ->inline(),
                    
                Forms\Components\Select::make('salesperson_id')
                    ->relationship('salesperson', 'name')
                    ->visible(fn() => auth()->user()->isManager())
                    ->placeholder('All Salespeople'),
            ]),
    ];
}
```

### 5.2 Refresh Strategy

**Auto-refresh**:
- Real-time updates untuk visit status (using Livewire polling)
- Refresh interval: 30 seconds (configurable)

```php
protected $pollInterval = '30s';

public function poll()
{
    $this->emitSelf('$refresh');
}
```

**Manual Refresh**:
- Refresh button di header
- Pull-to-refresh on mobile

---

## 6. Role-Based Views

### 6.1 Field Salesperson View

**Focus**: Execution & Daily Tracking

**Visible Widgets**:
- ✅ Weekly Progress
- ✅ Achievement Rate
- ✅ Today's Visits
- ✅ Route Efficiency
- ✅ Visit Trend Chart
- ✅ Upcoming Visits Table
- ✅ Quick Actions
- ❌ Team Achievement (hidden)

### 6.2 Sales Manager View

**Focus**: Team Monitoring & Approval

**Visible Widgets**:
- ✅ All salesperson widgets PLUS:
- ✅ Team Achievement Table
- ✅ Filter by salesperson
- ✅ Approval pending notifications

**Additional Features**:
- Approve/reject PJP plans
- View team GPS trail
- Export team reports

---

## 7. Mobile Responsiveness

### Mobile Layout (< 768px)

```
┌────────────────────────────┐
│ PJP Dashboard             │
│ [≡ Menu]          [Filter]│
├────────────────────────────┤
│ This Week Progress         │
│ 18 / 25 visits (72%)      │
├────────────────────────────┤
│ Today's Visits: 5 / 8     │
│ ● Toko Jaya [Check-in]    │
│ ○ TB Maju                 │
├────────────────────────────┤
│ [Create PJP] [Import]     │
├────────────────────────────┤
│ (Charts collapsed)         │
└────────────────────────────┘
```

**Mobile Optimizations**:
- Stack widgets vertically
- Collapse charts by default (expandable)
- Large touch targets for buttons
- Swipe gestures for navigation

---

## 8. Integration Points

### 8.1 Navigation to Other Modules

**From PJP Dashboard**:
- Click customer name → Customer detail page
- Click visit → PJP schedule detail (check-in/out history)
- Quick action "Import" → PjpImportResource

**To PJP Dashboard**:
- Sales Dashboard widget "High-Priority Customers" → Link to create PJP
- Customer Health Score detail → "Add to PJP" button

### 8.2 Notifications

**Real-time Notifications** (Filament Notifications):
- "New PJP approved by manager"
- "Visit due in 30 minutes"
- "Weekly achievement: 85% complete!"

```php
Notification::make()
    ->title('Visit Starting Soon')
    ->body('Toko Jaya Abadi visit in 30 minutes')
    ->icon('heroicon-o-clock')
    ->actions([
        Action::make('view_route')
            ->button()
            ->url(fn() => route('pjp.route-map', ['schedule' => $schedule->id])),
    ])
    ->send();
```

---

## 9. Performance Optimization

### 9.1 Caching Strategy

**Cache Keys**:
```php
// Cache user's weekly stats (5 minutes)
Cache::remember(
    "pjp.weekly_stats.{$userId}.week_{$weekNumber}",
    now()->addMinutes(5),
    fn() => $this->calculateWeeklyStats()
);

// Cache team achievement (1 minute for managers)
Cache::remember(
    "pjp.team_achievement.manager_{$managerId}.week_{$weekNumber}",
    now()->addMinute(),
    fn() => $this->calculateTeamAchievement()
);
```

### 9.2 Query Optimization

**Eager Loading**:
```php
PjpSchedule::with([
    'plan.salesperson',
    'plan.approvedBy',
    'customer:retailer_code,retailer_name,latitude,longitude'
])
->where(...) // filters
->get();
```

**Index Strategy**:
- `(salesperson_id, week_number)` for quick user filtering
- `(visit_date, visit_status)` for daily queries
- `(pjp_plan_id, visit_sequence)` for route display

---

## 10. Implementation Checklist

### Phase 1: Core Dashboard Structure (8 hours)
- [ ] Create `PjpDashboard` page class
- [ ] Setup layout with header/footer widgets
- [ ] Configure responsive grid
- [ ] Add navigation menu item
- [ ] Setup role-based visibility

### Phase 2: KPI Widgets (12 hours)
- [ ] `PjpWeeklyProgressWidget` - Weekly progress card
- [ ] `PjpAchievementRateWidget` - Achievement vs target
- [ ] `PjpTodayVisitsWidget` - Today's visit status
- [ ] `PjpRouteEfficiencyWidget` - Avg km/visit
- [ ] Add mini charts to cards
- [ ] Implement color-coded status

### Phase 3: Chart Widgets (10 hours)
- [ ] `PjpVisitTrendChartWidget` - Last 12 weeks line chart
- [ ] `PjpCustomerCoverageChartWidget` - Pie chart (visited/not visited)
- [ ] Configure Chart.js options
- [ ] Add interactive tooltips
- [ ] Responsive chart sizing

### Phase 4: Table Widgets (10 hours)
- [ ] `PjpUpcomingVisitsTableWidget` - Next 3 days schedule
- [ ] `PjpTeamAchievementTableWidget` - Team leaderboard (manager view)
- [ ] Add table actions (Check-in, View Route, Edit)
- [ ] Implement sorting & filtering
- [ ] Add bulk actions

### Phase 5: Quick Actions Panel (6 hours)
- [ ] `PjpQuickActionsWidget` - Action buttons panel
- [ ] Link to PJP creation
- [ ] Link to import module
- [ ] Route map integration
- [ ] Mobile app QR code (optional)

### Phase 6: Filters & Customization (8 hours)
- [ ] Week/Month selector
- [ ] Salesperson filter (manager view)
- [ ] Date range picker
- [ ] Save filter preferences
- [ ] Export functionality

### Phase 7: Real-time Features (8 hours)
- [ ] Livewire polling (30s interval)
- [ ] Real-time visit status updates
- [ ] Push notifications for visit reminders
- [ ] WebSocket integration (optional, for instant updates)

### Phase 8: Mobile Optimization (6 hours)
- [ ] Responsive layout adjustments
- [ ] Touch-friendly UI elements
- [ ] Collapse/expand charts on mobile
- [ ] Swipe gestures
- [ ] Mobile navigation

### Phase 9: Performance Tuning (6 hours)
- [ ] Implement caching layers
- [ ] Optimize database queries
- [ ] Add indexes
- [ ] Lazy-load heavy widgets
- [ ] Profile & benchmark

### Phase 10: Testing & Polish (6 hours)
- [ ] Test all widgets with real data
- [ ] Cross-browser compatibility
- [ ] Mobile device testing
- [ ] Fix UI bugs
- [ ] User acceptance testing

---

## 11. Effort Estimation

| Phase | Task | Hours | Days |
|-------|------|-------|------|
| 1 | Core Dashboard Structure | 8 | 1 |
| 2 | KPI Widgets | 12 | 1.5 |
| 3 | Chart Widgets | 10 | 1.25 |
| 4 | Table Widgets | 10 | 1.25 |
| 5 | Quick Actions Panel | 6 | 0.75 |
| 6 | Filters & Customization | 8 | 1 |
| 7 | Real-time Features | 8 | 1 |
| 8 | Mobile Optimization | 6 | 0.75 |
| 9 | Performance Tuning | 6 | 0.75 |
| 10 | Testing & Polish | 6 | 0.75 |
| **TOTAL** | | **80 hours** | **10 days** |

**Assumptions**:
- Developer familiar dengan Filament 3.x
- No major design changes during development
- Back-end models & services sudah ready (from PJP_PLANNING.md)
- 8 jam kerja efektif per hari

---

## 12. Dependencies

**Required Before Starting**:
1. ✅ PJP database tables migrated (`pjp_plans`, `pjp_schedules`)
2. ✅ PJP models created (`PjpPlan`, `PjpSchedule`)
3. ⏳ PJP services implemented (`PjpPlanService`, `PjpVisitService`)
4. ⏳ PJP resources created (`PjpPlanResource`, `PjpScheduleResource`)

**Optional Enhancements** (can be added later):
- GPS map visualization (Google Maps API)
- Route optimization algorithm
- Mobile app integration
- Advanced analytics (ML-based insights)

---

## 13. Success Metrics

**After Implementation, Measure**:
1. **User Adoption**: % of salespeople using PJP dashboard weekly
2. **Page Load Time**: < 2 seconds for dashboard initial load
3. **Real-time Updates**: < 5 seconds latency for status changes
4. **Mobile Usage**: % of check-ins done via mobile responsive dashboard
5. **Manager Satisfaction**: Survey score for team monitoring features

**Target KPIs**:
- 90% salesperson adoption within 1 month
- 95% of visits tracked via GPS check-in
- 80%+ average weekly achievement rate
- 30% reduction in manual PJP reporting time

---

## 14. Future Enhancements (Post-MVP)

### Version 2.0 Features
1. **AI-Powered Route Optimization**
   - Machine learning untuk suggest optimal visit sequence
   - Traffic-aware routing (Google Maps integration)

2. **Predictive Analytics**
   - Predict which customers likely to order based on visit history
   - Suggest best visit time for each customer

3. **Gamification**
   - Leaderboard badges
   - Achievement milestones
   - Team challenges

4. **Integration with External Apps**
   - Salesforce integration
   - WhatsApp notifications
   - Calendar sync (Google Calendar)

5. **Advanced Reporting**
   - Custom report builder
   - Automated weekly email reports
   - Executive summary dashboard

---

**End of PJP UI Planning Document**

_Next Step: Begin Phase 1 implementation after PJP back-end services are complete._
