# Sales Dashboard Planning

**Feature**: Comprehensive Sales Dashboard with Customer Intelligence  
**Created**: 2026-02-18  
**Updated**: 2026-02-19 (Added Salesperson Analytics, NOO, Basket Size, Extra Call, Credit Ratio, Delivery Performance)  
**Status**: Planning  
**Priority**: High  
**Estimated Effort**: 114 hours / ~16 days  

---

## 0. Complete Metrics Summary

| Category | Metrics |
|----------|---------|
| **Sales Performance** | Today, MTD, YTD, vs Target, Growth |
| **Orders** | Count, Avg Value, Trend |
| **Customers** | Active, Coverage, New (NOO) |
| **Salesperson** | Leaderboard, Target Achievement, Performance Matrix |
| **NOO (New Outlet)** | Count, Value, Rate, Retention |
| **Basket Size** | Value, Lines, Qty, Growth |
| **Visit/Calls** | Total, Planned Call (PC), Extra Call (EC), Compliance |
| **Extra Call** | Count, Target, Conversion, Value |
| **Strike Rate** | Effective Calls / Total Visits |
| **Credit Ratio** | Credit vs Cash, DSO, Collection |
| **AR Aging** | Current, 1-30, 31-60, 61-90, >90 |
| **Delivery** | Delivered, Cancelled, Partial, Return |
| **Cancel Analysis** | By Reason, Value Lost |
| **Customer Intelligence** | Health, RFM, Follow-up Tasks |

---

## 1. Business Requirements

### 1.1 Problem Statement
- Sales team tidak punya visibility real-time terhadap performance
- Data tersebar di multiple systems (RCM, DOME, Excel reports)
- Manual reporting memakan waktu 2-4 jam per hari
- Sulit track target vs achievement per salesperson/branch
- Tidak ada early warning untuk underperforming areas

### 1.2 Business Goals
1. **Real-time Visibility** - Dashboard update otomatis setiap 15 menit
2. **Performance Tracking** - Monitor sales vs target per periode
3. **Drill-down Analysis** - Dari summary ke detail transaksi
4. **Comparative Analysis** - YoY, MoM, DoD comparisons
5. **Mobile Access** - Responsive untuk sales di lapangan

### 1.3 Success Metrics
- Reduce manual reporting time by 80% (dari 2-4 jam → 30 menit)
- 100% sales team daily active users
- Decision making speed increase 50%
- Target achievement visibility < 5 detik

---

## 2. User Stories

### 2.1 Sales Manager
```
As a Sales Manager
I want to see overall sales performance dashboard
So that I can quickly identify which regions/salespeople need support
```

**Acceptance Criteria:**
- [ ] View total sales today/MTD/YTD
- [ ] Compare vs target (% achievement)
- [ ] See top 10 performers and bottom 10
- [ ] Filter by branch, region, product category
- [ ] Download data as Excel/PDF

### 2.2 Salesperson
```
As a Salesperson
I want to see my personal sales performance
So that I can track my progress towards targets
```

**Acceptance Criteria:**
- [ ] View my sales today/MTD/YTD
- [ ] See my ranking among peers
- [ ] View my commission calculation estimate
- [ ] See customer purchase history
- [ ] Filter by product, customer, date range

### 2.3 Branch Manager
```
As a Branch Manager
I want to see my branch performance vs other branches
So that I can identify improvement opportunities
```

**Acceptance Criteria:**
- [ ] View branch sales dashboard
- [ ] Compare vs other branches
- [ ] Drill down to salesperson level
- [ ] See product mix analysis
- [ ] Export branch performance report

### 2.4 Director
```
As a Director
I want to see company-wide sales overview
So that I can make strategic decisions
```

**Acceptance Criteria:**
- [ ] View executive dashboard with KPIs
- [ ] See trends (daily, weekly, monthly)
- [ ] Compare YoY growth
- [ ] Identify best/worst performing segments
- [ ] Forecast based on current trends

---

## 3. Dashboard Components

### 3.1 Main KPI Cards

#### Card 1: Sales Today
```
┌─────────────────────────────────┐
│ 💰 Sales Today                  │
│ Rp 145,200,000                  │
│ ↑ 12.5% vs Yesterday            │
│ 🎯 85% of Daily Target          │
└─────────────────────────────────┘
```

#### Card 2: MTD (Month to Date)
```
┌─────────────────────────────────┐
│ 📊 Sales MTD                    │
│ Rp 2,450,000,000                │
│ ↑ 8.3% vs Last Month            │
│ 🎯 78% of Monthly Target        │
└─────────────────────────────────┘
```

#### Card 3: YTD (Year to Date)
```
┌─────────────────────────────────┐
│ 📈 Sales YTD                    │
│ Rp 4,850,000,000                │
│ ↑ 15.2% YoY Growth              │
│ 🎯 82% of Yearly Target         │
└─────────────────────────────────┘
```

#### Card 4: Active Customers
```
┌─────────────────────────────────┐
│ 👥 Active Customers Today       │
│ 247 customers                   │
│ ↑ 18 new customers this month   │
│ 📍 85% repeat customers         │
└─────────────────────────────────┘
```

### 3.2 Charts & Graphs

#### Chart 1: Sales Trend (Line Chart)
- **X-axis**: Date (last 30 days)
- **Y-axis**: Sales amount (Rp)
- **Lines**: Actual Sales, Target, Last Year Same Period
- **Interactive**: Click to drill down to daily details

#### Chart 2: Sales by Branch (Bar Chart)
- **X-axis**: Branch names
- **Y-axis**: Sales amount
- **Color coding**: Green (above target), Yellow (80-100%), Red (below 80%)
- **Interactive**: Click to see branch details

#### Chart 3: Product Category Mix (Pie/Donut Chart)
- **Segments**: Product categories
- **Values**: Sales percentage
- **Interactive**: Click to filter tables below

#### Chart 4: Salesperson Performance (Horizontal Bar)
- **Y-axis**: Salesperson names
- **X-axis**: Sales vs Target (%)
- **Color coding**: Achievement level
- **Sort**: By achievement % descending

#### Chart 5: Sales Funnel
- **Stages**: Leads → Quotes → Orders → Invoiced → Paid
- **Values**: Count and conversion rates
- **Interactive**: Click to see list per stage

### 3.3 Data Tables

#### Table 1: Recent Transactions
| Invoice No | Date | Customer | Amount | Status | Salesperson |
|------------|------|----------|--------|--------|-------------|
| INV-2026-001 | 2026-02-18 | Toko ABC | Rp 5,200,000 | Paid | John |
| ... | ... | ... | ... | ... | ... |

**Features:**
- Pagination (25 per page)
- Sorting by any column
- Search by invoice/customer
- Status color coding
- Click row to see invoice detail

#### Table 2: Top Products Today
| Product | Qty Sold | Revenue | Growth vs Avg |
|---------|----------|---------|---------------|
| Product A | 120 | Rp 12,000,000 | ↑ 25% |
| ... | ... | ... | ... |

#### Table 3: Salesperson Leaderboard
| Rank | Name | Sales Today | MTD | Target Achievement |
|------|------|-------------|-----|-------------------|
| 🥇 1 | John Doe | Rp 8,500,000 | Rp 125,000,000 | 105% |
| ... | ... | ... | ... | ... |

### 3.4 Filters Panel

```
┌─────────────────────────────────────────┐
│ 🔍 Filters                              │
├─────────────────────────────────────────┤
│ Date Range: [Last 30 Days ▼]           │
│ Branch:     [All Branches ▼]           │
│ Salesperson: [All ▼]                   │
│ Product Category: [All ▼]              │
│ Customer Type: [All ▼]                 │
│                                         │
│ [Apply] [Reset]                        │
└─────────────────────────────────────────┘
```

### 3.5 Customer Intelligence Widgets

#### Widget 1: Customer Health Monitor
```
┌─────────────────────────────────────────┐
│ 🏥 Customer Health Monitor              │
├─────────────────────────────────────────┤
│ 🟢 Healthy:      245 customers (78%)   │
│ 🟡 At Risk:       48 customers (15%)   │
│ 🔴 Critical:      22 customers (7%)    │
│                                         │
│ Lost Revenue (30d): Rp 125,000,000     │
│ → 12 high-value need attention         │
│                                         │
│ [View Details]                         │
└─────────────────────────────────────────┘
```

**Health Status Rules:**
- **🟢 Healthy**: Order dalam expected cycle
- **🟡 At Risk**: Overdue 30-50% dari normal cycle  
- **🔴 Critical**: Overdue > 50% atau dormant > 60 days

#### Widget 2: Dormant High-Value Customers
```
┌──────────────────────────────────────────────────────────────┐
│ ⚠️ High-Risk Customers (Not Ordering)                       │
├──────────────────────────────────────────────────────────────┤
│ Customer      | Last Order  | Avg Monthly | Days | Priority │
│ Toko Jaya     | 45 days ago | Rp 15M      | 🔴   | Urgent  │
│ Warung Maju   | 32 days ago | Rp 8M       | 🟡   | High    │
│ UD Sejahtera  | 28 days ago | Rp 6M       | 🟡   | Medium  │
├──────────────────────────────────────────────────────────────┤
│ Total Potential Lost Revenue: Rp 87,000,000                  │
│ [Generate Follow-up Tasks] [Export List]                    │
└──────────────────────────────────────────────────────────────┘
```

#### Table 4: Untapped Potential Analysis
| Customer | Store Type | Last Order | Historic Value (6mo) | Expected Next | Days Overdue | Action |
|----------|------------|------------|---------------------|---------------|--------------|--------|
| Toko ABC | Grosir | 2026-01-04 | Rp 25,000,000 | 2026-02-10 | 8 days | 📞 Call |
| UD XYZ | Retail | 2025-12-18 | Rp 18,000,000 | 2026-01-15 | 34 days | 🚨 Urgent Visit |
| Warung 99 | Retail | 2026-01-20 | Rp 12,000,000 | 2026-02-17 | 1 day | 📧 Email |

**Features:**
- Auto-calculate expected order date based on historical pattern
- Priority scoring (value × days overdue)
- One-click task assignment to salesperson
- Export to follow-up list

#### Widget 3: RFM Score Distribution
```
┌─────────────────────────────────────────┐
│ 📊 Customer Segmentation (RFM)          │
├─────────────────────────────────────────┤
│ 🌟 Champions (9-10):      45 customers │
│ 💎 Loyal (7-8):          112 customers │
│ 📈 Potential (5-6):       89 customers │
│ ⚠️ Need Attention (3-4):  67 customers │
│ 😴 Hibernating (1-2):     32 customers │
│                                         │
│ [View Segments] [Campaign Builder]     │
└─────────────────────────────────────────┘
```

**RFM Calculation:**
- **R (Recency)**: Days since last order (1-10 score)
- **F (Frequency)**: Order count in 6 months (1-10)
- **M (Monetary)**: Total value in 6 months (1-10)
- **Combined Score**: Average of R+F+M

#### Widget 4: Sales Follow-up Tasks
```
┌─────────────────────────────────────────────────────────┐
│ 📋 Today's Follow-up Priority                           │
├─────────────────────────────────────────────────────────┤
│ 🔴 URGENT (3 tasks)                                     │
│   • Toko Jaya - Call (60 days dormant, Rp 50M lost)   │
│   • UD Maju - Visit (Declining 40%, needs attention)   │
│                                                         │
│ 🟡 HIGH (8 tasks)                                       │
│   • Warung ABC - Cross-sell Product B                  │
│   • Toko XYZ - Follow-up quote (pending 5 days)       │
│                                                         │
│ 🟢 OPPORTUNITIES (12 tasks)                             │
│   • New area expansion - 5 prospects                   │
│                                                         │
│ [Assign Tasks] [View Calendar]                         │
└─────────────────────────────────────────────────────────┘
```

### 3.6 Salesperson Analytics Widgets

#### Widget: Salesperson Leaderboard
```
┌───────────────────────────────────────────────────────────────────────┐
│ 🏆 Salesperson Leaderboard - February 2026                            │
├───────┬─────────────────┬──────────┬──────────────┬────────┬─────────┤
│ Rank  │ Salesperson     │ Area     │ Sales MTD    │ Target │ Achieve │
├───────┼─────────────────┼──────────┼──────────────┼────────┼─────────┤
│ 🥇 1  │ ASYARIAH (CRC-01)│ TGU0001 │ Rp 85.2 JT   │ 80 JT  │ 106% ↑  │
│ 🥈 2  │ MULYADI (CRC-02) │ TGU0003 │ Rp 72.5 JT   │ 75 JT  │ 97% →   │
│ 🥉 3  │ SR BVG HAI       │ TGU0001 │ Rp 65.8 JT   │ 70 JT  │ 94% ↓   │
│ ...   │ ...              │ ...     │ ...          │ ...    │ ...     │
└───────┴─────────────────┴──────────┴──────────────┴────────┴─────────┘
```

#### Widget: Salesperson Performance Matrix
```
High Value │     Sleeping      │     Stars        │
           │     Giants        │     🌟🌟🌟       │
           │─────────────────────────────────────│
Low Value  │     Needs         │     Potential    │
           │     Attention     │     Growers      │
           └─────────────────────────────────────┘
             Low Frequency      High Frequency
```

### 3.7 NOO (New Outlet Opened) Widgets

#### Widget: NOO KPI Cards
```
┌────────────────────────────────────────────────────────────┐
│ 🆕 NOO (New Outlet Opened) - February 2026                 │
├──────────────┬──────────────┬──────────────┬──────────────┤
│ New Outlets  │ NOO Value    │ NOO Rate     │ Avg per Sales│
│ 24 toko      │ Rp 85.2 JT   │ 8.5%         │ 2.4 toko     │
│ ↑5 vs LM     │ ↑12% vs LM   │ Target: 10%  │ Top: CRC-01  │
└──────────────┴──────────────┴──────────────┴──────────────┘
```

**NOO Metrics:**
| Metric | Definisi | Perhitungan |
|--------|----------|-------------|
| NOO Count | Jumlah toko baru yang pertama kali order | First order date = current period |
| NOO Value | Total nilai order dari toko baru | SUM value where first_order = period |
| NOO Rate | % toko baru dari total active | NOO / Total Active × 100% |
| NOO per Sales | Rata-rata NOO per salesperson | NOO Count / Salesperson Count |
| NOO Retention | % NOO yang repeat order | Repeat NOO / Total NOO × 100% |

### 3.8 Basket Size Widgets

#### Widget: Basket Size KPIs
```
┌────────────────────────────────────────────────────────────┐
│ 🛒 Basket Size Analysis - February 2026                    │
├──────────────┬──────────────┬──────────────┬──────────────┤
│ Avg Value    │ Avg SKU/Order│ Avg Qty      │ vs Last Month│
│ Rp 425,000   │ 4.2 items    │ 28 pcs       │ ↑8.5%        │
└──────────────┴──────────────┴──────────────┴──────────────┘

By Customer Type:
├─ Grosir:   Rp 1,250,000 (8.5 SKU, 85 pcs)
├─ Retail:   Rp 320,000   (3.2 SKU, 18 pcs)  
└─ Horeka:   Rp 580,000   (5.1 SKU, 42 pcs)
```

**Basket Metrics:**
| Metric | Definisi | Perhitungan |
|--------|----------|-------------|
| Basket Size (Value) | Rata-rata nilai per transaksi | Total Sales / Order Count |
| Basket Size (Lines) | Rata-rata SKU per transaksi | Total Lines / Order Count |
| Basket Size (Qty) | Rata-rata qty per transaksi | Total Qty / Order Count |
| Basket Growth | Perubahan vs periode sebelumnya | (Current - Previous) / Previous × 100% |

### 3.9 Extra Call & Visit Compliance Widgets

#### Widget: Visit & Extra Call Summary
```
┌────────────────────────────────────────────────────────────────┐
│ 📞 Extra Call & Visit Analysis - February 2026                 │
├──────────────┬──────────────┬──────────────┬──────────────────┤
│ Total Visits │ Planned (PC) │ Extra Call   │ EC Conversion    │
│ 1,245        │ 1,050 (84%)  │ 195 (16%)    │ 68%              │
│ Target: 1200 │ Compliance✓  │ ↑25 vs LM    │ Above avg!       │
└──────────────┴──────────────┴──────────────┴──────────────────┘

📊 Visit Breakdown:
├─ 🗓️ Planned Calls:    1,050 (84%) → 892 orders (85% strike rate)
├─ 📞 Extra Calls:       195 (16%) → 133 orders (68% conversion) 
└─ ❌ Missed PJP:         48 scheduled but not visited
```

**Visit/Call Metrics:**
| Metric | Definisi | Perhitungan |
|--------|----------|-------------|
| Planned Calls (PC) | Kunjungan sesuai jadwal PJP | From pjp_assignments |
| Extra Call (EC) | Jumlah visit di luar jadwal PJP | Visits - PJP Scheduled |
| EC Rate | % EC dari total visit | EC / Total Visits × 100% |
| EC Productivity | Order yang didapat dari EC | Orders from EC visits |
| EC Conversion | % EC yang menghasilkan order | EC Orders / EC Visits × 100% |
| Strike Rate | Kunjungan yang produktif | Effective / Total Visits × 100% |
| PJP Compliance | Ketepatan kunjungan vs jadwal | Actual PC / Planned × 100% |

### 3.10 Credit Ratio & AR Widgets

#### Widget: Credit Analysis
```
┌────────────────────────────────────────────────────────────────────┐
│ 💳 Credit Analysis - February 2026                                 │
├────────────────┬────────────────┬────────────────┬────────────────┤
│ Credit Sales   │ Credit Ratio   │ DSO            │ Collection     │
│ Rp 850 JT      │ 62%            │ 28 days        │ 85%            │
│ ↑8% vs LM      │ Target: 60%    │ Target: <30    │ ↑3% vs LM      │
└────────────────┴────────────────┴────────────────┴────────────────┘

📊 Sales Breakdown by Payment Type:
├─ 💳 Credit:  Rp 850 JT (62%) → 245 customers
├─ 💵 Cash:    Rp 520 JT (38%) → 180 customers
└─ Total:      Rp 1.37 B        → 425 active
```

#### Widget: AR Aging
```
📊 AR Aging (Credit Customers):
│ Aging         │ Amount        │ % of Total   │ Action      │
│ Current       │ Rp 450 JT     │ 53%          │ ✓ Normal    │
│ 1-30 days     │ Rp 220 JT     │ 26%          │ ⚠️ Monitor  │
│ 31-60 days    │ Rp 120 JT     │ 14%          │ 📞 Call     │
│ 61-90 days    │ Rp 45 JT      │ 5%           │ 🚨 Urgent   │
│ > 90 days     │ Rp 15 JT      │ 2%           │ ❌ Escalate │
```

**Credit Metrics:**
| Metric | Definisi | Perhitungan |
|--------|----------|-------------|
| Credit vs Cash Ratio | Proporsi penjualan kredit vs tunai | Credit Sales / Total Sales × 100% |
| Credit Limit Utilization | Penggunaan limit kredit customer | Outstanding / Credit Limit × 100% |
| DSO | Rata-rata hari penagihan | (AR / Credit Sales) × Days in Period |
| Collection Rate | Tingkat penagihan kredit | Collected / Billed × 100% |
| Overdue Ratio | % piutang lewat jatuh tempo | Overdue AR / Total AR × 100% |

### 3.11 Delivery Performance Widgets

#### Widget: Delivery KPIs
```
┌────────────────────────────────────────────────────────────────────┐
│ 🚚 Delivery Performance - February 2026                            │
├────────────────┬────────────────┬────────────────┬────────────────┤
│ Total Orders   │ Delivered      │ Cancelled      │ Pending        │
│ 1,245          │ 1,089 (87%)    │ 98 (8%)        │ 58 (5%)        │
│ ↑12% vs LM     │ ✓ On Target    │ ↓2% vs LM ✓    │ In progress    │
└────────────────┴────────────────┴────────────────┴────────────────┘

📊 Delivery Status Breakdown:
├─ ✅ Delivered:     1,089 (87.5%)
├─ ❌ Cancelled:        98 (7.9%)
├─ 🔄 Partial:          32 (2.6%)
└─ ⏳ Pending:          26 (2.0%)
```

#### Widget: Cancel Reason Analysis
```
📈 Cancel Reason Analysis:
│ Reason           │ Count │ %     │ Value Lost     │ Action       │
│ Customer Cancel  │ 42    │ 43%   │ Rp 35 JT       │ Follow-up    │
│ Out of Stock     │ 28    │ 29%   │ Rp 48 JT       │ Stock Alert  │
│ Credit Issue     │ 15    │ 15%   │ Rp 22 JT       │ AR Review    │
│ Address Issue    │ 8     │ 8%    │ Rp 5 JT        │ Update Data  │
│ Other            │ 5     │ 5%    │ Rp 3 JT        │ -            │
```

**Delivery Metrics:**
| Metric | Definisi | Perhitungan |
|--------|----------|-------------|
| Delivery Rate | % order yang berhasil dikirim | Delivered / Total Orders × 100% |
| Cancel Rate | % order yang dibatalkan | Cancelled / Total Orders × 100% |
| Partial Delivery | Order yang tidak lengkap | Partial / Total Orders × 100% |
| Return Rate | % barang yang diretur | Returns / Delivered × 100% |
| On-Time Delivery | Pengiriman tepat waktu | On-time / Total Delivered × 100% |

---

## 4. Data Sources

### 4.1 Primary Sources

#### SQL Server RCM (sqlsrv_tgu)

**Invoice Data:**
```sql
-- Main invoice header
tgu_tr_invoice_h_driver
- invoice_no
- invoice_date
- customer_id (retailer_code)
- salesperson_id
- branch_id
- total_amount
- payment_status

-- Invoice details
tgu_tr_invoice_d_driver
- invoice_no
- product_id
- qty
- price
- subtotal

-- Customer data
tgu_ms_retailer
- retailer_code
- retailer_name
- branch_id
- customer_type

-- Product data
tgu_ms_product_Business
- product_id
- product_name
- category_id
- category_name
```

**Sales Order Data:**
```sql
TGU_tr_ordertake_sales_h
- so_no
- so_date
- customer_id
- salesperson_id
- status (approved, pending, rejected)

TGU_tr_ordertake_sales_d
- so_no
- product_id
- qty_ordered
- price
```

#### DOME Database (mysql)

**Targets:**
```sql
sales_targets (NEW TABLE)
- id
- target_period (YYYY-MM)
- target_type (company, branch, salesperson, product)
- target_entity_id (branch_id or user_id)
- target_amount
- achieved_amount (calculated)
- achievement_percentage (calculated)
```

**Dashboard Cache:**
```sql
sales_dashboard_cache (NEW TABLE)
- id
- cache_key (unique)
- cache_data (json)
- period_type (daily, monthly, yearly)
- cached_at
- expires_at
```

**Customer Intelligence:**
```sql
customer_health_scores (NEW TABLE)
- id
- customer_id (retailer_code from RCM)
- customer_name
- rfm_score (1-10, calculated from R+F+M average)
- recency_score (1-10, days since last order)
- frequency_score (1-10, order count in period)
- monetary_score (1-10, total value in period)
- health_status (healthy, at_risk, critical)
- last_order_date
- expected_next_order_date (calculated)
- days_overdue (from expected date)
- avg_order_cycle_days (historical pattern)
- total_value_6mo
- avg_order_value
- order_count_6mo
- potential_lost_revenue (calculated)
- segment (champion, loyal, potential, need_attention, hibernating)
- last_calculated_at
- created_at
- updated_at
```

```sql
sales_follow_up_tasks (NEW TABLE)
- id
- customer_id
- customer_name
- task_type (call, visit, email, cross_sell, quote_followup)
- priority (urgent, high, medium, low)
- reason (dormant, declining, overdue, cross_sell_opportunity, quote_pending)
- description (auto-generated or manual)
- potential_revenue (estimated impact)
- assigned_to (user_id, salesperson)
- due_date
- status (pending, in_progress, completed, cancelled)
- completed_at
- completion_notes
- created_by
- created_at
- updated_at
```

### 4.2 Data Flow

```mermaid
graph LR
    A[SQL Server RCM] -->|Real-time Query| B[Data Service]
    B --> C[Cache Layer]
    C --> D[Dashboard Controller]
    D --> E[Filament Widgets]
    E --> F[User Browser]
    
    G[Sales Targets Table] --> B
    H[Background Job] -->|Update Cache Every 15min| C
```

---

## 5. Database Design

### 5.1 New Tables

#### Table: `sales_targets`
```sql
CREATE TABLE sales_targets (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    target_period VARCHAR(7) NOT NULL, -- YYYY-MM
    target_type ENUM('company', 'branch', 'salesperson', 'product') NOT NULL,
    target_entity_id BIGINT NULL, -- NULL for company-wide
    entity_name VARCHAR(255) NULL, -- Denormalized for performance
    target_amount DECIMAL(18,2) NOT NULL,
    achieved_amount DECIMAL(18,2) DEFAULT 0,
    achievement_percentage DECIMAL(5,2) DEFAULT 0,
    notes TEXT NULL,
    created_by BIGINT NOT NULL,
    updated_by BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_target (target_period, target_type, target_entity_id),
    INDEX idx_period (target_period),
    INDEX idx_type (target_type),
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (updated_by) REFERENCES users(id)
);
```

#### Table: `sales_dashboard_cache`
```sql
CREATE TABLE sales_dashboard_cache (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    cache_key VARCHAR(255) NOT NULL UNIQUE,
    cache_data JSON NOT NULL,
    period_type ENUM('hourly', 'daily', 'monthly', 'yearly') NOT NULL,
    filter_hash VARCHAR(32) NULL, -- MD5 of filter params
    cached_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    hit_count INT DEFAULT 0,
    
    INDEX idx_key (cache_key),
    INDEX idx_expires (expires_at),
    INDEX idx_period (period_type)
);
```

#### Table: `sales_dashboard_views` (View Log)
```sql
CREATE TABLE sales_dashboard_views (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    dashboard_type VARCHAR(50) NOT NULL, -- main, branch, personal
    filters_applied JSON NULL,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_user (user_id),
    INDEX idx_viewed (viewed_at),
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

#### Table: `customer_health_scores` (Customer Intelligence)
```sql
CREATE TABLE customer_health_scores (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    customer_id VARCHAR(50) NOT NULL UNIQUE, -- retailer_code from RCM
    customer_name VARCHAR(255) NOT NULL,
    
    -- RFM Scores (1-10 scale)
    rfm_score DECIMAL(3,1) NOT NULL DEFAULT 0, -- Average of R+F+M
    recency_score INT NOT NULL DEFAULT 0, -- 1-10
    frequency_score INT NOT NULL DEFAULT 0, -- 1-10
    monetary_score INT NOT NULL DEFAULT 0, -- 1-10
    
    -- Health Status
    health_status ENUM('healthy', 'at_risk', 'critical') DEFAULT 'healthy',
    segment VARCHAR(50) NULL, -- champion, loyal, potential, need_attention, hibernating
    
    -- Order Pattern Analysis
    last_order_date DATE NULL,
    expected_next_order_date DATE NULL,
    days_overdue INT DEFAULT 0,
    avg_order_cycle_days INT NULL,
    
    -- Financial Metrics (6 months)
    total_value_6mo DECIMAL(15,2) DEFAULT 0,
    avg_order_value DECIMAL(15,2) DEFAULT 0,
    order_count_6mo INT DEFAULT 0,
    potential_lost_revenue DECIMAL(15,2) DEFAULT 0,
    
    -- Metadata
    last_calculated_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_health_status (health_status),
    INDEX idx_segment (segment),
    INDEX idx_overdue (days_overdue),
    INDEX idx_last_order (last_order_date),
    INDEX idx_rfm_score (rfm_score)
);
```

#### Table: `sales_follow_up_tasks` (Action Items)
```sql
CREATE TABLE sales_follow_up_tasks (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    customer_id VARCHAR(50) NOT NULL,
    customer_name VARCHAR(255) NOT NULL,
    
    -- Task Details
    task_type ENUM('call', 'visit', 'email', 'cross_sell', 'quote_followup') NOT NULL,
    priority ENUM('urgent', 'high', 'medium', 'low') DEFAULT 'medium',
    reason ENUM('dormant', 'declining', 'overdue', 'cross_sell_opportunity', 'quote_pending') NOT NULL,
    description TEXT NULL,
    potential_revenue DECIMAL(15,2) DEFAULT 0,
    
    -- Assignment
    assigned_to BIGINT NULL, -- user_id
    due_date DATE NOT NULL,
    
    -- Status Tracking
    status ENUM('pending', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
    completed_at TIMESTAMP NULL,
    completion_notes TEXT NULL,
    
    -- Metadata
    created_by BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_customer (customer_id),
    INDEX idx_assigned (assigned_to),
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_due_date (due_date),
    INDEX idx_task_type (task_type),
    FOREIGN KEY (assigned_to) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);
```

#### Table: `salesperson_metrics` (Daily Snapshot)
```sql
CREATE TABLE salesperson_metrics (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    metric_date DATE NOT NULL,
    sr_code VARCHAR(50) NOT NULL,
    sr_name VARCHAR(255),
    area_code VARCHAR(50),
    
    -- Sales Metrics
    sales_today DECIMAL(15,2) DEFAULT 0,
    sales_mtd DECIMAL(15,2) DEFAULT 0,
    sales_ytd DECIMAL(15,2) DEFAULT 0,
    
    -- Order Metrics
    order_count_today INT DEFAULT 0,
    order_count_mtd INT DEFAULT 0,
    avg_order_value DECIMAL(15,2) DEFAULT 0,
    
    -- Customer Metrics
    active_customers INT DEFAULT 0,
    new_customers_mtd INT DEFAULT 0,
    total_assigned_customers INT DEFAULT 0,
    
    -- Target Metrics
    target_amount DECIMAL(15,2) DEFAULT 0,
    achievement_percentage DECIMAL(5,2) DEFAULT 0,
    
    -- NOO Metrics (New Outlet Opened)
    noo_count INT DEFAULT 0,
    noo_value DECIMAL(15,2) DEFAULT 0,
    noo_target INT DEFAULT 0,
    
    -- Basket Size Metrics
    basket_size_value DECIMAL(15,2) DEFAULT 0,
    basket_size_lines DECIMAL(5,2) DEFAULT 0,
    basket_size_qty DECIMAL(10,2) DEFAULT 0,
    basket_growth_pct DECIMAL(5,2) DEFAULT 0,
    
    -- Visit/Call Metrics
    total_visits INT DEFAULT 0,
    planned_calls INT DEFAULT 0,
    actual_planned_calls INT DEFAULT 0,
    pjp_compliance_pct DECIMAL(5,2) DEFAULT 0,
    
    -- Extra Call Metrics
    extra_calls INT DEFAULT 0,
    ec_target INT DEFAULT 0,
    ec_orders INT DEFAULT 0,
    ec_value DECIMAL(15,2) DEFAULT 0,
    ec_conversion_pct DECIMAL(5,2) DEFAULT 0,
    
    -- Effective Call / Strike Rate
    effective_calls INT DEFAULT 0,
    strike_rate_pct DECIMAL(5,2) DEFAULT 0,
    missed_calls INT DEFAULT 0,
    
    -- Credit Sales Metrics
    credit_sales DECIMAL(15,2) DEFAULT 0,
    cash_sales DECIMAL(15,2) DEFAULT 0,
    credit_ratio_pct DECIMAL(5,2) DEFAULT 0,
    credit_customers INT DEFAULT 0,
    cash_customers INT DEFAULT 0,
    
    -- Collection/AR Metrics
    total_ar DECIMAL(15,2) DEFAULT 0,
    collected_mtd DECIMAL(15,2) DEFAULT 0,
    collection_rate_pct DECIMAL(5,2) DEFAULT 0,
    dso_days INT DEFAULT 0,
    
    -- AR Aging
    ar_current DECIMAL(15,2) DEFAULT 0,
    ar_1_30 DECIMAL(15,2) DEFAULT 0,
    ar_31_60 DECIMAL(15,2) DEFAULT 0,
    ar_61_90 DECIMAL(15,2) DEFAULT 0,
    ar_over_90 DECIMAL(15,2) DEFAULT 0,
    overdue_ratio_pct DECIMAL(5,2) DEFAULT 0,
    
    -- Delivery Metrics
    total_orders INT DEFAULT 0,
    delivered_orders INT DEFAULT 0,
    cancelled_orders INT DEFAULT 0,
    partial_orders INT DEFAULT 0,
    pending_orders INT DEFAULT 0,
    returned_orders INT DEFAULT 0,
    delivery_rate_pct DECIMAL(5,2) DEFAULT 0,
    cancel_rate_pct DECIMAL(5,2) DEFAULT 0,
    return_rate_pct DECIMAL(5,2) DEFAULT 0,
    delivered_value DECIMAL(15,2) DEFAULT 0,
    cancelled_value DECIMAL(15,2) DEFAULT 0,
    returned_value DECIMAL(15,2) DEFAULT 0,
    avg_delivery_days DECIMAL(5,2) DEFAULT 0,
    on_time_delivery_pct DECIMAL(5,2) DEFAULT 0,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_daily (metric_date, sr_code),
    INDEX idx_date (metric_date),
    INDEX idx_sr (sr_code),
    INDEX idx_area (area_code)
);
```

#### Table: `noo_tracking` (New Outlet Opened)
```sql
CREATE TABLE noo_tracking (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    retailer_code VARCHAR(50) NOT NULL,
    retailer_name VARCHAR(255),
    sr_code VARCHAR(50),
    first_order_date DATE NOT NULL,
    first_order_value DECIMAL(15,2),
    area_code VARCHAR(50),
    
    -- Retention tracking
    second_order_date DATE NULL,
    is_retained BOOLEAN DEFAULT FALSE,
    retention_days INT NULL,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_retailer (retailer_code),
    INDEX idx_first_order (first_order_date),
    INDEX idx_sr (sr_code),
    INDEX idx_area (area_code)
);
```

#### Table: `customer_credit_status` (Credit Utilization)
```sql
CREATE TABLE customer_credit_status (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    snapshot_date DATE NOT NULL,
    retailer_code VARCHAR(50) NOT NULL,
    retailer_name VARCHAR(255),
    sr_code VARCHAR(50),
    
    -- Credit Info
    sales_attribute CHAR(1), -- '0' Cash, '1' Credit
    credit_limit DECIMAL(15,2) DEFAULT 0,
    outstanding DECIMAL(15,2) DEFAULT 0,
    utilization_pct DECIMAL(5,2) DEFAULT 0,
    
    -- AR Aging
    ar_current DECIMAL(15,2) DEFAULT 0,
    ar_1_30 DECIMAL(15,2) DEFAULT 0,
    ar_31_60 DECIMAL(15,2) DEFAULT 0,
    ar_61_90 DECIMAL(15,2) DEFAULT 0,
    ar_over_90 DECIMAL(15,2) DEFAULT 0,
    
    -- Status
    status VARCHAR(20), -- normal, warning, critical, over_limit
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_daily (snapshot_date, retailer_code),
    INDEX idx_date (snapshot_date),
    INDEX idx_sr (sr_code),
    INDEX idx_status (status)
);
```

#### Table: `delivery_cancel_tracking` (Cancel Reason Analysis)
```sql
CREATE TABLE delivery_cancel_tracking (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    tracking_date DATE NOT NULL,
    sr_code VARCHAR(50),
    
    -- Cancel by Reason
    cancel_customer INT DEFAULT 0,
    cancel_stock INT DEFAULT 0,
    cancel_credit INT DEFAULT 0,
    cancel_address INT DEFAULT 0,
    cancel_driver INT DEFAULT 0,
    cancel_other INT DEFAULT 0,
    
    -- Value by Reason
    value_customer DECIMAL(15,2) DEFAULT 0,
    value_stock DECIMAL(15,2) DEFAULT 0,
    value_credit DECIMAL(15,2) DEFAULT 0,
    value_address DECIMAL(15,2) DEFAULT 0,
    value_driver DECIMAL(15,2) DEFAULT 0,
    value_other DECIMAL(15,2) DEFAULT 0,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_daily (tracking_date, sr_code),
    INDEX idx_date (tracking_date),
    INDEX idx_sr (sr_code)
);
```

### 5.2 Views (Database Views for Performance)

#### View: `v_daily_sales_summary`
```sql
CREATE OR REPLACE VIEW v_daily_sales_summary AS
SELECT 
    DATE(invoice_date) as sale_date,
    branch_id,
    salesperson_id,
    COUNT(DISTINCT invoice_no) as invoice_count,
    COUNT(DISTINCT customer_id) as customer_count,
    SUM(total_amount) as total_sales,
    AVG(total_amount) as avg_invoice_value
FROM sqlsrv_tgu.tgu_tr_invoice_h_driver
WHERE payment_status = 'paid'
GROUP BY DATE(invoice_date), branch_id, salesperson_id;
```

#### View: `v_mtd_sales_summary`
```sql
CREATE OR REPLACE VIEW v_mtd_sales_summary AS
SELECT 
    DATE_FORMAT(invoice_date, '%Y-%m') as period,
    branch_id,
    salesperson_id,
    SUM(total_amount) as mtd_sales,
    COUNT(DISTINCT invoice_no) as mtd_invoices,
    COUNT(DISTINCT customer_id) as mtd_customers
FROM sqlsrv_tgu.tgu_tr_invoice_h_driver
WHERE payment_status = 'paid'
  AND invoice_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
GROUP BY DATE_FORMAT(invoice_date, '%Y-%m'), branch_id, salesperson_id;
```

---

## 6. Technical Architecture

### 6.1 Service Layer

```php
app/Services/SalesDashboardService.php
- getDashboardKPIs($filters)
- getSalesTrend($dateRange, $filters)
- getSalesByBranch($period, $filters)
- getProductMix($period, $filters)
- getSalespersonPerformance($period, $filters)
- getRecentTransactions($limit, $filters)
```

```php
app/Services/SalesTargetService.php
- setTarget($period, $type, $entityId, $amount)
- getTargets($period, $type, $entityId)
- calculateAchievement($period, $type, $entityId)
- updateAchievementProgress($period) // Run by scheduler
```

```php
app/Services/SalesCacheService.php
- getCachedData($key)
- setCachedData($key, $data, $ttl)
- invalidateCache($pattern)
- warmUpCache() // Pre-calculate common queries
```

```php
app/Services/SalespersonAnalyticsService.php
- getSalespersonLeaderboard($period, $filters)
- getSalespersonDetail($srCode, $period)
- getPerformanceMatrix($period)
- calculateDailyMetrics($date, $srCode)
- updateAllMetrics($date) // For daily job
```

```php
app/Services/NooAnalysisService.php
- getNooKPIs($period, $filters)
- getNooByRetalesperson($period)
- detectNewOutlets($period)
- trackNooRetention()
- calculateNooMetrics($date)
```

```php
app/Services/BasketSizeService.php
- getBasketSizeKPIs($period, $filters)
- getBasketByCustomerType($period)
- getBasketBySalesperson($period)
- calculateBasketMetrics($date)
```

```php
app/Services/VisitAnalysisService.php
- getVisitSummary($period, $filters)
- getExtraCallPerformance($period)
- getPjpCompliance($period)
- getStrikeRate($period)
- getMissedCalls($period)
- calculateVisitMetrics($date)
```

```php
app/Services/CreditAnalysisService.php
- getCreditRatioKPIs($period, $filters)
- getArAging($period)
- getCreditUtilization()
- getDsoAnalysis($period)
- getCollectionRate($period)
- calculateCreditMetrics($date)
```

```php
app/Services/DeliveryPerformanceService.php
- getDeliveryKPIs($period, $filters)
- getCancelReasonAnalysis($period)
- getDeliveryBySalesperson($period)
- getReturnRate($period)
- calculateDeliveryMetrics($date)
```

### 6.2 Filament Resources

```php
app/Filament/Resources/SalesTargetResource.php
- CRUD for sales targets
- Bulk import from Excel
- Achievement tracking
```

```php
app/Filament/Pages/SalesDashboard.php
- Main sales dashboard page
- Custom Filament page with widgets
- Tabs: Overview, Salesperson, NOO, Basket, Visit, Credit, Delivery, Customer
```

```php
app/Filament/Pages/SalespersonDetail.php
- Drill-down page for individual salesperson
- All metrics in one view
- Export individual report
```

### 6.3 Filament Widgets

```php
app/Filament/Widgets/Sales/
├── SalesKpiWidget.php              // 4 KPI cards
├── SalesTrendChartWidget.php       // Line chart
├── SalesByBranchWidget.php         // Bar chart
├── ProductMixWidget.php            // Pie chart
├── RecentTransactionsWidget.php    // Table widget
│
├── SalespersonLeaderboardWidget.php // Ranking table
├── SalespersonMatrixWidget.php     // Scatter plot
│
├── NooKpiWidget.php                // NOO metrics
├── NooTrendWidget.php              // NOO trend chart
├── NooListWidget.php               // New outlets table
│
├── BasketSizeKpiWidget.php         // Basket metrics
├── BasketByTypeWidget.php          // By customer type
│
├── VisitSummaryWidget.php          // PC vs EC summary
├── ExtraCallWidget.php             // EC performance
├── StrikeRateWidget.php            // Effectiveness chart
│
├── CreditRatioWidget.php           // Credit vs Cash
├── ArAgingWidget.php               // Aging breakdown
├── CreditUtilizationWidget.php     // Limit usage
│
├── DeliveryKpiWidget.php           // Delivery metrics
├── CancelReasonWidget.php          // Cancel analysis
│
├── CustomerHealthWidget.php        // Health monitor
└── RfmSegmentWidget.php            // RFM distribution
```

### 6.4 Background Jobs

```php
app/Jobs/UpdateSalesDashboardCache.php
- Run every 15 minutes
- Update KPI cache
- Update chart data cache
- Warm up common queries
```

```php
app/Jobs/CalculateSalesTargetAchievement.php
- Run daily at 00:05
- Calculate achievement for all targets
- Update sales_targets.achieved_amount
```

```php
app/Jobs/UpdateSalespersonMetrics.php
- Run daily at 02:00
- Calculate all salesperson metrics
- Update salesperson_metrics table
- Track NOO, basket, visits, credit, delivery
```

```php
app/Jobs/UpdateCustomerCreditStatus.php
- Run daily at 03:00
- Calculate credit utilization
- Update AR aging
- Flag over-limit customers
```

```php
app/Jobs/TrackDeliveryCancellations.php
- Run daily at 04:00
- Aggregate cancel reasons
- Calculate lost value by reason
```

```php
app/Jobs/CleanupOldDashboardCache.php
- Run daily at 05:00
- Delete expired cache entries
- Archive old view logs
```

---

## 7. UI/UX Design

### 7.1 Dashboard Layout

```
┌───────────────────────────────────────────────────────────┐
│ 🏠 DOME > Sales Dashboard                   [Export ▼]   │
├───────────────────────────────────────────────────────────┤
│ 🔍 Filters: [Date Range] [Branch] [Salesperson] [Apply] │
├───────────────────────────────────────────────────────────┤
│ ┌─────────┐ ┌─────────┐ ┌─────────┐ ┌─────────┐         │
│ │ Today   │ │ MTD     │ │ YTD     │ │ Active  │         │
│ │ Sales   │ │ Sales   │ │ Sales   │ │ Cust.   │         │
│ └─────────┘ └─────────┘ └─────────┘ └─────────┘         │
├───────────────────────────────────────────────────────────┤
│ ┌─────────────────────────┐ ┌────────────────────────┐   │
│ │ Sales Trend (30 days)   │ │ Sales by Branch        │   │
│ │ [Line Chart]            │ │ [Bar Chart]            │   │
│ └─────────────────────────┘ └────────────────────────┘   │
├───────────────────────────────────────────────────────────┤
│ ┌─────────────────────────┐ ┌────────────────────────┐   │
│ │ Product Mix             │ │ Salesperson Performance│   │
│ │ [Donut Chart]           │ │ [Horizontal Bar]       │   │
│ └─────────────────────────┘ └────────────────────────┘   │
├───────────────────────────────────────────────────────────┤
│ 📋 Recent Transactions                                    │
│ [Data Table with Pagination]                             │
└───────────────────────────────────────────────────────────┘
```

### 7.2 Color Scheme

#### Achievement Level Colors
- **Green (#10B981)**: ≥100% target achievement
- **Yellow (#F59E0B)**: 80-99% target achievement
- **Red (#EF4444)**: <80% target achievement
- **Blue (#3B82F6)**: Informational

#### Chart Colors
- Primary: #3B82F6 (Blue)
- Secondary: #10B981 (Green)
- Tertiary: #F59E0B (Orange)
- Danger: #EF4444 (Red)
- Gray: #6B7280

### 7.3 Responsive Design

#### Desktop (>1024px)
- 2x2 KPI cards grid
- 2-column charts layout
- Full-width table

#### Tablet (768px - 1024px)
- 2x2 KPI cards grid
- 1-column charts (stacked)
- Full-width table with horizontal scroll

#### Mobile (<768px)
- 1-column KPI cards (stacked)
- 1-column charts (stacked)
- Mobile-optimized table (card view)

---

## 8. Permissions & Access Control

### 8.1 Permission Levels

```php
// Permissions
'view-sales-dashboard'          // All sales team
'view-company-sales'            // Managers and above
'view-branch-sales'             // Branch managers
'view-own-sales'                // Individual salespeople
'manage-sales-targets'          // Sales managers only
'export-sales-dashboard'        // Managers and above
```

### 8.2 Data Visibility Rules

| Role | Can View |
|------|----------|
| **Director** | All branches, all salespeople |
| **Sales Manager** | All branches, all salespeople |
| **Branch Manager** | Own branch only, all salespeople in branch |
| **Salesperson** | Own data only |
| **Finance** | All data (read-only) |

---

## 9. Performance Optimization

### 9.1 Caching Strategy

#### Cache Layers
1. **Application Cache** (Redis/Memcached)
   - KPI values: TTL 15 minutes
   - Chart data: TTL 15 minutes
   - Recent transactions: TTL 5 minutes

2. **Database Cache Table**
   - Complex aggregations
   - Historical comparisons
   - TTL varies by data type

3. **Query Result Cache**
   - Laravel query cache
   - TTL 1 minute for frequent queries

### 9.2 Database Optimization

#### Indexes
```sql
-- SQL Server RCM
CREATE INDEX idx_invoice_date_branch_sales 
ON tgu_tr_invoice_h_driver(invoice_date, branch_id, salesperson_id);

CREATE INDEX idx_invoice_date_status 
ON tgu_tr_invoice_h_driver(invoice_date, payment_status);

-- MySQL DOME
CREATE INDEX idx_target_period_type 
ON sales_targets(target_period, target_type);

CREATE INDEX idx_cache_expires 
ON sales_dashboard_cache(expires_at);
```

#### Materialized Views (if needed)
- Pre-aggregated daily sales summary
- Pre-calculated MTD/YTD totals
- Refresh every 15 minutes via job

### 9.3 Query Optimization

- Use database views for common aggregations
- Implement pagination (max 100 records)
- Lazy load chart data (load on-demand)
- Use SELECT specific columns (not SELECT *)
- Limit date ranges (max 1 year)

---

## 10. Export Features

### 10.1 Export Options

#### Excel Export
- Format: XLSX
- Includes: Charts (as images), tables, summary
- Template: Company branded template
- File name: `Sales_Dashboard_{period}_{timestamp}.xlsx`

#### PDF Export
- Format: PDF/A
- Layout: Landscape A4
- Includes: KPIs, charts, summary tables
- Header: Company logo, period, generated date
- Footer: Page numbers, confidential disclaimer

#### CSV Export
- Raw data export
- Includes: All transactions in current filter
- Delimiter: Comma
- Encoding: UTF-8 with BOM (Excel compatible)

### 10.2 Scheduled Reports

```php
app/Jobs/SendScheduledSalesReport.php
- Daily report: Send every morning at 08:00
- Weekly report: Send every Monday at 08:00
- Monthly report: Send 1st of month at 08:00
- Recipients: Configurable per report
- Format: PDF attachment via email
```

---

## 11. Implementation Checklist

### Phase 1: Database & Models (8 hours / 1 day)
- [ ] Create migration for `sales_targets` table
- [ ] Create migration for `sales_dashboard_cache` table
- [ ] Create migration for `sales_dashboard_views` table
- [ ] Create database views (v_daily_sales_summary, v_mtd_sales_summary)
- [ ] Create indexes on SQL Server tables
- [ ] Create `SalesTarget` model with relationships
- [ ] Create `SalesDashboardCache` model
- [ ] Create `SalesDashboardView` model (view log)
- [ ] Seed sample sales targets for testing
- [ ] Test database queries performance

### Phase 2: Service Layer (10 hours / 1.5 days)
- [ ] Create `SalesDashboardService.php`
  - [ ] `getDashboardKPIs()` method
  - [ ] `getSalesTrend()` method
  - [ ] `getSalesByBranch()` method
  - [ ] `getProductMix()` method
  - [ ] `getSalespersonPerformance()` method
  - [ ] `getRecentTransactions()` method
- [ ] Create `SalesTargetService.php`
  - [ ] `setTarget()` method
  - [ ] `getTargets()` method
  - [ ] `calculateAchievement()` method
  - [ ] `updateAchievementProgress()` method
- [ ] Create `SalesCacheService.php`
  - [ ] `getCachedData()` method
  - [ ] `setCachedData()` method
  - [ ] `invalidateCache()` method
  - [ ] `warmUpCache()` method
- [ ] Write unit tests for service methods
- [ ] Performance test with realistic data volume

### Phase 3: Background Jobs (4 hours / 0.5 day)
- [ ] Create `UpdateSalesDashboardCache.php` job
- [ ] Create `CalculateSalesTargetAchievement.php` job
- [ ] Create `CleanupOldDashboardCache.php` job
- [ ] Create `SendScheduledSalesReport.php` job
- [ ] Configure job scheduling in `app/Console/Kernel.php`
- [ ] Test jobs run successfully
- [ ] Monitor job execution time

### Phase 4: Filament Widgets (12 hours / 2 days)
- [ ] Create `SalesKpiWidget.php` (4 KPI cards)
  - [ ] Today sales card
  - [ ] MTD sales card
  - [ ] YTD sales card
  - [ ] Active customers card
- [ ] Create `SalesTrendChartWidget.php` (ApexCharts)
  - [ ] Line chart with multiple series
  - [ ] Interactive tooltip
  - [ ] Zoom/pan functionality
- [ ] Create `SalesByBranchWidget.php` (Bar chart)
  - [ ] Color-coded by achievement
  - [ ] Click to drill down
- [ ] Create `ProductMixWidget.php` (Donut chart)
  - [ ] Interactive segments
  - [ ] Percentage labels
- [ ] Create `SalespersonPerformanceWidget.php` (Horizontal bar)
  - [ ] Sorted by achievement
  - [ ] Color-coded
- [ ] Create `RecentTransactionsWidget.php` (Table)
  - [ ] Pagination
  - [ ] Sorting
  - [ ] Search
  - [ ] Action buttons
- [ ] Style widgets with Tailwind CSS
- [ ] Test responsive design

### Phase 5: Dashboard Page & Filters (4 hours / 0.5 day)
- [ ] Create `SalesDashboard.php` Filament page
- [ ] Implement filter panel
  - [ ] Date range filter
  - [ ] Branch filter
  - [ ] Salesperson filter
  - [ ] Product category filter
  - [ ] Customer type filter
- [ ] Implement filter logic (apply to all widgets)
- [ ] Add export button with dropdown (Excel/PDF/CSV)
- [ ] Add refresh button (manual cache invalidation)
- [ ] Test filter combinations
- [ ] Test export functionality

### Phase 6: Sales Target Management (6 hours / 1 day)
- [ ] Create `SalesTargetResource.php`
  - [ ] List page with filters
  - [ ] Create form
  - [ ] Edit form
  - [ ] Delete with confirmation
- [ ] Add bulk import from Excel
- [ ] Add achievement progress column
- [ ] Add validation rules
- [ ] Add permission checks
- [ ] Create sample targets for testing

### Phase 7: Export & Reports (4 hours / 0.5 day)
- [ ] Implement Excel export
  - [ ] Create branded template
  - [ ] Include charts as images
  - [ ] Format cells
- [ ] Implement PDF export
  - [ ] Create PDF layout
  - [ ] Include company header
  - [ ] Page numbers
- [ ] Implement CSV export
  - [ ] Raw data export
  - [ ] UTF-8 BOM encoding
- [ ] Test exports with large datasets
- [ ] Configure scheduled reports

### Phase 8: Permissions & Access Control (2 hours / 0.25 day)
- [ ] Define permissions in `config/permission.php`
- [ ] Assign permissions to roles
- [ ] Implement row-level security
  - [ ] Branch managers see own branch only
  - [ ] Salespeople see own data only
- [ ] Test permission enforcement
- [ ] Document permission matrix

### Phase 9: Testing & Optimization (6 hours / 1 day)
- [ ] Performance test with 1M+ invoice records
- [ ] Load test with 50 concurrent users
- [ ] Test cache hit rate
- [ ] Optimize slow queries
- [ ] Test mobile responsiveness
- [ ] Cross-browser testing (Chrome, Firefox, Safari, Edge)
- [ ] User acceptance testing with sales team
- [ ] Fix bugs and issues

### Phase 10: Documentation & Deployment (4 hours / 0.5 day)
- [ ] Document architecture in DOME docs
- [ ] Create user manual for sales dashboard
- [ ] Create admin guide for target management
- [ ] Document API endpoints (if any)
- [ ] Update DOC_DOME_RULES.md
- [ ] Run documentation sync (`php artisan dome:sync-docs`)
- [ ] Deploy to staging
- [ ] Deploy to production
- [ ] Monitor performance post-deployment

### Phase 11: Customer Intelligence (12 hours / 1.5 days)

**Database & Models:**
- [ ] Create migration for `customer_health_scores` table
- [ ] Create migration for `sales_follow_up_tasks` table
- [ ] Create `CustomerHealthScore` model with scopes
- [ ] Create `SalesFollowUpTask` model with relations

**Service Layer:**
- [ ] Create `CustomerIntelligenceService`
  - [ ] `calculateRFMScores()` - Calculate R, F, M scores per customer
  - [ ] `updateHealthScores()` - Update all customer health metrics
  - [ ] `detectDormantCustomers()` - Find high-value dormant customers
  - [ ] `predictNextOrderDate()` - ML/statistical pattern detection
  - [ ] `calculatePotentialLoss()` - Estimate lost revenue
  - [ ] `segmentCustomers()` - Assign customer segments
- [ ] Create `SalesTaskService`
  - [ ] `generateAutomaticTasks()` - Auto-create follow-up tasks
  - [ ] `assignTasksToSalesperson()` - Route tasks based on territory
  - [ ] `calculateTaskPriority()` - Score tasks by urgency × impact
  - [ ] `getTaskList()` - Filtered task retrieval

**Background Jobs:**
- [ ] Create `UpdateCustomerHealthScoresJob` (runs daily at 2 AM)
- [ ] Create `GenerateFollowUpTasksJob` (runs daily at 7 AM)
- [ ] Create `SendTaskNotificationsJob` (runs hourly)
- [ ] Schedule jobs in `app/Console/Kernel.php`

**Widgets:**
- [ ] Create `CustomerHealthMonitorWidget` (status overview)
- [ ] Create `DormantHighValueWidget` (at-risk customers table)
- [ ] Create `RFMSegmentationWidget` (customer segments chart)
- [ ] Create `SalesFollowUpTasksWidget` (task list with actions)

**Features:**
- [ ] One-click task assignment from widget
- [ ] Bulk task generation for segment
- [ ] Email notifications for urgent tasks
- [ ] Task completion tracking with notes
- [ ] Export customer intelligence reports (Excel/PDF)

**Testing:**
- [ ] Test RFM calculation accuracy
- [ ] Test expected order date prediction
- [ ] Test task auto-generation logic
- [ ] Verify task priority scoring
- [ ] Test with real customer data

### Phase 12: Salesperson Analytics (8 hours / 1 day)

**Model & Database:**
- [ ] Create `SalesRepresentative` model (SQL Server: lucia_ms_sales_representatives)
- [ ] Create migration for `salesperson_metrics` table

**Service Layer:**
- [ ] Create `SalespersonAnalyticsService`
  - [ ] `getSalespersonLeaderboard()` - Ranking by sales
  - [ ] `getSalespersonDetail()` - Individual metrics
  - [ ] `getPerformanceMatrix()` - Scatter plot data
  - [ ] `calculateDailyMetrics()` - Update all metrics

**Widgets:**
- [ ] Create `SalespersonLeaderboardWidget` (ranking table)
- [ ] Create `SalespersonMatrixWidget` (performance scatter)

**Page:**
- [ ] Create `SalespersonDetail.php` page (drill-down view)

### Phase 13: NOO Analysis (6 hours / 1 day)

**Database:**
- [ ] Create migration for `noo_tracking` table

**Service Layer:**
- [ ] Create `NooAnalysisService`
  - [ ] `getNooKPIs()` - NOO summary metrics
  - [ ] `getNooByRetalesperson()` - Per sales breakdown
  - [ ] `detectNewOutlets()` - Identify first orders
  - [ ] `trackNooRetention()` - Track repeat orders

**Widgets:**
- [ ] Create `NooKpiWidget` (NOO metrics cards)
- [ ] Create `NooTrendWidget` (NOO trend chart)
- [ ] Create `NooListWidget` (new outlets table)

### Phase 14: Basket Size Analysis (4 hours / 0.5 day)

**Service Layer:**
- [ ] Create `BasketSizeService`
  - [ ] `getBasketSizeKPIs()` - Avg value, lines, qty
  - [ ] `getBasketByCustomerType()` - Grosir vs Retail
  - [ ] `getBasketBySalesperson()` - Per sales comparison
  - [ ] `calculateBasketMetrics()` - Daily calculation

**Widgets:**
- [ ] Create `BasketSizeKpiWidget` (basket metrics)
- [ ] Create `BasketByTypeWidget` (by customer type chart)

### Phase 15: Visit & Extra Call Analysis (6 hours / 1 day)

**Service Layer:**
- [ ] Create `VisitAnalysisService`
  - [ ] `getVisitSummary()` - PC vs EC breakdown
  - [ ] `getExtraCallPerformance()` - EC metrics
  - [ ] `getPjpCompliance()` - Scheduled vs actual
  - [ ] `getStrikeRate()` - Effective calls
  - [ ] `getMissedCalls()` - Missed PJP visits

**Widgets:**
- [ ] Create `VisitSummaryWidget` (PC vs EC summary)
- [ ] Create `ExtraCallWidget` (EC performance)
- [ ] Create `StrikeRateWidget` (effectiveness chart)

### Phase 16: Credit Ratio & AR Analysis (6 hours / 1 day)

**Database:**
- [ ] Create migration for `customer_credit_status` table

**Service Layer:**
- [ ] Create `CreditAnalysisService`
  - [ ] `getCreditRatioKPIs()` - Credit vs Cash
  - [ ] `getArAging()` - AR aging breakdown
  - [ ] `getCreditUtilization()` - Limit usage
  - [ ] `getDsoAnalysis()` - Days Sales Outstanding
  - [ ] `getCollectionRate()` - Collection performance

**Widgets:**
- [ ] Create `CreditRatioWidget` (credit vs cash)
- [ ] Create `ArAgingWidget` (aging breakdown)
- [ ] Create `CreditUtilizationWidget` (limit alerts)

### Phase 17: Delivery Performance Analysis (6 hours / 1 day)

**Database:**
- [ ] Create migration for `delivery_cancel_tracking` table

**Service Layer:**
- [ ] Create `DeliveryPerformanceService`
  - [ ] `getDeliveryKPIs()` - Delivery summary
  - [ ] `getCancelReasonAnalysis()` - Cancel reasons
  - [ ] `getDeliveryBySalesperson()` - Per sales
  - [ ] `getReturnRate()` - Return tracking

**Widgets:**
- [ ] Create `DeliveryKpiWidget` (delivery metrics)
- [ ] Create `CancelReasonWidget` (cancel analysis chart)

### Phase 18: Integration & Final Testing (6 hours / 1 day)

- [ ] Integrate all widgets into dashboard tabs
- [ ] Create unified filter system across all tabs
- [ ] Performance test all services
- [ ] Cross-tab data consistency check
- [ ] Mobile responsiveness for all widgets
- [ ] Final UAT with sales team

---

## 12. Risk Analysis

### 12.1 Technical Risks

| Risk | Impact | Probability | Mitigation |
|------|--------|-------------|------------|
| **SQL Server connection issues** | High | Medium | Implement connection pooling, retry logic, fallback to cache |
| **Large dataset performance** | High | High | Aggressive caching, database views, pagination |
| **Cache inconsistency** | Medium | Medium | TTL management, manual refresh button, cache invalidation strategy |
| **Chart rendering slow** | Medium | Low | Lazy loading, reduce data points, client-side caching |
| **Export timeout** | Low | Medium | Queue large exports, limit date range |

### 12.2 Business Risks

| Risk | Impact | Probability | Mitigation |
|------|--------|-------------|------------|
| **Wrong data displayed** | High | Low | Extensive testing, data validation, source verification |
| **Unauthorized access** | High | Low | Role-based permissions, audit logging |
| **Target manipulation** | Medium | Low | Audit trail on target changes, approval workflow |
| **Over-reliance on dashboard** | Low | Medium | Training, periodic manual verification |

### 12.3 User Adoption Risks

| Risk | Impact | Probability | Mitigation |
|------|--------|-------------|------------|
| **Low adoption rate** | High | Medium | User training, mobile-friendly design, gamification |
| **Distrust of automated data** | Medium | Medium | Transparency on data sources, ability to drill down to raw data |
| **Feature overload** | Low | Low | Phased rollout, progressive disclosure |

---

## 13. Dependencies

### 13.1 External Dependencies
- **SQL Server RCM**: Must be accessible and performant
- **Redis/Memcached**: For application caching (optional but recommended)
- **Queue Worker**: For background jobs (required)
- **Scheduler**: Laravel scheduler for automated updates (required)

### 13.2 Internal Dependencies
- **User/Role System**: Must have sales-related roles configured
- **Branch Master Data**: Must exist in system
- **Salesperson Master Data**: Must be linked to users table
- **Product Category Data**: From SQL Server

### 13.3 Third-party Packages
```json
{
  "filament/filament": "^4.0",
  "filament/apexcharts": "^4.0",
  "maatwebsite/excel": "^3.1",
  "barryvdh/laravel-dompdf": "^3.0",
  "predis/predis": "^2.2" // For Redis
}
```

---

## 14. Estimation Summary

### 14.1 Development Time

| Phase | Tasks | Hours | Days |
|-------|-------|-------|------|
| Phase 1 | Database & Models | 8 | 1.0 |
| Phase 2 | Service Layer | 10 | 1.5 |
| Phase 3 | Background Jobs | 4 | 0.5 |
| Phase 4 | Filament Widgets | 12 | 2.0 |
| Phase 5 | Dashboard Page & Filters | 4 | 0.5 |
| Phase 6 | Sales Target Management | 6 | 1.0 |
| Phase 7 | Export & Reports | 4 | 0.5 |
| Phase 8 | Permissions & Access | 2 | 0.25 |
| Phase 9 | Testing & Optimization | 6 | 1.0 |
| Phase 10 | Documentation & Deployment | 4 | 0.5 |
| Phase 11 | Customer Intelligence | 12 | 1.5 |
| Phase 12 | Salesperson Analytics | 8 | 1.0 |
| Phase 13 | NOO Analysis | 6 | 1.0 |
| Phase 14 | Basket Size Analysis | 4 | 0.5 |
| Phase 15 | Visit & Extra Call Analysis | 6 | 1.0 |
| Phase 16 | Credit Ratio & AR Analysis | 6 | 1.0 |
| Phase 17 | Delivery Performance Analysis | 6 | 1.0 |
| Phase 18 | Integration & Final Testing | 6 | 1.0 |
| **Total** | | **114 hours** | **~16 days** |

### 14.2 Resource Allocation
- **Backend Developer**: 114 hours
- **Designer (UI/UX)**: 4 hours (widget design)
- **QA Tester**: 10 hours
- **Sales Team (UAT)**: 6 hours

### 14.3 Timeline
- **Start**: After customer import feature complete
- **Development**: 16 working days (114 hours @ 7 hours/day)
- **UAT**: 2 days
- **Production Deploy**: Day 19

---

## 15. Success Criteria

### 15.1 Technical Success
- [ ] Dashboard loads in <3 seconds
- [ ] Cache hit rate >80%
- [ ] No SQL Server timeout errors
- [ ] Export works for up to 100k records
- [ ] Mobile responsive (100% Lighthouse mobile score)
- [ ] Zero security vulnerabilities

### 15.2 Business Success
- [ ] 100% sales team adoption within 1 week
- [ ] Manual reporting time reduced by 80%
- [ ] 50+ daily active users
- [ ] <5 support tickets per week
- [ ] Positive feedback from sales manager (8/10+)

### 15.3 User Experience Success
- [ ] System Usability Scale (SUS) score >80
- [ ] <5 minute learning curve for basic use
- [ ] Zero data accuracy complaints
- [ ] <2 seconds to apply filters
- [ ] Export generates in <30 seconds

---

## 16. Post-Launch Plan

### 16.1 Monitoring
- Track dashboard page views (Google Analytics)
- Monitor cache hit rate
- Track export usage
- Monitor SQL Server query times
- Alert on errors/exceptions

### 16.2 Iteration Plan
- Week 1: Gather user feedback, fix critical bugs
- Week 2: Optimize slow queries based on real usage
- Week 4: Add requested features (V2 planning)
- Month 2: Add advanced analytics (forecasting, AI insights)

### 16.3 Future Enhancements (V2)
- Real-time notifications (sales milestones)
- Mobile app (native or PWA)
- AI-powered sales forecasting
- Gamification (leaderboards, badges)
- Integration with CRM
- WhatsApp notifications for daily reports
- Voice commands (Alexa/Google integration)

---

## 17. Approval & Sign-off

| Role | Name | Approval | Date |
|------|------|----------|------|
| **Sales Manager** | _______________ | ☐ Approved | __________ |
| **IT Manager** | _______________ | ☐ Approved | __________ |
| **Director** | _______________ | ☐ Approved | __________ |

---

**Document End**  
**Next Step**: Add to DOME documentation database → Create todo list → Begin Phase 1 implementation
