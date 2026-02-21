# PJP (Plan Journey Plan) Module - Planning Document

**Feature**: Plan Journey Plan (PJP) - Sales Collection Schedule System  
**Created**: 2026-02-18  
**Updated**: 2026-02-19  
**Status**: ✅ Implementation Complete  
**Priority**: High  
**Estimated Effort**: 48 hours / 7 days  

---

## 📋 TODO LIST - Implementasi PJP Module

### Day 1 (2026-02-19) - Database & Models ✅ COMPLETED
- [x] Create migration `pjp_codes` (Master code PJP)
- [x] Create migration `pjp_assignments` (Retailer-PJP assignments)
- [x] Create Model `PjpCode` with helper methods
- [x] Create Model `PjpAssignment` with sync methods
- [x] Create Seeder untuk 18 PJP codes
- [x] Test schedule generation logic

### Day 1 (2026-02-19) - Filament Resources ✅ COMPLETED
- [x] Create `PjpAssignmentResource` with Filament 4 command
- [x] Customize table with columns, filters, and actions
- [x] Create `PjpAssignmentImporter` for CSV import
- [x] Add header widgets (stats overview)
- [x] Add tabs for quick filtering (Today, Changes, Not Synced, etc.)
- [x] Add bulk actions for sync to SQL Server

---

## ✅ Implementation Summary (2026-02-19)

### Files Created

**Migrations:**
- `database/migrations/2026_02_19_093803_create_pjp_codes_table.php`
- `database/migrations/2026_02_19_093838_create_pjp_assignments_table.php`

**Models:**
- `app/Models/PjpCode.php` - Master PJP codes with schedule logic
- `app/Models/PjpAssignment.php` - Retailer assignments with sync capability

**Seeder:**
- `database/seeders/PjpCodeSeeder.php` - Seeds 18 PJP codes

**Filament Resource:**
- `app/Filament/Resources/PjpAssignments/PjpAssignmentResource.php`
- `app/Filament/Resources/PjpAssignments/Pages/ListPjpAssignments.php`
- `app/Filament/Resources/PjpAssignments/Pages/CreatePjpAssignment.php`
- `app/Filament/Resources/PjpAssignments/Pages/ViewPjpAssignment.php`
- `app/Filament/Resources/PjpAssignments/Pages/EditPjpAssignment.php`
- `app/Filament/Resources/PjpAssignments/Tables/PjpAssignmentsTable.php`
- `app/Filament/Resources/PjpAssignments/Widgets/PjpAssignmentStatsWidget.php`
- `app/Filament/Resources/PjpAssignments/Schemas/PjpAssignmentForm.php`
- `app/Filament/Resources/PjpAssignments/Schemas/PjpAssignmentInfolist.php`

**Importer:**
- `app/Filament/Imports/PjpAssignmentImporter.php`

### Features Implemented

1. **CSV Import** - Import PJP data from CSV with columns:
   - Retailer Code → retailer_code
   - Retailer → retailer_name
   - SR CODE → sr_code
   - PJP → pjp_code

2. **Change Detection** - Automatically compares imported pjp_code with original alternate_route from SQL Server

3. **Sync to SQL Server** - Bulk action to sync PJP assignments to tgu_ms_retailer.alternate_route

4. **Filtering:**
   - By PJP code
   - By Sales (SR Code)
   - By date (active for specific date)
   - Has changes / No changes
   - Synced / Not synced

5. **Tabs:**
   - Semua (All)
   - Hari Ini (Today's active schedule)
   - Perubahan (Has changes)
   - Belum Sync (Not synced)
   - Minggu Ganjil (Biweekly odd weeks)
   - Minggu Genap (Biweekly even weeks)
   - Weekly

6. **Stats Widget:**
   - Total records
   - Today's schedule count with active codes
   - Records with changes
   - Records not synced

---

## 1. Sistem Code PJP (PENTING!)

### 1.1 Konsep Dasar

PJP adalah sistem penjadwalan **penagihan/collection** sales ke toko (retailer). Setiap toko memiliki **1 code PJP** yang menentukan kapan toko tersebut harus ditagih.

### 1.2 Format Code PJP

Ada **18 code PJP** yang terbagi menjadi 2 tipe:

#### A. Code "B" - Biweekly (2x sebulan)

**Format: B[X][Y]**

| Karakter | Posisi | Nilai | Arti |
|----------|--------|-------|------|
| B | Prefix | - | Biweekly (2 minggu sekali) |
| X | Digit 1 | 1 | Minggu GANJIL (ke-1 dan ke-3) |
| | | 2 | Minggu GENAP (ke-2 dan ke-4) |
| Y | Digit 2 | 1-6 | Hari (1=Senin, 2=Selasa, ..., 6=Sabtu) |

**Penentuan Minggu:**
```
Tanggal 1-7   → Minggu ke-1 (GANJIL)
Tanggal 8-14  → Minggu ke-2 (GENAP)
Tanggal 15-21 → Minggu ke-3 (GANJIL)
Tanggal 22-31 → Minggu ke-4 (GENAP)
```

**Daftar Code B (12 code):**

| Code | Minggu | Hari | Contoh (Feb 2026) |
|------|--------|------|-------------------|
| B11 | Ganjil (1,3) | Senin | 2 Feb, 16 Feb |
| B12 | Ganjil (1,3) | Selasa | 3 Feb, 17 Feb |
| B13 | Ganjil (1,3) | Rabu | 4 Feb, 18 Feb |
| B14 | Ganjil (1,3) | Kamis | 5 Feb, 19 Feb |
| B15 | Ganjil (1,3) | Jumat | 6 Feb, 20 Feb |
| B16 | Ganjil (1,3) | Sabtu | 7 Feb, 21 Feb |
| B21 | Genap (2,4) | Senin | 9 Feb, 23 Feb |
| B22 | Genap (2,4) | Selasa | 10 Feb, 24 Feb |
| B23 | Genap (2,4) | Rabu | 11 Feb, 25 Feb |
| B24 | Genap (2,4) | Kamis | 12 Feb, 26 Feb |
| B25 | Genap (2,4) | Jumat | 13 Feb, 27 Feb |
| B26 | Genap (2,4) | Sabtu | 14 Feb, 28 Feb |

**Frekuensi: 2x sebulan**

---

#### B. Code "W" - Weekly (4x sebulan)

**Format: W[Y]**

| Karakter | Posisi | Nilai | Arti |
|----------|--------|-------|------|
| W | Prefix | - | Weekly (setiap minggu) |
| Y | Digit 1 | 1-6 | Hari (1=Senin, 2=Selasa, ..., 6=Sabtu) |

**Daftar Code W (6 code):**

| Code | Hari | Contoh (Feb 2026) |
|------|------|-------------------|
| W1 | Senin | 2, 9, 16, 23 Feb |
| W2 | Selasa | 3, 10, 17, 24 Feb |
| W3 | Rabu | 4, 11, 18, 25 Feb |
| W4 | Kamis | 5, 12, 19, 26 Feb |
| W5 | Jumat | 6, 13, 20, 27 Feb |
| W6 | Sabtu | 7, 14, 21, 28 Feb |

**Frekuensi: 4x sebulan (setiap minggu)**

---

### 1.3 Contoh Penggunaan

```
Toko "ABC Store" → PJP Code: B11
- Ditagih setiap Senin di minggu ganjil
- Februari 2026: Senin 2 Feb, Senin 16 Feb

Toko "XYZ Mart" → PJP Code: W3
- Ditagih setiap Rabu
- Februari 2026: Rabu 4, 11, 18, 25 Feb
```

---

## 2. Business Requirements

### 2.1 Problem Statement
- Salesperson tidak punya jadwal kunjungan terstruktur
- Kunjungan customer tidak terencana dengan baik (inefficient route)
- Tidak ada tracking actual visit vs planned visit
- Sulit monitor produktivitas salesperson di lapangan
- Data PJP masih di aplikasi eksternal (manual import needed)
- Tidak ada GPS validation untuk visit

### 2.2 Business Goals
1. **Structured Planning** - Weekly/monthly PJP schedule per salesperson
2. **Route Optimization** - Efficient visit sequence berdasarkan geography
3. **Visit Tracking** - Check-in/check-out dengan GPS validation
4. **Achievement Monitoring** - Actual vs planned visit percentage
5. **Integration** - Import PJP dari aplikasi eksternal (mobile apps)
6. **Customer Intelligence Link** - Auto-prioritize high-risk customers

### 2.3 Success Metrics
- 90% salesperson compliance (submit PJP weekly)
- 80% visit achievement rate (actual vs planned)
- 30% increase in customer coverage
- GPS validation accuracy >95%
- Import success rate >98%

---

## 3. User Stories

### 3.1 Salesperson
```
As a Salesperson
I want to create weekly PJP schedule
So that I can plan my customer visits systematically
```

**Acceptance Criteria:**
- [ ] Create PJP for upcoming week
- [ ] Select customers to visit from territory
- [ ] Set visit date and estimated time
- [ ] Auto-suggest high-priority customers (from Customer Intelligence)
- [ ] See optimized route sequence
- [ ] Submit PJP for approval

### 2.2 Sales Manager
```
As a Sales Manager
I want to review and approve team's PJP
So that I can ensure proper customer coverage
```

**Acceptance Criteria:**
- [ ] View all team member's PJP submissions
- [ ] Approve/reject with notes
- [ ] See customer coverage gaps
- [ ] Monitor visit achievement daily
- [ ] Export PJP reports

### 2.3 Field Salesperson
```
As a Field Salesperson
I want to check-in when visiting customer
So that my visit is tracked and validated
```

**Acceptance Criteria:**
- [ ] View today's PJP schedule on mobile
- [ ] Check-in with GPS location
- [ ] Record visit notes and results
- [ ] Upload photos (optional)
- [ ] Mark visit status (completed/cancelled/rescheduled)
- [ ] Check-out when leaving

### 2.4 Admin
```
As an Admin
I want to import PJP data from external app
So that existing PJP data can be migrated
```

**Acceptance Criteria:**
- [ ] Upload PJP CSV/Excel file
- [ ] View import preview with validation
- [ ] Match salesperson and customers
- [ ] Approve import to production
- [ ] See import audit trail

---

## 3. Database Design

### 3.1 Core Tables

#### Table: `pjp_codes` (Master PJP Code) ⭐ NEW
```sql
CREATE TABLE pjp_codes (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(10) UNIQUE NOT NULL, -- B11, B12, W1, W2, etc
    
    -- Code Properties
    frequency_type ENUM('biweekly', 'weekly') NOT NULL, -- B=biweekly, W=weekly
    week_type ENUM('odd', 'even', 'all') NOT NULL, -- odd=minggu 1,3, even=2,4, all=semua
    day_of_week TINYINT NOT NULL, -- 1=Senin, 2=Selasa, ..., 6=Sabtu
    
    -- Display
    description VARCHAR(255) NULL, -- "Minggu Ganjil - Senin"
    day_name VARCHAR(20) NULL, -- "Senin", "Selasa", etc
    
    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    
    -- Metadata
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_code (code),
    INDEX idx_frequency (frequency_type),
    INDEX idx_day (day_of_week)
);

-- Seed data (18 codes)
INSERT INTO pjp_codes (code, frequency_type, week_type, day_of_week, description, day_name) VALUES
-- Biweekly Odd Week (B1x)
('B11', 'biweekly', 'odd', 1, 'Minggu Ganjil - Senin', 'Senin'),
('B12', 'biweekly', 'odd', 2, 'Minggu Ganjil - Selasa', 'Selasa'),
('B13', 'biweekly', 'odd', 3, 'Minggu Ganjil - Rabu', 'Rabu'),
('B14', 'biweekly', 'odd', 4, 'Minggu Ganjil - Kamis', 'Kamis'),
('B15', 'biweekly', 'odd', 5, 'Minggu Ganjil - Jumat', 'Jumat'),
('B16', 'biweekly', 'odd', 6, 'Minggu Ganjil - Sabtu', 'Sabtu'),
-- Biweekly Even Week (B2x)
('B21', 'biweekly', 'even', 1, 'Minggu Genap - Senin', 'Senin'),
('B22', 'biweekly', 'even', 2, 'Minggu Genap - Selasa', 'Selasa'),
('B23', 'biweekly', 'even', 3, 'Minggu Genap - Rabu', 'Rabu'),
('B24', 'biweekly', 'even', 4, 'Minggu Genap - Kamis', 'Kamis'),
('B25', 'biweekly', 'even', 5, 'Minggu Genap - Jumat', 'Jumat'),
('B26', 'biweekly', 'even', 6, 'Minggu Genap - Sabtu', 'Sabtu'),
-- Weekly (Wx)
('W1', 'weekly', 'all', 1, 'Setiap Senin', 'Senin'),
('W2', 'weekly', 'all', 2, 'Setiap Selasa', 'Selasa'),
('W3', 'weekly', 'all', 3, 'Setiap Rabu', 'Rabu'),
('W4', 'weekly', 'all', 4, 'Setiap Kamis', 'Kamis'),
('W5', 'weekly', 'all', 5, 'Setiap Jumat', 'Jumat'),
('W6', 'weekly', 'all', 6, 'Setiap Sabtu', 'Sabtu');
```

#### Table: `pjp_retailer_assignments` (Retailer - PJP Code Mapping) ⭐ NEW
```sql
CREATE TABLE pjp_retailer_assignments (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    
    -- Retailer (from SQL Server)
    retailer_code VARCHAR(50) NOT NULL, -- code from tgu_ms_retailer
    retailer_name VARCHAR(255) NULL,
    
    -- PJP Assignment
    pjp_code_id BIGINT NOT NULL, -- FK to pjp_codes
    
    -- Salesperson Assignment
    salesperson_id BIGINT NULL, -- FK to users
    salesperson_name VARCHAR(255) NULL,
    
    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    effective_from DATE NULL,
    effective_to DATE NULL,
    
    -- Metadata
    notes TEXT NULL,
    created_by BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE INDEX idx_retailer_unique (retailer_code),
    INDEX idx_pjp_code (pjp_code_id),
    INDEX idx_salesperson (salesperson_id),
    FOREIGN KEY (pjp_code_id) REFERENCES pjp_codes(id),
    FOREIGN KEY (salesperson_id) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);
```

#### Table: `pjp_generated_schedules` (Auto-Generated Collection Schedule) ⭐ NEW
```sql
CREATE TABLE pjp_generated_schedules (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    
    -- Schedule Date
    schedule_date DATE NOT NULL,
    year INT NOT NULL,
    month INT NOT NULL,
    week_of_month TINYINT NOT NULL, -- 1,2,3,4
    day_of_week TINYINT NOT NULL, -- 1=Senin...6=Sabtu
    
    -- PJP Code
    pjp_code_id BIGINT NOT NULL, -- FK to pjp_codes
    pjp_code VARCHAR(10) NOT NULL, -- Denormalized for quick access
    
    -- Retailer
    retailer_code VARCHAR(50) NOT NULL,
    retailer_name VARCHAR(255) NULL,
    retailer_address TEXT NULL,
    retailer_phone VARCHAR(50) NULL,
    retailer_latitude DECIMAL(10, 8) NULL,
    retailer_longitude DECIMAL(11, 8) NULL,
    
    -- Salesperson
    salesperson_id BIGINT NULL,
    salesperson_name VARCHAR(255) NULL,
    
    -- Visit Status
    visit_status ENUM('scheduled', 'visited', 'skipped', 'rescheduled') DEFAULT 'scheduled',
    visited_at TIMESTAMP NULL,
    visit_notes TEXT NULL,
    
    -- Metadata
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_date (schedule_date),
    INDEX idx_year_month (year, month),
    INDEX idx_pjp_code (pjp_code_id),
    INDEX idx_retailer (retailer_code),
    INDEX idx_salesperson (salesperson_id),
    INDEX idx_status (visit_status),
    UNIQUE INDEX idx_unique_schedule (schedule_date, retailer_code),
    FOREIGN KEY (pjp_code_id) REFERENCES pjp_codes(id),
    FOREIGN KEY (salesperson_id) REFERENCES users(id)
);
```

---

#### Table: `pjp_plans` (Master Planning - KEEP for advanced use)
```sql
CREATE TABLE pjp_plans (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    plan_code VARCHAR(50) UNIQUE NOT NULL, -- PJP-2026-W08-001
    
    -- Planning Period
    plan_type ENUM('daily', 'weekly', 'monthly') DEFAULT 'weekly',
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    week_number INT NULL, -- Week of year
    month_number INT NULL, -- Month of year
    year INT NOT NULL,
    
    -- Assignment
    salesperson_id BIGINT NOT NULL, -- FK to users
    salesperson_name VARCHAR(255),
    branch_id BIGINT NULL,
    territory VARCHAR(100) NULL,
    
    -- Status & Approval
    status ENUM('draft', 'submitted', 'approved', 'rejected', 'completed') DEFAULT 'draft',
    submitted_at TIMESTAMP NULL,
    approved_by BIGINT NULL, -- FK to users (manager)
    approved_at TIMESTAMP NULL,
    rejection_reason TEXT NULL,
    
    -- Statistics (calculated)
    total_planned_visits INT DEFAULT 0,
    total_completed_visits INT DEFAULT 0,
    total_cancelled_visits INT DEFAULT 0,
    achievement_percentage DECIMAL(5,2) DEFAULT 0,
    
    -- Metadata
    notes TEXT NULL,
    created_by BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_salesperson (salesperson_id),
    INDEX idx_period (period_start, period_end),
    INDEX idx_status (status),
    INDEX idx_week (year, week_number),
    FOREIGN KEY (salesperson_id) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);
```

#### Table: `pjp_schedules` (Daily Visit Schedule)
```sql
CREATE TABLE pjp_schedules (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    pjp_plan_id BIGINT NOT NULL, -- FK to pjp_plans
    
    -- Customer Information
    customer_id VARCHAR(50) NOT NULL, -- retailer_code from RCM
    customer_name VARCHAR(255) NOT NULL,
    customer_address TEXT NULL,
    customer_phone VARCHAR(50) NULL,
    customer_latitude DECIMAL(10, 8) NULL,
    customer_longitude DECIMAL(11, 8) NULL,
    
    -- Visit Planning
    visit_date DATE NOT NULL,
    visit_time_start TIME NULL, -- e.g., 09:00
    visit_time_end TIME NULL, -- e.g., 09:30
    visit_sequence INT DEFAULT 0, -- Route order: 1, 2, 3...
    visit_purpose ENUM('regular', 'follow_up', 'collection', 'new_prospect', 'complaint') DEFAULT 'regular',
    priority ENUM('high', 'medium', 'low') DEFAULT 'medium',
    
    -- Visit Execution
    visit_status ENUM('planned', 'in_progress', 'completed', 'cancelled', 'rescheduled') DEFAULT 'planned',
    
    -- Check-in Data
    checkin_at TIMESTAMP NULL,
    checkin_latitude DECIMAL(10, 8) NULL,
    checkin_longitude DECIMAL(11, 8) NULL,
    checkin_distance_meters INT NULL, -- Distance from customer location
    checkin_photo_url VARCHAR(500) NULL,
    
    -- Check-out Data
    checkout_at TIMESTAMP NULL,
    checkout_latitude DECIMAL(10, 8) NULL,
    checkout_longitude DECIMAL(11, 8) NULL,
    checkout_photo_url VARCHAR(500) NULL,
    
    -- Visit Results
    visit_duration_minutes INT NULL, -- auto-calculated
    visit_notes TEXT NULL,
    visit_result ENUM('success_order', 'success_no_order', 'not_met', 'shop_closed', 'other') NULL,
    order_value DECIMAL(15,2) NULL, -- If resulted in order
    
    -- Reschedule Info
    rescheduled_to DATE NULL,
    cancel_reason TEXT NULL,
    
    -- Metadata
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_pjp_plan (pjp_plan_id),
    INDEX idx_customer (customer_id),
    INDEX idx_visit_date (visit_date),
    INDEX idx_status (visit_status),
    INDEX idx_salesperson_date (pjp_plan_id, visit_date),
    FOREIGN KEY (pjp_plan_id) REFERENCES pjp_plans(id) ON DELETE CASCADE
);
```

#### Table: `pjp_imports` (Import Staging)
```sql
CREATE TABLE pjp_imports (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    
    -- Import Batch
    import_batch_id VARCHAR(50) NOT NULL, -- PJPIMP-2026-02-18-001
    source VARCHAR(100) NOT NULL, -- mobile_app, excel, csv, api
    original_filename VARCHAR(255) NULL,
    import_by BIGINT NULL, -- FK to users
    
    -- Raw Data (from external system)
    external_pjp_id VARCHAR(100) NULL, -- ID dari aplikasi eksternal
    external_salesperson_code VARCHAR(50) NULL,
    external_customer_code VARCHAR(50) NULL,
    
    -- Mapped Data
    salesperson_id BIGINT NULL, -- Matched to users
    salesperson_name VARCHAR(255) NULL,
    customer_id VARCHAR(50) NULL, -- Matched to tgu_ms_retailer
    customer_name VARCHAR(255) NULL,
    
    -- Schedule Data
    visit_date DATE NOT NULL,
    visit_time_start TIME NULL,
    visit_purpose VARCHAR(100) NULL,
    visit_notes TEXT NULL,
    
    -- Matching & Validation
    salesperson_matched BOOLEAN DEFAULT FALSE,
    customer_matched BOOLEAN DEFAULT FALSE,
    validation_errors JSON NULL, -- Array of error messages
    
    -- Import Status
    status ENUM('pending', 'validated', 'approved', 'rejected', 'imported') DEFAULT 'pending',
    approved_by BIGINT NULL,
    approved_at TIMESTAMP NULL,
    rejection_reason TEXT NULL,
    
    -- After Import
    pjp_plan_id BIGINT NULL, -- Created PJP plan
    pjp_schedule_id BIGINT NULL, -- Created schedule
    
    -- Metadata
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_batch (import_batch_id),
    INDEX idx_status (status),
    INDEX idx_salesperson_match (salesperson_id, salesperson_matched),
    INDEX idx_customer_match (customer_id, customer_matched),
    FOREIGN KEY (import_by) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    FOREIGN KEY (salesperson_id) REFERENCES users(id),
    FOREIGN KEY (pjp_plan_id) REFERENCES pjp_plans(id),
    FOREIGN KEY (pjp_schedule_id) REFERENCES pjp_schedules(id)
);
```

#### Table: `pjp_routes` (Optimized Routes - Optional)
```sql
CREATE TABLE pjp_routes (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    pjp_plan_id BIGINT NOT NULL,
    visit_date DATE NOT NULL,
    
    -- Route Optimization
    route_sequence JSON NOT NULL, -- [schedule_id_1, schedule_id_2, ...]
    total_distance_km DECIMAL(8,2) NULL,
    estimated_duration_minutes INT NULL,
    optimization_algorithm VARCHAR(50) NULL, -- nearest_neighbor, genetic, manual
    
    -- Route Export
    google_maps_url TEXT NULL,
    route_polyline TEXT NULL, -- Encoded polyline for map display
    
    -- Metadata
    optimized_by BIGINT NULL,
    optimized_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_pjp_plan (pjp_plan_id),
    INDEX idx_date (visit_date),
    FOREIGN KEY (pjp_plan_id) REFERENCES pjp_plans(id) ON DELETE CASCADE,
    FOREIGN KEY (optimized_by) REFERENCES users(id)
);
```

---

## 4. Integration dengan Customer Intelligence

### 4.1 Auto-Suggest High-Priority Customers

Ketika buat PJP, sistem auto-suggest customer yang perlu dikunjungi:

```php
// PjpService::suggestCustomersForVisit()
$suggestions = CustomerHealthScore::where('health_status', 'at_risk')
    ->orWhere('health_status', 'critical')
    ->where('days_overdue', '>', 20)
    ->orderBy('potential_lost_revenue', 'desc')
    ->limit(10)
    ->get();
```

### 4.2 Auto-Create Follow-up Tasks

Jika customer tidak dikunjungi sesuai PJP:

```php
// After PJP period ends
if ($schedule->visit_status == 'cancelled' && $customer->health_status == 'critical') {
    SalesFollowUpTask::create([
        'customer_id' => $customer->customer_id,
        'task_type' => 'visit',
        'priority' => 'urgent',
        'reason' => 'overdue',
        'description' => "PJP visit cancelled for high-risk customer",
        // ...
    ]);
}
```

---

## 5. Import Flow

### 5.1 CSV Format Example

```csv
external_pjp_id,external_salesperson_code,external_customer_code,visit_date,visit_time_start,visit_purpose,visit_notes
PJP001,SALES001,CUST001,2026-02-20,09:00,regular,"Regular visit"
PJP002,SALES001,CUST002,2026-02-20,10:00,follow_up,"Follow up order"
PJP003,SALES002,CUST003,2026-02-21,08:30,collection,"Collect payment"
```

### 5.2 Import Workflow

```
1. Upload File → pjp_imports (status=pending)
2. Auto-match salesperson & customer
3. Validate data (dates, duplicates, etc)
4. Show preview to user
5. User approves → Create pjp_plans + pjp_schedules
6. Update pjp_imports (status=imported, link to created records)
```

---

## 6. Workflows

### 6.1 PJP Creation Workflow

```
1. Salesperson: Create new PJP (weekly)
2. System: Auto-suggest high-priority customers
3. Salesperson: Add customers, set dates/times
4. System: Calculate route optimization
5. Salesperson: Review & submit
6. Manager: Approve/reject PJP
7. System: PJP becomes active
```

### 6.2 Daily Visit Workflow

```
Morning:
1. Salesperson: Open mobile app
2. System: Show today's PJP schedule (sorted by sequence)
3. Salesperson: Navigate to first customer

At Customer Location:
4. Salesperson: Click "Check-in"
5. System: Capture GPS, validate distance
6. Salesperson: Upload photo (optional)
7. Salesperson: Complete visit, add notes
8. Salesperson: Click "Check-out"
9. System: Calculate duration, mark as completed

End of Day:
10. Salesperson: Review completed visits
11. System: Update PJP achievement stats
```

### 6.3 Import Workflow

```
1. Admin: Upload CSV file
2. System: Parse & insert to pjp_imports
3. System: Auto-match salesperson by code/name
4. System: Auto-match customer by retailer_code
5. System: Validate data (dates, duplicates)
6. Admin: Review import preview
7. Admin: Approve import
8. System: Create pjp_plans (group by salesperson + week)
9. System: Create pjp_schedules (individual visits)
10. System: Update pjp_imports with created IDs
```

---

## 7. Business Rules

### 7.1 PJP Planning Rules

- PJP harus dibuat minimal 2 hari sebelum periode mulai
- Salesperson hanya bisa edit PJP dengan status `draft`
- Manager approval required untuk PJP dengan >20 visits/week
- Tidak boleh ada duplicate customer dalam 1 hari (same salesperson)
- Visit time tidak boleh overlap

### 7.2 Visit Validation Rules

- Check-in maksimal 500 meter dari customer location
- Minimum visit duration: 5 menit
- Check-in/check-out harus di hari yang sama
- Tidak bisa check-in jika ada visit lain yang belum check-out

### 7.3 Achievement Calculation

```
Achievement % = (Total Completed Visits / Total Planned Visits) × 100

Status Colors:
- Green (≥80%): Good performance
- Yellow (60-79%): Need attention
- Red (<60%): Underperforming
```

---

## 8. UI/UX Components

### 8.1 PJP Planning Page (Web)

```
┌─────────────────────────────────────────────────────────┐
│ 📅 Create Weekly PJP - Week 8 (Feb 19-25, 2026)       │
├─────────────────────────────────────────────────────────┤
│                                                         │
│ 💡 Suggested High-Priority Customers:                  │
│  • Toko Jaya (60 days dormant, Rp 50M potential)      │
│  • UD Maju (Declining 40%, needs visit)               │
│  [Add All]  [Dismiss]                                 │
│                                                         │
│ ─────────────────────────────────────────────────────  │
│                                                         │
│ Monday, Feb 19                                         │
│  1. 🏪 Toko ABC [09:00-09:30] Regular Visit            │
│  2. 🏪 Warung XYZ [10:00-10:30] Follow-up              │
│  [+ Add Customer]                                      │
│                                                         │
│ Tuesday, Feb 20                                        │
│  [+ Add Customer]                                      │
│                                                         │
│ [🗺️ Optimize Routes] [💾 Save Draft] [📤 Submit]     │
└─────────────────────────────────────────────────────────┘
```

### 8.2 Mobile Check-in Screen

```
┌─────────────────────────────┐
│ Today's Schedule            │
├─────────────────────────────┤
│ ✅ 1. Toko ABC (Completed)  │
│ 📍 2. Warung XYZ (Current)  │  ← Active
│ ⏰ 3. UD Sejahtera (10:30)  │
├─────────────────────────────┤
│                             │
│ 🏪 Warung XYZ               │
│ Jl. Merdeka No. 123         │
│ 📞 081234567890             │
│                             │
│ Distance: 50m ✅            │
│                             │
│ [📸 Check-in & Take Photo]  │
└─────────────────────────────┘
```

### 8.3 Import Preview Table

```
Import Preview: PJP_2026-02-18_batch001.csv
Total: 150 rows | ✅ Valid: 142 | ⚠️ Errors: 8

| # | Salesperson | Customer | Date | Status | Issues |
|---|-------------|----------|------|--------|--------|
| 1 | John Doe ✅ | Toko ABC ✅ | 2026-02-20 | ✅ Valid | - |
| 2 | Jane Smith ✅ | UD XYZ ✅ | 2026-02-20 | ✅ Valid | - |
| 3 | Unknown ❌ | Warung 99 ✅ | 2026-02-21 | ⚠️ Error | Salesperson not found |

[❌ Fix Errors] [✅ Approve Import (142 valid rows)]
```

---

## 9. Implementation Checklist

### Phase 1: Database & Models (8 hours)
- [ ] Create migration `pjp_plans` table
- [ ] Create migration `pjp_schedules` table
- [ ] Create migration `pjp_imports` table
- [ ] Create migration `pjp_routes` table (optional)
- [ ] Create `PjpPlan` model with relations
- [ ] Create `PjpSchedule` model with scopes
- [ ] Create `PjpImport` model
- [ ] Create `PjpRoute` model

### Phase 2: Service Layer (10 hours)
- [ ] Create `PjpService`
  - [ ] `createWeeklyPlan()` - Generate PJP template
  - [ ] `addCustomerToSchedule()` - Add visit
  - [ ] `optimizeRoute()` - Calculate optimal sequence
  - [ ] `submitPlanForApproval()` - Change status
  - [ ] `approvePlan()` / `rejectPlan()` - Manager actions
- [ ] Create `PjpVisitService`
  - [ ] `checkIn()` - GPS validation & record
  - [ ] `checkOut()` - Complete visit
  - [ ] `cancelVisit()` - With reason
  - [ ] `rescheduleVisit()` - To new date
  - [ ] `calculateAchievement()` - Update stats
- [ ] Create `PjpImportService`
  - [ ] `parseCSV()` / `parseExcel()`
  - [ ] `matchSalesperson()` - Auto-matching
  - [ ] `matchCustomer()` - Auto-matching
  - [ ] `validateImport()` - Business rules
  - [ ] `approveImport()` - Create plans & schedules
- [ ] Create `PjpSuggestionService`
  - [ ] `suggestHighPriorityCustomers()` - From Customer Health
  - [ ] `checkCustomerCoverage()` - Gap analysis

### Phase 3: Filament Resources (12 hours)
- [ ] Create `PjpPlanResource`
  - [ ] Form: Plan details, period selection
  - [ ] Table: List with filters (status, period, salesperson)
  - [ ] Actions: Submit, Approve, Reject
  - [ ] RelationManager: Schedules
- [ ] Create `PjpScheduleResource`
  - [ ] Form: Customer, date, time, purpose
  - [ ] Table: Daily schedule view
  - [ ] Actions: Check-in, Check-out, Cancel
  - [ ] ViewRecord: Visit details with map
- [ ] Create `PjpImportResource`
  - [ ] Form: Upload file
  - [ ] Table: Import batches with stats
  - [ ] Custom page: Import preview
  - [ ] Actions: Approve, Reject

### Phase 4: Filament Pages (8 hours)
- [ ] Create `PjpPlanningPage` (Calendar view)
  - [ ] Weekly calendar with drag-drop
  - [ ] Customer selection modal
  - [ ] Route optimization visualization
- [ ] Create `PjpImportPage`
  - [ ] File upload widget
  - [ ] Import preview table
  - [ ] Validation error display
  - [ ] Bulk actions (approve all, fix selected)
- [ ] Create `PjpDashboardPage`
  - [ ] Achievement statistics
  - [ ] Today's schedule widget
  - [ ] Team performance chart

### Phase 5: Widgets (6 hours)
- [ ] Create `TodayPjpScheduleWidget` (for mobile/dashboard)
- [ ] Create `PjpAchievementWidget` (stats card)
- [ ] Create `TeamPjpCoverageWidget` (chart)
- [ ] Create `SuggestedCustomersWidget` (from CI)

### Phase 6: API Endpoints (Mobile) (8 hours)
- [ ] `GET /api/pjp/today` - Today's schedule
- [ ] `POST /api/pjp/checkin` - Check-in with GPS
- [ ] `POST /api/pjp/checkout` - Check-out
- [ ] `POST /api/pjp/upload-photo` - Visit photo
- [ ] `PUT /api/pjp/visit/{id}/notes` - Update notes
- [ ] Authentication & validation

### Phase 7: Background Jobs (4 hours)
- [ ] `SyncPjpFromExternalJob` - Auto-import from API
- [ ] `CalculatePjpAchievementJob` - Daily stats update
- [ ] `SendPjpReminderJob` - Morning notification
- [ ] `LinkPjpToFollowUpTasksJob` - Integration with CI

### Phase 8: Testing & Deployment (4 hours)
- [ ] Unit tests for services
- [ ] Feature tests for import
- [ ] GPS validation testing
- [ ] Mobile API testing
- [ ] Documentation sync

---

## 10. Estimation Summary

| Phase | Hours | Days |
|-------|-------|------|
| Database & Models | 8 | 1.0 |
| Service Layer | 10 | 1.5 |
| Filament Resources | 12 | 1.5 |
| Filament Pages | 8 | 1.0 |
| Widgets | 6 | 1.0 |
| API Endpoints | 8 | 1.0 |
| Background Jobs | 4 | 0.5 |
| Testing & Deployment | 4 | 0.5 |
| **Total** | **60 hours** | **8.5 days** |

---

## 11. Dependencies

### 11.1 External
- Customer data from SQL Server RCM (`tgu_ms_retailer`)
- User/salesperson data (`users` table)
- Customer Health Scores (integration)

### 11.2 Optional Enhancements
- Google Maps API (route optimization)
- Photo storage (S3/local)
- Push notifications (FCM)
- Mobile app (separate project)

---

## 12. Success Criteria

### 12.1 Technical
- [ ] All PJP CRUD operations working
- [ ] Import success rate >98%
- [ ] GPS validation accuracy >95%
- [ ] API response time <500ms
- [ ] Mobile app integration successful

### 12.2 Business
- [ ] 90% salesperson compliance (submit PJP weekly)
- [ ] 80% visit achievement rate
- [ ] 100% manager approval within 24 hours
- [ ] Zero GPS validation bypass attempts

---

## 13. Future Enhancements (V2)

- AI-powered route optimization (traveling salesman problem)
- Weather integration (reschedule if rain)
- Traffic integration (real-time route adjustment)
- Offline mode for mobile app
- Voice notes recording
- Customer signature capture
- Automatic meeting summaries
- Integration with CRM for lead tracking

---

**Next Steps:**
1. Review & approve planning document
2. Add to DOME documentation database
3. Create todo list
4. Begin Phase 1: Database & Models

**Document Status:** ✅ READY FOR REVIEW
