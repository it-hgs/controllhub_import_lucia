# Critical Insights & Alerts - Sales Dashboard Enhancement

**Feature**: AI-Powered Business Intelligence and Actionable Alerts  
**Created**: 2026-02-19  
**Status**: Planning  
**Priority**: High  
**Estimated Effort**: 40 hours / ~5 days  
**Depends On**: Sales Dashboard Core (Phases 1-17)

---

## 0. Executive Summary

Menambahkan section **"Critical Insights"** yang secara otomatis mengidentifikasi dan menampilkan masalah-masalah kritis dan peluang bisnis yang memerlukan perhatian segera. Section ini menggunakan data analytics untuk surfacing actionable intelligence yang **proaktif**, bukan hanya **reaktif** reporting.

### Key Differentiator
- **Current Dashboard**: "Apa yang terjadi?" (What happened?)
- **Insights Section**: "Apa yang harus dilakukan?" (What should we do?)

---

## 1. Business Problems Addressed

### 1.1 Current Pain Points
1. **Declining Major Customers Tidak Terdeteksi Dini**
   - Toko besar yang sales-nya turun drastis baru ketahuan setelah 2-3 bulan
   - Kehilangan revenue signifikan sebelum action diambil

2. **Underperforming Salesperson Tersembunyi**
   - Sales yang konsisten tidak perform tidak kelihatan
   - Tidak ada early intervention untuk coaching

3. **Credit Customers Tidak Optimal**
   - Toko sudah dapat credit tapi tetap order kecil
   - Credit limit tidak di-utilize dengan baik

4. **High-Potential Customers Terabaikan**
   - Toko potensial besar tapi jarang/tidak dikunjungi
   - Missed opportunity untuk growth

5. **Inactive Major Customers**
   - Toko yang biasa order rutin tiba-tiba stop
   - Tidak ada follow-up systematic

6. **Product Coverage Gaps**
   - Barang tertentu tidak pernah dicoba dijual
   - Potensi revenue dari product expansion tidak tergali

7. **Territory Opportunity Blind Spots**
   - Area dengan potensi besar tapi coverage rendah
   - Tidak ada prioritization untuk expansion

---

## 2. Proposed Insight Widgets

### 2.1 Overview
Section "Critical Insights" akan berada di **top** atau sebagai **separate tab** dengan widget-widget:

| # | Widget Name | Purpose | Priority |
|---|-------------|---------|----------|
| 1 | Critical Alerts Summary | Overview semua alerts dengan severity | High |
| 2 | Declining Major Customers | Toko besar yang sales turun >30% | High |
| 3 | Underperforming Salesperson | Sales below target/avg consecutively | High |
| 4 | Inactive Major Customers | Regular buyers yang tiba-tiba stop | High |
| 5 | Credit Utilization Issues | Credit customers dengan low sales | High |
| 6 | Untapped Potential Stores | High potential tapi low/no visits | Medium |
| 7 | Product Coverage Gaps | Products tidak pernah sold di mana-mana | Medium |
| 8 | Sales Consistency Issues | Sales dengan high variance/unstable | Medium |
| 9 | Territory Opportunity Map | Area potensial dengan low coverage | Low |
| 10 | Customer Churn Risk | Customers at risk of leaving | Medium |

---

## 3. Detailed Widget Specifications

### 3.1 Critical Alerts Summary Widget

**Type**: Stats Widget (4 cards) + Alert Count Badge  
**Purpose**: High-level overview of all critical issues  
**Refresh**: Every 15 minutes

**Layout:**
```
┌──────────────┬──────────────┬──────────────┬──────────────┐
│ 🔴 CRITICAL  │ 🟡 WARNING   │ 🔵 INFO      │ ✅ RESOLVED  │
│    15        │     23       │     8        │     12       │
│ Alerts       │ Alerts       │ Alerts       │ Today        │
└──────────────┴──────────────┴──────────────┴──────────────┘
```

**Alert Severity Criteria:**
- 🔴 **CRITICAL**: Immediate action needed (revenue impact >Rp 50jt)
- 🟡 **WARNING**: Action needed in 7 days (revenue impact Rp 10-50jt)
- 🔵 **INFO**: FYI/opportunity (revenue impact <Rp 10jt)

**SQL Logic:**
```sql
-- Count alerts by severity
WITH AllAlerts AS (
    -- Declining major customers
    SELECT 'CRITICAL' as severity, COUNT(*) as cnt
    FROM declining_major_customers
    WHERE decline_pct > 50 AND prev_sales > 50000000
    
    UNION ALL
    
    -- Underperforming sales
    SELECT 'WARNING', COUNT(*)
    FROM salesperson_performance
    WHERE consecutive_below_target >= 3
    
    -- ... other alert sources
)
SELECT severity, SUM(cnt) as total_alerts
FROM AllAlerts
GROUP BY severity
```

---

### 3.2 Declining Major Customers Widget

**Type**: Table Widget with Trends  
**Purpose**: Identify top customers with significant sales drop  
**Threshold**: >30% decline AND previous sales >Rp 20jt  
**Refresh**: Daily

**Columns:**
| Column | Description | Format |
|--------|-------------|--------|
| Customer | Business name + code | Text + badge |
| City | Location | Text |
| Prev Period Sales | Last month/period | Currency |
| Current Sales | This period | Currency |
| Decline % | Percentage drop | Badge (red) |
| Days Since Last Order | Inactivity | Number |
| Salesperson | Assigned sales | Text |
| Action | Quick actions | Buttons |

**SQL Logic:**
```sql
WITH CustomerSales AS (
    SELECT 
        i.Ms_Costumer as customer_code,
        COALESCE(r.business_name, i.Ms_Costumer) as customer_name,
        r.city,
        
        -- Previous period (e.g., last month)
        SUM(CASE 
            WHEN i.Date_Inv_Main BETWEEN @prev_start AND @prev_end 
            THEN i.Value_Inv_Main 
            ELSE 0 
        END) as prev_sales,
        
        -- Current period
        SUM(CASE 
            WHEN i.Date_Inv_Main BETWEEN @curr_start AND @curr_end 
            THEN i.Value_Inv_Main 
            ELSE 0 
        END) as curr_sales,
        
        MAX(i.Date_Inv_Main) as last_order_date,
        
        -- Get salesperson from payment data
        (SELECT TOP 1 
            CASE 
                WHEN CHARINDEX('-', inv_salescode) > 0 
                THEN SUBSTRING(inv_salescode, CHARINDEX('-', inv_salescode) + 1, LEN(inv_salescode))
                ELSE inv_salescode
            END
         FROM tgu_tr_invsales_pay_d p
         WHERE p.invoice_number = i.Invoice_Number
        ) as sales_code
        
    FROM Tr_Invoice_Main i
    LEFT JOIN tgu_ms_retailer r ON i.Ms_Costumer = r.code
    WHERE i.Date_Inv_Main >= @prev_start
    GROUP BY i.Ms_Costumer, r.business_name, r.city
)
SELECT TOP 20
    customer_code,
    customer_name,
    city,
    prev_sales,
    curr_sales,
    
    -- Calculate decline percentage
    CASE 
        WHEN prev_sales > 0 
        THEN ROUND(((curr_sales - prev_sales) / prev_sales) * 100, 2)
        ELSE 0
    END as decline_pct,
    
    DATEDIFF(day, last_order_date, GETDATE()) as days_since_last_order,
    
    COALESCE(s.name, sales_code) as salesperson_name
    
FROM CustomerSales cs
LEFT JOIN lucia_ms_sales_representatives s ON cs.sales_code = s.code

WHERE prev_sales > 20000000  -- Minimum Rp 20jt previous sales
  AND curr_sales < prev_sales * 0.7  -- Decline > 30%
  
ORDER BY (prev_sales - curr_sales) DESC  -- Order by revenue lost
```

**Actions:**
- View Customer Detail
- WhatsApp Salesperson
- Create Follow-up Task
- Mark as Resolved

---

### 3.3 Underperforming Salesperson Widget

**Type**: Table Widget with Performance Indicators  
**Purpose**: Identify sales needing coaching/support  
**Threshold**: Below target/average for 3+ consecutive periods  
**Refresh**: Daily

**Columns:**
| Column | Description | Format |
|--------|-------------|--------|
| Salesperson | Name + code | Text |
| Current Month | Sales this month | Currency |
| vs Target | Achievement % | Badge |
| Last 3 Months Trend | Visual trend | Sparkline/Icons |
| Avg vs Team | vs team average | Percentage |
| Consistency Score | Variance metric | Score (0-100) |
| Action | Quick actions | Buttons |

**SQL Logic:**
```sql
WITH MonthlySales AS (
    SELECT 
        CASE 
            WHEN CHARINDEX('-', p.inv_salescode) > 0 
            THEN SUBSTRING(p.inv_salescode, CHARINDEX('-', p.inv_salescode) + 1, LEN(p.inv_salescode))
            ELSE p.inv_salescode
        END as sales_code,
        
        FORMAT(h.invoice_date, 'yyyy-MM') as month,
        SUM(h.net_value) as total_sales
        
    FROM tgu_tr_invsales_pay_d p
    JOIN tgu_tr_invoice_h_import h ON p.invoice_number = h.invoice_number
    WHERE h.invoice_date >= DATEADD(month, -6, GETDATE())
    GROUP BY 
        CASE 
            WHEN CHARINDEX('-', p.inv_salescode) > 0 
            THEN SUBSTRING(p.inv_salescode, CHARINDEX('-', p.inv_salescode) + 1, LEN(p.inv_salescode))
            ELSE p.inv_salescode
        END,
        FORMAT(h.invoice_date, 'yyyy-MM')
),
SalesWithRank AS (
    SELECT 
        sales_code,
        month,
        total_sales,
        
        -- Previous 3 months
        LAG(total_sales, 1) OVER (PARTITION BY sales_code ORDER BY month) as month_1,
        LAG(total_sales, 2) OVER (PARTITION BY sales_code ORDER BY month) as month_2,
        LAG(total_sales, 3) OVER (PARTITION BY sales_code ORDER BY month) as month_3,
        
        -- Team average
        AVG(total_sales) OVER (PARTITION BY month) as team_avg,
        
        -- Consistency (coefficient of variation)
        STDEV(total_sales) OVER (PARTITION BY sales_code) / 
        NULLIF(AVG(total_sales) OVER (PARTITION BY sales_code), 0) as cv
        
    FROM MonthlySales
),
CurrentMonth AS (
    SELECT * FROM SalesWithRank
    WHERE month = FORMAT(GETDATE(), 'yyyy-MM')
)
SELECT 
    cm.sales_code,
    COALESCE(s.name, cm.sales_code) as salesperson_name,
    cm.total_sales as current_month_sales,
    cm.month_1,
    cm.month_2, 
    cm.month_3,
    cm.team_avg,
    
    -- Calculate consistency score (inverse of CV, normalized to 0-100)
    CASE 
        WHEN cm.cv IS NULL THEN 50
        ELSE CAST(100 - (cm.cv * 100) AS INT)
    END as consistency_score,
    
    -- Trend direction
    CASE 
        WHEN cm.total_sales < cm.month_1 AND cm.month_1 < cm.month_2 THEN 'DECLINING'
        WHEN cm.total_sales > cm.month_1 AND cm.month_1 > cm.month_2 THEN 'IMPROVING'
        ELSE 'STABLE'
    END as trend
    
FROM CurrentMonth cm
LEFT JOIN lucia_ms_sales_representatives s ON cm.sales_code = s.code

WHERE 
    -- Below team average
    cm.total_sales < cm.team_avg * 0.8
    
    -- OR declining for 3 months
    OR (cm.total_sales < cm.month_1 AND cm.month_1 < cm.month_2 AND cm.month_2 < cm.month_3)
    
ORDER BY cm.total_sales ASC
```

**Actions:**
- View Salesperson Detail
- Schedule Coaching Session
- Assign Mentor
- Review Territory

---

### 3.4 Inactive Major Customers Widget

**Type**: Table Widget with Timeline  
**Purpose**: Track regular customers who suddenly stopped ordering  
**Threshold**: Had 3+ orders in last 3 months, but no order in last 14 days  
**Refresh**: Daily

**Columns:**
| Column | Description | Format |
|--------|-------------|--------|
| Customer | Business name | Text |
| Avg Monthly Sales | Historical average | Currency |
| Last Order Date | Date of last invoice | Date |
| Days Inactive | Days since last order | Badge (color-coded) |
| Order Frequency | Historical (orders/month) | Number |
| Salesperson | Assigned sales | Text |
| Action | Quick actions | Buttons |

**SQL Logic:**
```sql
WITH CustomerActivity AS (
    SELECT 
        i.Ms_Costumer as customer_code,
        COALESCE(r.business_name, i.Ms_Costumer) as customer_name,
        r.city,
        
        -- Last 90 days stats
        COUNT(DISTINCT i.Tr_Inv_Main_Code) as total_orders_90d,
        AVG(i.Value_Inv_Main) as avg_order_value,
        SUM(i.Value_Inv_Main) / 3.0 as avg_monthly_sales,  -- Assume 90 days = 3 months
        
        MAX(i.Date_Inv_Main) as last_order_date,
        
        DATEDIFF(day, MAX(i.Date_Inv_Main), GETDATE()) as days_inactive,
        
        -- Order frequency (orders per 30 days)
        COUNT(DISTINCT i.Tr_Inv_Main_Code) / 3.0 as orders_per_month,
        
        -- Get salesperson
        (SELECT TOP 1 
            CASE 
                WHEN CHARINDEX('-', inv_salescode) > 0 
                THEN SUBSTRING(inv_salescode, CHARINDEX('-', inv_salescode) + 1, LEN(inv_salescode))
                ELSE inv_salescode
            END
         FROM tgu_tr_invsales_pay_d p
         WHERE p.invoice_number = i.Invoice_Number
         ORDER BY p.created_at DESC
        ) as sales_code
        
    FROM Tr_Invoice_Main i
    LEFT JOIN tgu_ms_retailer r ON i.Ms_Costumer = r.code
    WHERE i.Date_Inv_Main >= DATEADD(day, -90, GETDATE())
    GROUP BY i.Ms_Costumer, r.business_name, r.city
)
SELECT TOP 30
    ca.customer_code,
    ca.customer_name,
    ca.city,
    ca.avg_monthly_sales,
    ca.last_order_date,
    ca.days_inactive,
    ca.orders_per_month,
    
    COALESCE(s.name, ca.sales_code) as salesperson_name,
    
    -- Risk level
    CASE 
        WHEN ca.days_inactive > 30 THEN 'HIGH'
        WHEN ca.days_inactive > 21 THEN 'MEDIUM'
        ELSE 'LOW'
    END as risk_level
    
FROM CustomerActivity ca
LEFT JOIN lucia_ms_sales_representatives s ON ca.sales_code = s.code

WHERE ca.total_orders_90d >= 3  -- Had at least 3 orders
  AND ca.days_inactive >= 14  -- Inactive for 14+ days
  AND ca.avg_monthly_sales > 5000000  -- Minimum Rp 5jt/month
  
ORDER BY ca.avg_monthly_sales DESC
```

**Actions:**
- Call Customer
- WhatsApp Follow-up
- Create Visit Task
- Mark as Churned

---

### 3.5 Credit Utilization Issues Widget

**Type**: Table Widget with Utilization Bars  
**Purpose**: Identify credit customers with low sales relative to limit  
**Threshold**: Credit limit >Rp 10jt but sales <20% of limit  
**Refresh**: Daily

**Columns:**
| Column | Description | Format |
|--------|-------------|--------|
| Customer | Business name | Text |
| Credit Limit | Approved limit | Currency |
| Current Outstanding | AR balance | Currency |
| MTD Sales | Month-to-date sales | Currency |
| Utilization % | Sales vs limit | Progress bar |
| Salesperson | Assigned sales | Text |
| Action | Quick actions | Buttons |

**SQL Logic:**
```sql
WITH CreditCustomers AS (
    SELECT 
        r.code as customer_code,
        r.business_name,
        r.city,
        r.credit_limit,
        
        -- Current AR outstanding
        COALESCE((
            SELECT SUM(outstanding_amount)
            FROM ar_customer_balances
            WHERE customer_code = r.code
        ), 0) as current_outstanding,
        
        -- MTD Sales
        COALESCE((
            SELECT SUM(i.Value_Inv_Main)
            FROM Tr_Invoice_Main i
            WHERE i.Ms_Costumer = r.code
              AND MONTH(i.Date_Inv_Main) = MONTH(GETDATE())
              AND YEAR(i.Date_Inv_Main) = YEAR(GETDATE())
        ), 0) as mtd_sales,
        
        -- Get primary salesperson
        (SELECT TOP 1 
            CASE 
                WHEN CHARINDEX('-', p.inv_salescode) > 0 
                THEN SUBSTRING(p.inv_salescode, CHARINDEX('-', p.inv_salescode) + 1, LEN(p.inv_salescode))
                ELSE p.inv_salescode
            END
         FROM tgu_tr_invsales_pay_d p
         JOIN tgu_tr_invoice_h_import h ON p.invoice_number = h.invoice_number
         WHERE h.sold_to_code = r.code
         ORDER BY h.invoice_date DESC
        ) as sales_code
        
    FROM tgu_ms_retailer r
    WHERE r.credit_limit > 10000000  -- Credit limit > Rp 10jt
      AND r.store_type = 'CREDIT'
)
SELECT TOP 20
    cc.customer_code,
    cc.business_name,
    cc.city,
    cc.credit_limit,
    cc.current_outstanding,
    cc.mtd_sales,
    
    -- Utilization percentage
    CASE 
        WHEN cc.credit_limit > 0 
        THEN ROUND((cc.mtd_sales / cc.credit_limit) * 100, 2)
        ELSE 0
    END as utilization_pct,
    
    COALESCE(s.name, cc.sales_code) as salesperson_name
    
FROM CreditCustomers cc
LEFT JOIN lucia_ms_sales_representatives s ON cc.sales_code = s.code

WHERE 
    -- Low utilization
    (cc.mtd_sales / NULLIF(cc.credit_limit, 0)) < 0.2  -- <20% utilization
    
ORDER BY cc.credit_limit DESC
```

**Actions:**
- Review Credit Terms
- Schedule Visit
- Offer Promotion
- Update Credit Limit

---

### 3.6 Untapped Potential Stores Widget

**Type**: Table Widget with Potential Score  
**Purpose**: High-potential customers with low visit frequency  
**Threshold**: Potential score >70 but <2 visits/month  
**Refresh**: Weekly

**Columns:**
| Column | Description | Format |
|--------|-------------|--------|
| Customer | Business name | Text |
| City | Location | Text |
| Potential Score | Calculated score (0-100) | Badge |
| Visits (30d) | Visit count last month | Number |
| Orders (30d) | Orders last month | Number |
| Last Visit | Date | Date |
| Salesperson | Assigned sales | Text |
| Action | Quick actions | Buttons |

**Potential Score Calculation:**
- **Area Score (40%)**: Based on city/area average sales
- **Store Type Score (30%)**: Toko vs Warung vs Supermarket
- **Historical Score (20%)**: If had high sales before
- **Competitor Activity (10%)**: Many similar stores nearby

**SQL Logic:**
```sql
WITH AreaAverages AS (
    -- Calculate average sales per city
    SELECT 
        r.city,
        AVG(sales.total_value) as avg_city_sales
    FROM tgu_ms_retailer r
    LEFT JOIN (
        SELECT Ms_Costumer, SUM(Value_Inv_Main) as total_value
        FROM Tr_Invoice_Main
        WHERE Date_Inv_Main >= DATEADD(month, -3, GETDATE())
        GROUP BY Ms_Costumer
    ) sales ON r.code = sales.Ms_Costumer
    GROUP BY r.city
),
CustomerPotential AS (
    SELECT 
        r.code as customer_code,
        r.business_name,
        r.city,
        r.store_type,
        
        -- Visit count (from PJP or invoice as proxy)
        COALESCE((
            SELECT COUNT(DISTINCT Date_Inv_Main)
            FROM Tr_Invoice_Main
            WHERE Ms_Costumer = r.code
              AND Date_Inv_Main >= DATEADD(day, -30, GETDATE())
        ), 0) as visits_30d,
        
        -- Order count
        COALESCE((
            SELECT COUNT(*)
            FROM Tr_Invoice_Main
            WHERE Ms_Costumer = r.code
              AND Date_Inv_Main >= DATEADD(day, -30, GETDATE())
        ), 0) as orders_30d,
        
        -- Last visit
        COALESCE((
            SELECT MAX(Date_Inv_Main)
            FROM Tr_Invoice_Main
            WHERE Ms_Costumer = r.code
        ), '1900-01-01') as last_visit,
        
        -- Historical sales (last 90 days)
        COALESCE((
            SELECT SUM(Value_Inv_Main)
            FROM Tr_Invoice_Main
            WHERE Ms_Costumer = r.code
              AND Date_Inv_Main >= DATEADD(day, -90, GETDATE())
        ), 0) as sales_90d,
        
        aa.avg_city_sales,
        
        -- Get salesperson
        (SELECT TOP 1 
            CASE 
                WHEN CHARINDEX('-', p.inv_salescode) > 0 
                THEN SUBSTRING(p.inv_salescode, CHARINDEX('-', p.inv_salescode) + 1, LEN(p.inv_salescode))
                ELSE p.inv_salescode
            END
         FROM tgu_tr_invsales_pay_d p
         JOIN tgu_tr_invoice_h_import h ON p.invoice_number = h.invoice_number
         WHERE h.sold_to_code = r.code
         ORDER BY h.invoice_date DESC
        ) as sales_code
        
    FROM tgu_ms_retailer r
    LEFT JOIN AreaAverages aa ON r.city = aa.city
)
SELECT TOP 30
    cp.customer_code,
    cp.business_name,
    cp.city,
    cp.visits_30d,
    cp.orders_30d,
    cp.last_visit,
    
    -- Calculate potential score
    CAST(
        -- Area score (40 points)
        (CASE 
            WHEN cp.avg_city_sales > 50000000 THEN 40
            WHEN cp.avg_city_sales > 20000000 THEN 30
            WHEN cp.avg_city_sales > 10000000 THEN 20
            ELSE 10
        END)
        +
        -- Store type score (30 points)
        (CASE cp.store_type
            WHEN 'TOKO' THEN 30
            WHEN 'SUPERMARKET' THEN 25
            WHEN 'WARUNG' THEN 15
            ELSE 10
        END)
        +
        -- Historical score (20 points)
        (CASE 
            WHEN cp.sales_90d > 30000000 THEN 20
            WHEN cp.sales_90d > 10000000 THEN 15
            WHEN cp.sales_90d > 5000000 THEN 10
            ELSE 5
        END)
        +
        -- Activity score (10 points)
        (CASE 
            WHEN cp.orders_30d >= 4 THEN 10
            WHEN cp.orders_30d >= 2 THEN 7
            WHEN cp.orders_30d >= 1 THEN 5
            ELSE 0
        END)
    AS INT) as potential_score,
    
    COALESCE(s.name, cp.sales_code) as salesperson_name
    
FROM CustomerPotential cp
LEFT JOIN lucia_ms_sales_representatives s ON cp.sales_code = s.code

WHERE 
    -- High potential but low visits
    (
        (cp.avg_city_sales > 20000000 OR cp.store_type IN ('TOKO', 'SUPERMARKET'))
        AND cp.visits_30d < 2
    )
    OR
    -- Had good sales before but now inactive
    (cp.sales_90d > 10000000 AND cp.visits_30d = 0)
    
ORDER BY 
    -- Prioritize by potential score
    potential_score DESC
```

**Actions:**
- Schedule Visit
- Add to PJP
- Assign Priority
- View Customer Detail

---

### 3.7 Product Coverage Gaps Widget

**Type**: Table Widget with Coverage %  
**Purpose**: Products never sold or sold to very few stores  
**Threshold**: <5% of active customers bought this product  
**Refresh**: Weekly

**Columns:**
| Column | Description | Format |
|--------|-------------|--------|
| Product | Product name + code | Text |
| Category | Product category | Text |
| Stock Status | Available/Out | Badge |
| Stores Sold To | Count of customers | Number |
| Coverage % | % of active customers | Percentage |
| Potential Market | Active stores - sold to | Number |
| Avg Price | Average selling price | Currency |
| Action | Quick actions | Buttons |

**SQL Logic:**
```sql
WITH ActiveCustomers AS (
    -- Customers who ordered in last 90 days
    SELECT DISTINCT Ms_Costumer
    FROM Tr_Invoice_Main
    WHERE Date_Inv_Main >= DATEADD(day, -90, GETDATE())
),
ActiveCustomerCount AS (
    SELECT COUNT(*) as total_active_customers
    FROM ActiveCustomers
),
ProductSalesStats AS (
    SELECT 
        p.Product_Code,
        m.product_name,
        m.category,
        
        COUNT(DISTINCT i.Ms_Costumer) as customers_sold_to,
        AVG(p.Product_Price) as avg_selling_price,
        SUM(p.Product_Qty) as total_qty_sold,
        
        -- Stock status (simplified - you may have actual stock table)
        CASE 
            WHEN SUM(p.Product_Qty) > 0 THEN 'AVAILABLE'
            ELSE 'CHECK'
        END as stock_status
        
    FROM Tr_Invoice_main_product p
    JOIN Tr_Invoice_Main i ON p.Tr_Inv_Main_Code = i.Tr_Inv_Main_Code
    LEFT JOIN ms_products m ON p.Product_Code = m.code
    
    WHERE i.Date_Inv_Main >= DATEADD(month, -6, GETDATE())
    
    GROUP BY p.Product_Code, m.product_name, m.category
)
SELECT TOP 50
    pss.Product_Code,
    pss.product_name,
    pss.category,
    pss.stock_status,
    pss.customers_sold_to,
    
    -- Coverage percentage
    ROUND((CAST(pss.customers_sold_to AS FLOAT) / acc.total_active_customers) * 100, 2) as coverage_pct,
    
    -- Potential market (active customers who haven't bought this)
    acc.total_active_customers - pss.customers_sold_to as potential_market,
    
    pss.avg_selling_price,
    pss.total_qty_sold
    
FROM ProductSalesStats pss
CROSS JOIN ActiveCustomerCount acc

WHERE 
    -- Low coverage
    (CAST(pss.customers_sold_to AS FLOAT) / acc.total_active_customers) < 0.05
    
    -- Has some sales (not completely zero)
    AND pss.customers_sold_to > 0
    
ORDER BY 
    -- Prioritize products with lowest coverage but some sales
    coverage_pct ASC, 
    pss.avg_selling_price DESC
```

**Actions:**
- Create Promotion
- Assign to Sales Team
- Schedule Demo
- Update Product Info

---

### 3.8 Sales Consistency Issues Widget

**Type**: Table Widget with Variance Chart  
**Purpose**: Identify salesperson with unstable/erratic performance  
**Threshold**: Coefficient of Variation >50%  
**Refresh**: Weekly

**Columns:**
| Column | Description | Format |
|--------|-------------|--------|
| Salesperson | Name | Text |
| Avg Monthly Sales | Last 6 months average | Currency |
| Std Deviation | Sales variance | Currency |
| Consistency Score | 100 - CV% | Score (0-100) |
| Trend (6M) | Mini chart/sparkline | Chart |
| Best Month | Highest sales month | Currency |
| Worst Month | Lowest sales month | Currency |
| Action | Quick actions | Buttons |

**SQL Logic:**
```sql
WITH MonthlySalesBySR AS (
    SELECT 
        CASE 
            WHEN CHARINDEX('-', p.inv_salescode) > 0 
            THEN SUBSTRING(p.inv_salescode, CHARINDEX('-', p.inv_salescode) + 1, LEN(p.inv_salescode))
            ELSE p.inv_salescode
        END as sales_code,
        
        FORMAT(h.invoice_date, 'yyyy-MM') as month,
        SUM(h.net_value) as total_sales
        
    FROM tgu_tr_invsales_pay_d p
    JOIN tgu_tr_invoice_h_import h ON p.invoice_number = h.invoice_number
    WHERE h.invoice_date >= DATEADD(month, -6, GETDATE())
    GROUP BY 
        CASE 
            WHEN CHARINDEX('-', p.inv_salescode) > 0 
            THEN SUBSTRING(p.inv_salescode, CHARINDEX('-', p.inv_salescode) + 1, LEN(p.inv_salescode))
            ELSE p.inv_salescode
        END,
        FORMAT(h.invoice_date, 'yyyy-MM')
),
SalesStats AS (
    SELECT 
        sales_code,
        
        AVG(total_sales) as avg_monthly_sales,
        STDEV(total_sales) as std_dev,
        MIN(total_sales) as worst_month,
        MAX(total_sales) as best_month,
        COUNT(*) as months_active,
        
        -- Coefficient of Variation (CV)
        CASE 
            WHEN AVG(total_sales) > 0 
            THEN (STDEV(total_sales) / AVG(total_sales)) * 100
            ELSE 0
        END as cv_percentage
        
    FROM MonthlySalesBySR
    GROUP BY sales_code
)
SELECT 
    ss.sales_code,
    COALESCE(s.name, ss.sales_code) as salesperson_name,
    ss.avg_monthly_sales,
    ss.std_dev,
    ss.worst_month,
    ss.best_month,
    ss.cv_percentage,
    
    -- Consistency score (inverse of CV)
    CASE 
        WHEN ss.cv_percentage > 100 THEN 0
        ELSE CAST(100 - ss.cv_percentage AS INT)
    END as consistency_score,
    
    -- Stability rating
    CASE 
        WHEN ss.cv_percentage < 20 THEN 'EXCELLENT'
        WHEN ss.cv_percentage < 35 THEN 'GOOD'
        WHEN ss.cv_percentage < 50 THEN 'FAIR'
        ELSE 'POOR'
    END as stability_rating
    
FROM SalesStats ss
LEFT JOIN lucia_ms_sales_representatives s ON ss.sales_code = s.code

WHERE 
    ss.months_active >= 4  -- At least 4 months of data
    AND ss.cv_percentage > 50  -- High variance
    
ORDER BY ss.cv_percentage DESC
```

**Actions:**
- Review Territory Assignments
- Analyze Performance Factors
- Schedule 1-on-1
- Adjust Targets

---

### 3.9 Customer Churn Risk Widget

**Type**: Table Widget with Risk Score  
**Purpose**: Predict customers at risk of leaving  
**Threshold**: Risk score >60  
**Refresh**: Daily

**Risk Score Factors:**
1. **Order Frequency Decline (30%)**: Fewer orders vs historical
2. **Order Value Decline (25%)**: Lower basket size
3. **Days Since Last Order (20%)**: Longer gaps
4. **Engagement Drop (15%)**: Fewer product categories bought
5. **Payment Issues (10%)**: Late payments, disputes

**Columns:**
| Column | Description | Format |
|--------|-------------|--------|
| Customer | Business name | Text |
| Risk Score | 0-100 | Badge (color-coded) |
| Risk Factors | Top contributing factors | Tags |
| Last Order | Date | Date |
| Order Frequency Drop | % decrease | Percentage |
| Recommended Action | AI suggestion | Text |
| Salesperson | Assigned | Text |
| Action | Quick actions | Buttons |

**SQL Logic:**
```sql
WITH CustomerHistory AS (
    SELECT 
        i.Ms_Costumer as customer_code,
        
        -- Last 30 days
        COUNT(DISTINCT CASE WHEN i.Date_Inv_Main >= DATEADD(day, -30, GETDATE()) THEN i.Tr_Inv_Main_Code END) as orders_30d,
        SUM(CASE WHEN i.Date_Inv_Main >= DATEADD(day, -30, GETDATE()) THEN i.Value_Inv_Main ELSE 0 END) as sales_30d,
        
        -- Previous 30 days (31-60)
        COUNT(DISTINCT CASE WHEN i.Date_Inv_Main BETWEEN DATEADD(day, -60, GETDATE()) AND DATEADD(day, -31, GETDATE()) THEN i.Tr_Inv_Main_Code END) as orders_prev_30d,
        SUM(CASE WHEN i.Date_Inv_Main BETWEEN DATEADD(day, -60, GETDATE()) AND DATEADD(day, -31, GETDATE()) THEN i.Value_Inv_Main ELSE 0 END) as sales_prev_30d,
        
        -- Historical average (61-180 days)
        AVG(CASE WHEN i.Date_Inv_Main BETWEEN DATEADD(day, -180, GETDATE()) AND DATEADD(day, -61, GETDATE()) THEN i.Value_Inv_Main END) as historical_avg_value,
        
        MAX(i.Date_Inv_Main) as last_order_date,
        
        DATEDIFF(day, MAX(i.Date_Inv_Main), GETDATE()) as days_since_last_order
        
    FROM Tr_Invoice_Main i
    WHERE i.Date_Inv_Main >= DATEADD(day, -180, GETDATE())
    GROUP BY i.Ms_Costumer
),
RiskCalculation AS (
    SELECT 
        ch.customer_code,
        r.business_name,
        r.city,
        
        ch.orders_30d,
        ch.orders_prev_30d,
        ch.last_order_date,
        ch.days_since_last_order,
        
        -- Order frequency score (0-30)
        CAST(
            CASE 
                WHEN ch.orders_prev_30d = 0 THEN 15
                WHEN ch.orders_30d = 0 AND ch.orders_prev_30d > 0 THEN 30
                WHEN ch.orders_30d < ch.orders_prev_30d * 0.5 THEN 25
                WHEN ch.orders_30d < ch.orders_prev_30d * 0.7 THEN 15
                ELSE 0
            END
        AS INT) as frequency_risk_score,
        
        -- Order value score (0-25)
        CAST(
            CASE 
                WHEN ch.sales_prev_30d = 0 THEN 12
                WHEN ch.sales_30d = 0 AND ch.sales_prev_30d > 0 THEN 25
                WHEN ch.sales_30d < ch.sales_prev_30d * 0.5 THEN 20
                WHEN ch.sales_30d < ch.sales_prev_30d * 0.7 THEN 10
                ELSE 0
            END
        AS INT) as value_risk_score,
        
        -- Recency score (0-20)
        CAST(
            CASE 
                WHEN ch.days_since_last_order > 45 THEN 20
                WHEN ch.days_since_last_order > 30 THEN 15
                WHEN ch.days_since_last_order > 21 THEN 10
                WHEN ch.days_since_last_order > 14 THEN 5
                ELSE 0
            END
        AS INT) as recency_risk_score,
        
        -- Get salesperson
        (SELECT TOP 1 
            CASE 
                WHEN CHARINDEX('-', p.inv_salescode) > 0 
                THEN SUBSTRING(p.inv_salescode, CHARINDEX('-', p.inv_salescode) + 1, LEN(p.inv_salescode))
                ELSE p.inv_salescode
            END
         FROM tgu_tr_invsales_pay_d p
         WHERE p.invoice_number IN (
             SELECT Invoice_Number FROM Tr_Invoice_Main WHERE Ms_Costumer = ch.customer_code
         )
         ORDER BY p.created_at DESC
        ) as sales_code
        
    FROM CustomerHistory ch
    LEFT JOIN tgu_ms_retailer r ON ch.customer_code = r.code
    
    WHERE ch.orders_prev_30d > 0  -- Had orders before
)
SELECT TOP 30
    rc.customer_code,
    rc.business_name,
    rc.city,
    rc.last_order_date,
    rc.days_since_last_order,
    
    -- Total risk score
    rc.frequency_risk_score + rc.value_risk_score + rc.recency_risk_score as total_risk_score,
    
    -- Risk level
    CASE 
        WHEN (rc.frequency_risk_score + rc.value_risk_score + rc.recency_risk_score) >= 60 THEN 'HIGH'
        WHEN (rc.frequency_risk_score + rc.value_risk_score + rc.recency_risk_score) >= 40 THEN 'MEDIUM'
        ELSE 'LOW'
    END as risk_level,
    
    -- Top risk factors
    CASE 
        WHEN rc.frequency_risk_score >= 20 THEN 'Order Frequency Drop'
        WHEN rc.value_risk_score >= 15 THEN 'Order Value Drop'
        WHEN rc.recency_risk_score >= 15 THEN 'Long Inactivity'
        ELSE 'Multiple Factors'
    END as primary_risk_factor,
    
    COALESCE(s.name, rc.sales_code) as salesperson_name
    
FROM RiskCalculation rc
LEFT JOIN lucia_ms_sales_representatives s ON rc.sales_code = s.code

WHERE 
    -- Only high and medium risk
    (rc.frequency_risk_score + rc.value_risk_score + rc.recency_risk_score) >= 40
    
ORDER BY 
    (rc.frequency_risk_score + rc.value_risk_score + rc.recency_risk_score) DESC
```

**Recommended Actions (AI-Generated):**
- **Order Frequency Drop**: "Schedule visit to understand needs"
- **Order Value Drop**: "Offer bundle discount to increase basket"
- **Long Inactivity**: "Immediate call required - customer may have switched"
- **Multiple Factors**: "High priority - assign senior sales for intervention"

---

## 4. Technical Implementation

### 4.1 Database Schema

#### 4.1.1 Insights Cache Table
```sql
CREATE TABLE sales_insights_cache (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    insight_type VARCHAR(50) NOT NULL,  -- 'declining_customers', 'underperforming_sales', etc.
    entity_code VARCHAR(50) NOT NULL,   -- customer_code or sales_code
    entity_name VARCHAR(200),
    severity VARCHAR(20),  -- 'CRITICAL', 'WARNING', 'INFO'
    metric_value DECIMAL(18,2),
    metadata NVARCHAR(MAX),  -- JSON with additional details
    created_at DATETIME2 DEFAULT GETDATE(),
    expires_at DATETIME2,
    is_resolved BIT DEFAULT 0,
    resolved_at DATETIME2,
    resolved_by VARCHAR(100),
    
    INDEX idx_type_severity (insight_type, severity, is_resolved),
    INDEX idx_entity (entity_code),
    INDEX idx_expires (expires_at)
)
```

#### 4.1.2 Insights Actions Log
```sql
CREATE TABLE insights_actions_log (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    insight_cache_id BIGINT FOREIGN KEY REFERENCES sales_insights_cache(id),
    action_type VARCHAR(50),  -- 'CALL', 'VISIT', 'EMAIL', 'WHATSAPP', 'RESOLVED'
    action_by VARCHAR(100),
    action_notes NVARCHAR(MAX),
    created_at DATETIME2 DEFAULT GETDATE(),
    
    INDEX idx_insight (insight_cache_id),
    INDEX idx_created (created_at)
)
```

### 4.2 Service Layer

#### app/Services/CriticalInsightsService.php
```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class CriticalInsightsService
{
    /**
     * Get all critical alerts summary
     */
    public function getAlertsSummary(): array
    {
        return Cache::remember('critical_insights:alerts_summary', 900, function () {
            $alerts = DB::table('sales_insights_cache')
                ->select('severity', DB::raw('COUNT(*) as count'))
                ->where('is_resolved', false)
                ->where('expires_at', '>', Carbon::now())
                ->groupBy('severity')
                ->get()
                ->keyBy('severity');
            
            $resolvedToday = DB::table('sales_insights_cache')
                ->where('is_resolved', true)
                ->whereDate('resolved_at', Carbon::today())
                ->count();
            
            return [
                'critical' => $alerts->get('CRITICAL')?->count ?? 0,
                'warning' => $alerts->get('WARNING')?->count ?? 0,
                'info' => $alerts->get('INFO')?->count ?? 0,
                'resolved_today' => $resolvedToday,
            ];
        });
    }
    
    /**
     * Get declining major customers
     */
    public function getDecliningMajorCustomers(
        string $startDate,
        string $endDate,
        int $limit = 20
    ): array {
        // Calculate previous period
        $currentPeriod = Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate));
        $prevStart = Carbon::parse($startDate)->subDays($currentPeriod)->format('Y-m-d');
        $prevEnd = Carbon::parse($startDate)->subDay()->format('Y-m-d');
        
        $sql = "
            WITH CustomerSales AS (
                SELECT 
                    i.Ms_Costumer as customer_code,
                    COALESCE(r.business_name, i.Ms_Costumer) as customer_name,
                    r.city,
                    
                    SUM(CASE 
                        WHEN i.Date_Inv_Main BETWEEN ? AND ? 
                        THEN i.Value_Inv_Main 
                        ELSE 0 
                    END) as prev_sales,
                    
                    SUM(CASE 
                        WHEN i.Date_Inv_Main BETWEEN ? AND ? 
                        THEN i.Value_Inv_Main 
                        ELSE 0 
                    END) as curr_sales,
                    
                    MAX(i.Date_Inv_Main) as last_order_date
                    
                FROM Tr_Invoice_Main i
                LEFT JOIN tgu_ms_retailer r ON i.Ms_Costumer = r.code
                WHERE i.Date_Inv_Main >= ?
                GROUP BY i.Ms_Costumer, r.business_name, r.city
            )
            SELECT TOP ?
                customer_code,
                customer_name,
                city,
                prev_sales,
                curr_sales,
                
                CASE 
                    WHEN prev_sales > 0 
                    THEN ROUND(((curr_sales - prev_sales) / prev_sales) * 100, 2)
                    ELSE 0
                END as decline_pct,
                
                DATEDIFF(day, last_order_date, GETDATE()) as days_since_last_order
                
            FROM CustomerSales
            
            WHERE prev_sales > 20000000
              AND curr_sales < prev_sales * 0.7
              
            ORDER BY (prev_sales - curr_sales) DESC
        ";
        
        $results = DB::connection('sqlsrv_tgu')->select($sql, [
            $prevStart, $prevEnd,
            $startDate, $endDate,
            $prevStart,
            $limit
        ]);
        
        return collect($results)->map(fn($row) => [
            'customer_code' => $row->customer_code,
            'customer_name' => $row->customer_name,
            'city' => $row->city,
            'prev_sales' => (float) $row->prev_sales,
            'curr_sales' => (float) $row->curr_sales,
            'decline_pct' => (float) $row->decline_pct,
            'days_since_last_order' => (int) $row->days_since_last_order,
        ])->toArray();
    }
    
    /**
     * Get underperforming salespersons
     */
    public function getUnderperformingSales(int $limit = 20): array
    {
        // Implementation similar to SQL above
        // Returns array of underperforming sales with metrics
    }
    
    /**
     * Get inactive major customers
     */
    public function getInactiveMajorCustomers(int $limit = 30): array
    {
        // Implementation
    }
    
    /**
     * Get credit utilization issues
     */
    public function getCreditUtilizationIssues(int $limit = 20): array
    {
        // Implementation
    }
    
    /**
     * Mark insight as resolved
     */
    public function resolveInsight(int $insightId, string $userId, ?string $notes = null): bool
    {
        DB::table('sales_insights_cache')
            ->where('id', $insightId)
            ->update([
                'is_resolved' => true,
                'resolved_at' => Carbon::now(),
                'resolved_by' => $userId,
            ]);
        
        if ($notes) {
            DB::table('insights_actions_log')->insert([
                'insight_cache_id' => $insightId,
                'action_type' => 'RESOLVED',
                'action_by' => $userId,
                'action_notes' => $notes,
                'created_at' => Carbon::now(),
            ]);
        }
        
        Cache::forget('critical_insights:alerts_summary');
        
        return true;
    }
    
    /**
     * Refresh all insights cache
     * Run this daily via scheduled job
     */
    public function refreshInsightsCache(): void
    {
        // Clear expired insights
        DB::table('sales_insights_cache')
            ->where('expires_at', '<', Carbon::now())
            ->where('is_resolved', false)
            ->delete();
        
        // Regenerate each insight type
        $this->cacheUnderperformingSales();
        $this->cacheInactiveCustomers();
        // ... other insight types
        
        Cache::forget('critical_insights:alerts_summary');
    }
    
    protected function cacheUnderperformingSales(): void
    {
        // Get data
        $underperforming = $this->getUnderperformingSales(50);
        
        // Store in cache table
        foreach ($underperforming as $item) {
            DB::table('sales_insights_cache')->updateOrInsert(
                [
                    'insight_type' => 'underperforming_sales',
                    'entity_code' => $item['sales_code'],
                ],
                [
                    'entity_name' => $item['name'],
                    'severity' => $item['current_sales'] < $item['team_avg'] * 0.5 ? 'CRITICAL' : 'WARNING',
                    'metric_value' => $item['current_sales'],
                    'metadata' => json_encode($item),
                    'expires_at' => Carbon::now()->addDay(),
                    'created_at' => Carbon::now(),
                ]
            );
        }
    }
}
```

### 4.3 Widgets

#### app/Filament/Sales/Widgets/CriticalAlertsSummaryWidget.php
```php
<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Services\CriticalInsightsService;

class CriticalAlertsSummaryWidget extends BaseWidget
{
    protected static ?int $sort = 0;  // Show first
    protected int|string|array $columnSpan = 'full';
    
    protected function getStats(): array
    {
        $service = app(CriticalInsightsService::class);
        $summary = $service->getAlertsSummary();
        
        return [
            Stat::make('🔴 Critical Alerts', $summary['critical'])
                ->description('Immediate action required')
                ->color('danger')
                ->url('/sales/insights?severity=critical'),
                
            Stat::make('🟡 Warning Alerts', $summary['warning'])
                ->description('Action needed in 7 days')
                ->color('warning')
                ->url('/sales/insights?severity=warning'),
                
            Stat::make('🔵 Info Alerts', $summary['info'])
                ->description('FYI / Opportunities')
                ->color('info')
                ->url('/sales/insights?severity=info'),
                
            Stat::make('✅ Resolved Today', $summary['resolved_today'])
                ->description('Issues closed today')
                ->color('success'),
        ];
    }
}
```

#### app/Filament/Sales/Widgets/DecliningCustomersWidget.php
```php
<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\Widget;
use App\Services\CriticalInsightsService;
use Livewire\Attributes\On;
use Carbon\Carbon;

class DecliningCustomersWidget extends Widget
{
    protected string $view = 'filament.sales.widgets.declining-customers-widget';
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 2;
    
    public ?string $filterStartDate = null;
    public ?string $filterEndDate = null;
    
    public function mount(): void
    {
        $this->filterEndDate = Carbon::now()->format('Y-m-d');
        $this->filterStartDate = Carbon::now()->subMonth()->format('Y-m-d');
    }
    
    #[On('dashboard-filter-updated')]
    public function onFilterUpdated(string $startDate, string $endDate): void
    {
        $this->filterStartDate = $startDate;
        $this->filterEndDate = $endDate;
        $this->dispatch('$refresh');
    }
    
    public function getDecliningCustomers(): array
    {
        $service = app(CriticalInsightsService::class);
        return $service->getDecliningMajorCustomers(
            $this->filterStartDate,
            $this->filterEndDate,
            20
        );
    }
}
```

### 4.4 Blade Views

#### resources/views/filament/sales/widgets/declining-customers-widget.blade.php
```blade
<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            🔻 Declining Major Customers
        </x-slot>
        
        <x-slot name="description">
            Top customers with significant sales drop vs previous period
        </x-slot>
        
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b">
                        <th class="text-left p-2">Customer</th>
                        <th class="text-left p-2">City</th>
                        <th class="text-right p-2">Prev Sales</th>
                        <th class="text-right p-2">Current Sales</th>
                        <th class="text-center p-2">Decline %</th>
                        <th class="text-center p-2">Days Inactive</th>
                        <th class="text-center p-2">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($this->getDecliningCustomers() as $customer)
                        <tr class="border-b hover:bg-gray-50 dark:hover:bg-gray-800">
                            <td class="p-2">
                                <div class="font-medium">{{ $customer['customer_name'] }}</div>
                                <div class="text-xs text-gray-500">{{ $customer['customer_code'] }}</div>
                            </td>
                            <td class="p-2">{{ $customer['city'] ?? '-' }}</td>
                            <td class="p-2 text-right">Rp {{ number_format($customer['prev_sales'], 0, ',', '.') }}</td>
                            <td class="p-2 text-right">Rp {{ number_format($customer['curr_sales'], 0, ',', '.') }}</td>
                            <td class="p-2 text-center">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                    {{ number_format(abs($customer['decline_pct']), 1) }}% ↓
                                </span>
                            </td>
                            <td class="p-2 text-center">
                                <span class="@if($customer['days_since_last_order'] > 30) text-red-600 font-bold @endif">
                                    {{ $customer['days_since_last_order'] }}
                                </span>
                            </td>
                            <td class="p-2 text-center">
                                <button class="text-blue-600 hover:text-blue-800 text-xs">
                                    View Detail
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
```

---

## 5. Implementation Plan

### Phase 1: Foundation (8 hours / 1 day)
- [ ] Create database migrations for insights cache tables
- [ ] Create `CriticalInsightsService` base class
- [ ] Implement alerts summary logic
- [ ] Create `CriticalAlertsSummaryWidget`
- [ ] Add Insights section to Sales Dashboard

### Phase 2: Customer Insights (12 hours / 1.5 days)
- [ ] Implement `getDecliningMajorCustomers()` method
- [ ] Create `DecliningCustomersWidget` + Blade view
- [ ] Implement `getInactiveMajorCustomers()` method
- [ ] Create `InactiveCustomersWidget` + Blade view
- [ ] Implement `getCreditUtilizationIssues()` method
- [ ] Create `CreditUtilizationWidget` + Blade view
- [ ] Implement `getCustomerChurnRisk()` method
- [ ] Create `ChurnRiskWidget` + Blade view

### Phase 3: Sales Performance Insights (10 hours / 1.25 days)
- [ ] Implement `getUnderperformingSales()` method
- [ ] Create `UnderperformingSalesWidget` + Blade view
- [ ] Implement `getSalesConsistencyIssues()` method
- [ ] Create `SalesConsistencyWidget` + Blade view

### Phase 4: Product & Territory Insights (8 hours / 1 day)
- [ ] Implement `getProductCoverageGaps()` method
- [ ] Create `ProductCoverageWidget` + Blade view
- [ ] Implement `getUntappedPotentialStores()` method
- [ ] Create `UntappedStoresWidget` + Blade view

### Phase 5: Actions & Automation (2 hours)
- [ ] Create insight resolution endpoints
- [ ] Add action logging (WhatsApp, Call, Visit)
- [ ] Create daily job to refresh insights cache
- [ ] Create notification system for new critical alerts
- [ ] Email digest for managers (weekly summary)

---

## 6. UI/UX Design

### 6.1 Dashboard Layout

```
┌─────────────────────────────────────────────────────────┐
│  Sales Dashboard                            [Filter]     │
├─────────────────────────────────────────────────────────┤
│                                                           │
│  Tab: Overview | Insights | Salesperson | NOO | ...     │
│                                                           │
├─────────────────────────────────────────────────────────┤
│  INSIGHTS TAB                                             │
├─────────────────────────────────────────────────────────┤
│                                                           │
│  ┌──────┬──────┬──────┬──────┐                          │
│  │ 🔴   │ 🟡   │ 🔵   │ ✅   │  Critical Alerts Summary  │
│  │ 15   │ 23   │ 8    │ 12   │                           │
│  └──────┴──────┴──────┴──────┘                          │
│                                                           │
│  ┌───────────────────────────────────────────────┐      │
│  │ 🔻 Declining Major Customers                  │      │
│  ├───────────────────────────────────────────────┤      │
│  │ [Table with 20 customers...]                  │      │
│  └───────────────────────────────────────────────┘      │
│                                                           │
│  ┌────────────┬────────────┐                             │
│  │ 📉 Under-  │ ⏸️ Inactive │                            │
│  │ performing │ Major       │                             │
│  │ Sales      │ Customers   │                             │
│  └────────────┴────────────┘                             │
│                                                           │
│  ┌────────────┬────────────┐                             │
│  │ 💳 Credit  │ 🎯 Untapped│                            │
│  │ Utilization│ Potential   │                             │
│  │ Issues     │ Stores      │                             │
│  └────────────┴────────────┘                             │
│                                                           │
│  ┌───────────────────────────────────────────────┐      │
│  │ 📦 Product Coverage Gaps                      │      │
│  ├───────────────────────────────────────────────┤      │
│  │ [Table with products...]                      │      │
│  └───────────────────────────────────────────────┘      │
│                                                           │
└─────────────────────────────────────────────────────────┘
```

### 6.2 Color Coding & Badges

**Severity Colors:**
- 🔴 Critical: `bg-red-100 text-red-800` (dark: `bg-red-900 text-red-200`)
- 🟡 Warning: `bg-yellow-100 text-yellow-800`
- 🔵 Info: `bg-blue-100 text-blue-800`
- ✅ Success/Resolved: `bg-green-100 text-green-800`

**Trend Indicators:**
- ↑ Improving: Green
- ↓ Declining: Red
- → Stable: Gray

---

## 7. Performance Considerations

### 7.1 Caching Strategy
- **Layer 1**: Redis cache (15-minute TTL)
- **Layer 2**: `sales_insights_cache` table (24-hour expiry)
- **Layer 3**: Direct SQL query (fallback)

### 7.2 Background Jobs
- **Daily** (02:00): Refresh all insights cache
- **Hourly**: Update alerts summary count
- **Weekly**: Email digest to managers

### 7.3 Query Optimization
- All insight queries use indexes on:
  - `Tr_Invoice_Main.Date_Inv_Main`
  - `Tr_Invoice_Main.Ms_Costumer`
  - `tgu_tr_invsales_pay_d.invoice_number`
  - `lucia_ms_sales_representatives.code`

---

## 8. Success Metrics

### 8.1 Technical Metrics
- Insights load time <2 seconds
- Cache hit rate >85%
- Daily job completion <10 minutes

### 8.2 Business Metrics
- **Proactive Actions**: Track how many insights get resolved within 7 days
- **Revenue Recovery**: Track revenue recovered from declining customers
- **Customer Retention**: Measure churn rate reduction
- **Sales Productivity**: Time saved on manual analysis

### 8.3 User Adoption
- Daily active users of Insights tab
- Actions taken per insight
- Manager satisfaction score

---

## 9. Future Enhancements

### 9.1 AI/ML Features
- **Predictive Churn Model**: Machine learning to predict churn probability
- **Recommended Actions**: AI-generated next best action
- **Sentiment Analysis**: Analyze customer feedback/complaints
- **Anomaly Detection**: Auto-detect unusual patterns

### 9.2 Automation
- **Auto-assign Tasks**: Auto-create follow-up tasks in CRM
- **Smart Routing**: Auto-route insights to right salesperson
- **WhatsApp Integration**: Send alerts via WhatsApp Business API
- **Email Campaigns**: Auto-trigger win-back campaigns

### 9.3 Advanced Analytics
- **Territory Heatmap**: Visual map of opportunities
- **Customer Lifetime Value**: Predict CLV for prioritization
- **Product Recommendation Engine**: Suggest products to cross-sell
- **Competitive Intelligence**: Track competitor activity impact

---

## 10. Estimated Effort Summary

| Phase | Tasks | Hours | Days |
|-------|-------|-------|------|
| Phase 1: Foundation | Setup + Summary Widget | 8 | 1.0 |
| Phase 2: Customer Insights | 4 widgets (Declining, Inactive, Credit, Churn) | 12 | 1.5 |
| Phase 3: Sales Insights | 2 widgets (Underperforming, Consistency) | 10 | 1.25 |
| Phase 4: Product/Territory | 2 widgets (Coverage, Untapped) | 8 | 1.0 |
| Phase 5: Actions & Automation | Jobs, Logging, Notifications | 2 | 0.25 |
| **TOTAL** | | **40** | **5.0** |

---

## 11. Dependencies

### 11.1 Required
- Sales Dashboard Core (Phases 1-17) - MUST BE COMPLETED FIRST
- Universal date filter system
- Access to all data tables:
  - `Tr_Invoice_Main`
  - `tgu_tr_invoice_h_import`
  - `tgu_tr_invsales_pay_d`
  - `tgu_ms_retailer`
  - `lucia_ms_sales_representatives`
  - `pjp_assignments`

### 11.2 Optional
- Customer credit limits (for Credit Utilization widget)
- AR balances table (for Churn Risk calculation)
- PJP visit logs (for Untapped Stores scoring)
- Stock availability data (for Product Coverage gaps)

---

## 12. Risk Analysis

### 12.1 Technical Risks
| Risk | Impact | Mitigation |
|------|--------|------------|
| Slow query performance | High | Implement aggressive caching, daily pre-computation |
| Data inconsistency | Medium | Use transactions, validate data before caching |
| Cache staleness | Low | Clear cache on relevant data updates, show "as of" timestamp |

### 12.2 Business Risks
| Risk | Impact | Mitigation |
|------|--------|------------|
| Alert fatigue (too many alerts) | High | Strict thresholds, allow users to snooze/dismiss |
| False positives | Medium | Fine-tune thresholds based on feedback |
| Lack of action on insights | High | Track resolution rate, send escalation emails |

---

## 13. Testing Plan

### 13.1 Unit Tests
- Test each service method with mock data
- Verify alert severity calculations
- Test cache invalidation logic

### 13.2 Integration Tests
- Test full widget render with real data
- Verify filter integration
- Test action logging

### 13.3 UAT Scenarios
1. Sales Manager sees declining customer and takes action
2. Salesperson receives notification about underperformance
3. Credit customer utilization alert triggers follow-up
4. Product manager sees coverage gaps and creates promo

---

## 14. Documentation

### 14.1 User Documentation
- **User Guide**: "How to Use Critical Insights"
- **Action Playbook**: What to do for each insight type
- **FAQ**: Common questions about alerts

### 14.2 Technical Documentation
- API documentation for `CriticalInsightsService`
- Database schema documentation
- Caching strategy documentation
- Background job documentation

---

## End of Document

**Next Steps:**
1. Review and approve this planning document
2. Prioritize widget implementation order
3. Assign development tasks
4. Schedule UAT sessions with sales team
5. Plan rollout strategy (phased vs. big bang)
