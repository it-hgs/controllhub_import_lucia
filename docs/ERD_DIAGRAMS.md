# DOME ERD (Entity Relationship Diagrams)

> Auto-generated on 2026-02-18 13:53:00
> Total ERDs: 2

---
## Sales Dashboard ERD

**Slug:** `sales-dashboard-erd`
**Scope:** module

Entity relationships for sales dashboard with caching, target management, and customer intelligence

### Entities

| Table | Alias | Connection |
|-------|-------|------------|
| `sales_targets` | Sales Targets | mysql |
| `sales_dashboard_cache` | Dashboard Cache | mysql |
| `sales_dashboard_views` | View Logs | mysql |
| `customer_health_scores` | Customer Health (RFM) | mysql |
| `sales_follow_up_tasks` | Follow-up Tasks | mysql |
| `users` | Users | mysql |
| `tgu_tr_invoice_h_driver` | Invoice Headers (SQL Server) | sqlsrv_tgu |
| `tgu_ms_retailer` | Customers (SQL Server) | sqlsrv_tgu |

### Relationships

| From | To | Type | Description |
|------|-----|------|-------------|
| `sales_targets.created_by` | `users.id` | many_to_one | User who created target |
| `sales_targets.updated_by` | `users.id` | many_to_one | User who updated target |
| `sales_dashboard_views.user_id` | `users.id` | many_to_one | User who viewed dashboard |
| `customer_health_scores.customer_id` | `tgu_ms_retailer.retailer_code` | many_to_one | Customer reference from RCM |
| `sales_follow_up_tasks.customer_id` | `tgu_ms_retailer.retailer_code` | many_to_one | Customer reference |
| `sales_follow_up_tasks.assigned_to` | `users.id` | many_to_one | Salesperson assigned |
| `sales_follow_up_tasks.created_by` | `users.id` | many_to_one | User who created task |

### Mermaid Diagram

```mermaid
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
```

### Notes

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

---

## PJP (Plan Journey Plan) ERD

**Slug:** `pjp-erd`
**Scope:** module

Entity relationships for PJP planning, visit tracking, and import system

### Entities

| Table | Alias | Connection |
|-------|-------|------------|
| `pjp_plans` | PJP Plans (Master) | mysql |
| `pjp_schedules` | Visit Schedules | mysql |
| `pjp_imports` | Import Staging | mysql |
| `users` | Users (Salespeople) | mysql |
| `tgu_ms_retailer` | Customers (SQL Server) | sqlsrv_tgu |
| `customer_health_scores` | Customer Intelligence | mysql |

### Relationships

| From | To | Type | Description |
|------|-----|------|-------------|
| `pjp_plans.salesperson_id` | `users.id` | many_to_one | Plan assigned to salesperson |
| `pjp_plans.approved_by` | `users.id` | many_to_one | Plan approved by manager |
| `pjp_schedules.pjp_plan_id` | `pjp_plans.id` | many_to_one | Schedule belongs to plan |
| `pjp_schedules.customer_id` | `tgu_ms_retailer.retailer_code` | many_to_one | Schedule for customer |
| `pjp_imports.salesperson_id` | `users.id` | many_to_one | Import matched salesperson |
| `pjp_imports.pjp_plan_id` | `pjp_plans.id` | many_to_one | Import created plan |
| `pjp_imports.pjp_schedule_id` | `pjp_schedules.id` | many_to_one | Import created schedule |

### Mermaid Diagram

```mermaid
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
```

### Notes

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

---

