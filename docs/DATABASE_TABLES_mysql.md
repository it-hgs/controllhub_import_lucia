# DOME Application Database (MySQL Local)

> Connection: `mysql`
> Tables: 8
> Auto-generated on 2026-02-18 13:53:00

---
## `customer_health_scores` (Customer Health Scores)

**Purpose:** Customer Intelligence: RFM analysis dan health monitoring untuk identifikasi customer at-risk

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `id` | `bigint` | NO | Primary key | - |
| `customer_id` | `varchar(50)` | NO | retailer_code dari RCM (UNIQUE) | → tgu_ms_retailer.retailer_code |
| `customer_name` | `varchar(255)` | NO | Nama customer | - |
| `rfm_score` | `decimal(3,1)` | NO | RFM score (1-10): average of R+F+M | - |
| `recency_score` | `int` | NO | Recency score (1-10): days since last order | - |
| `frequency_score` | `int` | NO | Frequency score (1-10): order count 6mo | - |
| `monetary_score` | `int` | NO | Monetary score (1-10): total value 6mo | - |
| `health_status` | `enum(healthy,at_risk,critical)` | NO | Health status berdasarkan order pattern | - |
| `segment` | `varchar(50)` | YES | champion|loyal|potential|need_attention|hibernating | - |
| `last_order_date` | `date` | YES | Tanggal order terakhir | - |
| `expected_next_order_date` | `date` | YES | Expected order date (dari pattern historical) | - |
| `days_overdue` | `int` | NO | Days overdue dari expected date | - |
| `avg_order_cycle_days` | `int` | YES | Average hari antara order (historical pattern) | - |
| `total_value_6mo` | `decimal(15,2)` | NO | Total value 6 bulan terakhir (Rp) | - |
| `avg_order_value` | `decimal(15,2)` | NO | Average order value (Rp) | - |
| `order_count_6mo` | `int` | NO | Jumlah order 6 bulan terakhir | - |
| `potential_lost_revenue` | `decimal(15,2)` | NO | Estimasi lost revenue jika dormant (Rp) | - |
| `last_calculated_at` | `timestamp` | YES | Waktu terakhir di-calculate | - |
| `created_at` | `timestamp` | NO | Created timestamp | - |
| `updated_at` | `timestamp` | NO | Updated timestamp | - |

### Notes

Updated daily by UpdateCustomerHealthScoresJob (02:00). Index: customer_id (UNIQUE), health_status, segment, days_overdue, rfm_score.


---

## `pjp_imports` (PJP Imports (Staging))

**Purpose:** Staging table untuk import PJP dari external apps/CSV dengan validation & approval

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `id` | `bigint` | NO | Primary key | - |
| `import_batch_id` | `varchar(50)` | NO | Batch ID: PJPIMP-2026-02-18-001 | - |
| `source` | `varchar(100)` | NO | mobile_app, excel, csv, api | - |
| `external_pjp_id` | `varchar(100)` | YES | ID dari external system | - |
| `external_salesperson_code` | `varchar(50)` | YES | Salesperson code dari external | - |
| `external_customer_code` | `varchar(50)` | YES | Customer code dari external | - |
| `salesperson_id` | `bigint` | YES | Matched user ID | → users.id |
| `salesperson_matched` | `boolean` | NO | Auto-match success flag | - |
| `customer_id` | `varchar(50)` | YES | Matched retailer_code | → tgu_ms_retailer.retailer_code |
| `customer_matched` | `boolean` | NO | Auto-match success flag | - |
| `visit_date` | `date` | NO | Planned visit date | - |
| `validation_errors` | `json` | YES | Array of validation error messages | - |
| `status` | `enum(pending,validated,approved,rejected,imported)` | NO | Import status workflow | - |
| `approved_by` | `bigint` | YES | Admin who approved import | → users.id |
| `pjp_plan_id` | `bigint` | YES | Created plan after import | → pjp_plans.id |
| `pjp_schedule_id` | `bigint` | YES | Created schedule after import | → pjp_schedules.id |
| `created_at` | `timestamp` | NO | Created timestamp | - |
| `updated_at` | `timestamp` | NO | Updated timestamp | - |

### Notes

Similar pattern to customer_imports. Auto-matching by codes, preview before commit, audit trail.


---

## `pjp_plans` (PJP Plans (Master))

**Purpose:** Master planning untuk PJP periode (weekly/monthly) per salesperson dengan approval workflow

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `id` | `bigint` | NO | Primary key | - |
| `plan_code` | `varchar(50)` | NO | Unique plan code: PJP-2026-W08-001 | - |
| `plan_type` | `enum(daily,weekly,monthly)` | NO | Tipe planning period | - |
| `period_start` | `date` | NO | Start date of period | - |
| `period_end` | `date` | NO | End date of period | - |
| `week_number` | `int` | YES | Week ke berapa dalam tahun (1-52) | - |
| `salesperson_id` | `bigint` | NO | Salesperson assigned | → users.id |
| `salesperson_name` | `varchar(255)` | YES | Salesperson name (denormalized) | - |
| `status` | `enum(draft,submitted,approved,rejected,completed)` | NO | PJP workflow status | - |
| `approved_by` | `bigint` | YES | Manager who approved | → users.id |
| `approved_at` | `timestamp` | YES | Approval timestamp | - |
| `total_planned_visits` | `int` | NO | Total visits planned (calculated) | - |
| `total_completed_visits` | `int` | NO | Total visits completed (calculated) | - |
| `achievement_percentage` | `decimal(5,2)` | NO | Achievement % (completed/planned) | - |
| `created_at` | `timestamp` | NO | Created timestamp | - |
| `updated_at` | `timestamp` | NO | Updated timestamp | - |

### Notes

Workflow: draft → submitted → approved → completed. Achievement updated daily by CalculatePjpAchievementJob.


---

## `pjp_schedules` (PJP Schedules (Daily Visits))

**Purpose:** Detail jadwal kunjungan harian dengan check-in/check-out GPS tracking

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `id` | `bigint` | NO | Primary key | - |
| `pjp_plan_id` | `bigint` | NO | FK to pjp_plans | → pjp_plans.id |
| `customer_id` | `varchar(50)` | NO | retailer_code from RCM | → tgu_ms_retailer.retailer_code |
| `customer_name` | `varchar(255)` | NO | Customer name (denormalized) | - |
| `visit_date` | `date` | NO | Scheduled visit date | - |
| `visit_time_start` | `time` | YES | Planned start time (e.g., 09:00) | - |
| `visit_sequence` | `int` | NO | Route order (1,2,3...) | - |
| `visit_purpose` | `enum(regular,follow_up,collection,new_prospect,complaint)` | NO | Purpose of visit | - |
| `visit_status` | `enum(planned,in_progress,completed,cancelled,rescheduled)` | NO | Current visit status | - |
| `checkin_at` | `timestamp` | YES | Check-in timestamp | - |
| `checkin_latitude` | `decimal(10,8)` | YES | Check-in GPS latitude | - |
| `checkin_longitude` | `decimal(11,8)` | YES | Check-in GPS longitude | - |
| `checkin_distance_meters` | `int` | YES | Distance dari customer location (meters) | - |
| `checkout_at` | `timestamp` | YES | Check-out timestamp | - |
| `visit_duration_minutes` | `int` | YES | Visit duration (auto-calculated) | - |
| `visit_notes` | `text` | YES | Visit notes dari salesperson | - |
| `visit_result` | `enum(success_order,success_no_order,not_met,shop_closed,other)` | YES | Visit outcome | - |
| `order_value` | `decimal(15,2)` | YES | Order value jika success | - |
| `created_at` | `timestamp` | NO | Created timestamp | - |
| `updated_at` | `timestamp` | NO | Updated timestamp | - |

### Notes

GPS validation max 500m. Index: (pjp_plan_id, visit_date), customer_id, visit_status. CASCADE delete when plan deleted.


---

## `sales_dashboard_cache` (Sales Dashboard Cache)

**Purpose:** Cache persistent untuk dashboard data. Layer 2 caching setelah Redis.

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `id` | `bigint` | NO | Primary key | - |
| `cache_key` | `varchar(255)` | NO | Unique cache key (UNIQUE index) | - |
| `cache_data` | `json` | NO | Cached dashboard data | - |
| `period_type` | `enum(hourly,daily,monthly,yearly)` | NO | Tipe periode cache | - |
| `filter_hash` | `varchar(32)` | YES | MD5 hash dari filter parameters | - |
| `cached_at` | `timestamp` | NO | Waktu cache dibuat | - |
| `expires_at` | `timestamp` | NO | Waktu cache expire (indexed) | - |
| `hit_count` | `int` | NO | Jumlah cache hit untuk monitoring | - |

### Notes

Auto-cleanup oleh CleanupOldDashboardCache job (daily at 02:00). Index pada cache_key (UNIQUE), expires_at, period_type.


---

## `sales_dashboard_views` (Sales Dashboard View Logs)

**Purpose:** Audit log untuk tracking dashboard usage dan popular filters

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `id` | `bigint` | NO | Primary key | - |
| `user_id` | `bigint` | NO | User yang view dashboard | → users.id |
| `dashboard_type` | `varchar(50)` | NO | Tipe dashboard: main, branch, personal, export | - |
| `filters_applied` | `json` | YES | Filter yang diapply user (analytics) | - |
| `export_format` | `varchar(20)` | YES | Format export jika dashboard_type=export | - |
| `file_size` | `bigint` | YES | File size untuk export (bytes) | - |
| `viewed_at` | `timestamp` | NO | Waktu view/export | - |

### Notes

Untuk analytics: user adoption, popular filters, export usage. Index pada user_id, viewed_at. Auto-archive data >90 hari.


---

## `sales_follow_up_tasks` (Sales Follow-up Tasks)

**Purpose:** Task management untuk sales follow-up actions (call, visit, email) berdasarkan Customer Intelligence

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `id` | `bigint` | NO | Primary key | - |
| `customer_id` | `varchar(50)` | NO | retailer_code dari RCM | → tgu_ms_retailer.retailer_code |
| `customer_name` | `varchar(255)` | NO | Nama customer | - |
| `task_type` | `enum(call,visit,email,cross_sell,quote_followup)` | NO | Tipe task action | - |
| `priority` | `enum(urgent,high,medium,low)` | NO | Priority level | - |
| `reason` | `enum(dormant,declining,overdue,cross_sell_opportunity,quote_pending)` | NO | Alasan task dibuat | - |
| `description` | `text` | YES | Detail task (auto-generated atau manual) | - |
| `potential_revenue` | `decimal(15,2)` | NO | Estimasi revenue impact (Rp) | - |
| `assigned_to` | `bigint` | YES | User ID salesperson assigned | → users.id |
| `due_date` | `date` | NO | Task due date | - |
| `status` | `enum(pending,in_progress,completed,cancelled)` | NO | Task status | - |
| `completed_at` | `timestamp` | YES | Completion timestamp | - |
| `completion_notes` | `text` | YES | Notes saat complete task | - |
| `created_by` | `bigint` | YES | User yang create task | → users.id |
| `created_at` | `timestamp` | NO | Created timestamp | - |
| `updated_at` | `timestamp` | NO | Updated timestamp | - |

### Notes

Auto-generated by GenerateFollowUpTasksJob (daily 07:00). Manual task juga bisa. Index: customer_id, assigned_to, status, priority, due_date, task_type.


---

## `sales_targets` (Sales Targets)

**Purpose:** Master data target penjualan per periode (company/branch/salesperson/product level)

### Fields

| Field | Type | Null | Description | Relation |
|-------|------|------|-------------|----------|
| `id` | `bigint` | NO | Primary key | - |
| `target_period` | `varchar(7)` | NO | Periode target (YYYY-MM format) | - |
| `target_type` | `enum(company,branch,salesperson,product)` | NO | Level target | - |
| `target_entity_id` | `bigint` | YES | ID entity (NULL untuk company-wide) | - |
| `entity_name` | `varchar(255)` | YES | Nama entity (denormalized untuk performance) | - |
| `target_amount` | `decimal(18,2)` | NO | Target amount dalam rupiah | - |
| `achieved_amount` | `decimal(18,2)` | NO | Realisasi amount (calculated) | - |
| `achievement_percentage` | `decimal(5,2)` | NO | Persentase pencapaian (calculated) | - |
| `notes` | `text` | YES | Catatan tambahan | - |
| `created_by` | `bigint` | NO | User yang membuat target | → users.id |
| `updated_by` | `bigint` | YES | User yang update terakhir | → users.id |
| `created_at` | `timestamp` | NO | Waktu pembuatan | - |
| `updated_at` | `timestamp` | NO | Waktu update terakhir | - |

### Notes

achievement_percentage di-update otomatis oleh CalculateSalesTargetAchievement job (daily). Index: UNIQUE (target_period, target_type, target_entity_id)


---

