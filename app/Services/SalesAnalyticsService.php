<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class SalesAnalyticsService
{
    protected string $connection = 'sqlsrv_tgu';
    protected int $cacheTtl = 300; // 5 minutes

    /**
     * Get overall sales summary
     */
    public function getSalesSummary(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $startDate = $startDate ?? now()->subMonths(12)->startOfMonth();
        $endDate = $endDate ?? now();

        $cacheKey = "sales_summary_{$startDate->format('Ymd')}_{$endDate->format('Ymd')}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($startDate, $endDate) {
            $result = DB::connection($this->connection)->selectOne("
                SELECT 
                    COUNT(DISTINCT h.so_number) as total_orders,
                    COUNT(DISTINCT d.order_outlet_code) as total_customers,
                    SUM(p.order_total_value_after_disc_ppn) as total_sales,
                    AVG(p.order_total_value_after_disc_ppn) as avg_order_value,
                    SUM(p.order_qty_pcs) as total_qty
                FROM TGU_tr_ordertake_sales_h h
                JOIN TGU_tr_ordertake_sales_d d ON h.order_code_h = d.order_code_h
                JOIN TGU_tr_ordertake_prod_d p ON d.order_code_d = p.order_code_d
                WHERE h.so_date BETWEEN ? AND ?
            ", [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);

            return [
                'total_orders' => (int) ($result->total_orders ?? 0),
                'total_customers' => (int) ($result->total_customers ?? 0),
                'total_sales' => (float) ($result->total_sales ?? 0),
                'avg_order_value' => (float) ($result->avg_order_value ?? 0),
                'total_qty' => (int) ($result->total_qty ?? 0),
            ];
        });
    }

    /**
     * Get monthly sales trend
     */
    public function getMonthlySalesTrend(int $months = 12): array
    {
        $cacheKey = "sales_trend_monthly_{$months}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($months) {
            $data = DB::connection($this->connection)->select("
                SELECT 
                    FORMAT(h.so_date, 'yyyy-MM') as month,
                    COUNT(DISTINCT h.so_number) as order_count,
                    COUNT(DISTINCT d.order_outlet_code) as customer_count,
                    SUM(p.order_total_value_after_disc_ppn) as total_sales,
                    SUM(p.order_qty_pcs) as total_qty
                FROM TGU_tr_ordertake_sales_h h
                JOIN TGU_tr_ordertake_sales_d d ON h.order_code_h = d.order_code_h
                JOIN TGU_tr_ordertake_prod_d p ON d.order_code_d = p.order_code_d
                WHERE h.so_date >= DATEADD(month, -?, GETDATE())
                GROUP BY FORMAT(h.so_date, 'yyyy-MM')
                ORDER BY FORMAT(h.so_date, 'yyyy-MM')
            ", [$months]);

            return collect($data)->map(fn ($row) => [
                'month' => $row->month,
                'order_count' => (int) $row->order_count,
                'customer_count' => (int) $row->customer_count,
                'total_sales' => (float) $row->total_sales,
                'total_qty' => (int) $row->total_qty,
            ])->toArray();
        });
    }

    /**
     * Get daily sales trend for current month
     */
    public function getDailySalesTrend(int $days = 30): array
    {
        $cacheKey = "sales_trend_daily_{$days}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($days) {
            $data = DB::connection($this->connection)->select("
                SELECT 
                    CAST(h.so_date AS DATE) as date,
                    COUNT(DISTINCT h.so_number) as order_count,
                    SUM(p.order_total_value_after_disc_ppn) as total_sales
                FROM TGU_tr_ordertake_sales_h h
                JOIN TGU_tr_ordertake_sales_d d ON h.order_code_h = d.order_code_h
                JOIN TGU_tr_ordertake_prod_d p ON d.order_code_d = p.order_code_d
                WHERE h.so_date >= DATEADD(day, -?, GETDATE())
                GROUP BY CAST(h.so_date AS DATE)
                ORDER BY CAST(h.so_date AS DATE)
            ", [$days]);

            return collect($data)->map(fn ($row) => [
                'date' => $row->date,
                'order_count' => (int) $row->order_count,
                'total_sales' => (float) $row->total_sales,
            ])->toArray();
        });
    }

    /**
     * Get top customers by sales
     */
    public function getTopCustomers(int $limit = 10, int $days = 90): array
    {
        $cacheKey = "top_customers_{$limit}_{$days}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($limit, $days) {
            $data = DB::connection($this->connection)->select("
                SELECT TOP (?)
                    d.order_outlet_code as customer_code,
                    r.business_name as customer_name,
                    r.city,
                    COUNT(DISTINCT h.so_number) as order_count,
                    SUM(p.order_total_value_after_disc_ppn) as total_sales,
                    SUM(p.order_qty_pcs) as total_qty,
                    MAX(h.so_date) as last_order_date
                FROM TGU_tr_ordertake_sales_h h
                JOIN TGU_tr_ordertake_sales_d d ON h.order_code_h = d.order_code_h
                JOIN TGU_tr_ordertake_prod_d p ON d.order_code_d = p.order_code_d
                LEFT JOIN tgu_ms_retailer r ON d.order_outlet_code = r.code
                WHERE h.so_date >= DATEADD(day, -?, GETDATE())
                GROUP BY d.order_outlet_code, r.business_name, r.city
                ORDER BY SUM(p.order_total_value_after_disc_ppn) DESC
            ", [$limit, $days]);

            return collect($data)->map(fn ($row) => [
                'customer_code' => $row->customer_code,
                'customer_name' => $row->customer_name,
                'city' => $row->city,
                'order_count' => (int) $row->order_count,
                'total_sales' => (float) $row->total_sales,
                'total_qty' => (int) $row->total_qty,
                'last_order_date' => $row->last_order_date,
            ])->toArray();
        });
    }

    /**
     * Get top products by sales
     */
    public function getTopProducts(int $limit = 10, int $days = 90): array
    {
        $cacheKey = "top_products_{$limit}_{$days}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($limit, $days) {
            $data = DB::connection($this->connection)->select("
                SELECT TOP (?)
                    p.order_prod_code as product_code,
                    p.order_ms_prod as product_name,
                    COUNT(DISTINCT h.so_number) as order_count,
                    SUM(p.order_qty_pcs) as total_qty,
                    SUM(p.order_total_value_after_disc_ppn) as total_sales,
                    AVG(p.order_price) as avg_price
                FROM TGU_tr_ordertake_sales_h h
                JOIN TGU_tr_ordertake_sales_d d ON h.order_code_h = d.order_code_h
                JOIN TGU_tr_ordertake_prod_d p ON d.order_code_d = p.order_code_d
                WHERE h.so_date >= DATEADD(day, -?, GETDATE())
                GROUP BY p.order_prod_code, p.order_ms_prod
                ORDER BY SUM(p.order_total_value_after_disc_ppn) DESC
            ", [$limit, $days]);

            return collect($data)->map(fn ($row) => [
                'product_code' => $row->product_code,
                'product_name' => $row->product_name,
                'order_count' => (int) $row->order_count,
                'total_qty' => (int) $row->total_qty,
                'total_sales' => (float) $row->total_sales,
                'avg_price' => (float) $row->avg_price,
            ])->toArray();
        });
    }

    /**
     * Get sales by region/city
     */
    public function getSalesByCity(int $limit = 10, int $days = 90): array
    {
        $cacheKey = "sales_by_city_{$limit}_{$days}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($limit, $days) {
            $data = DB::connection($this->connection)->select("
                SELECT TOP (?)
                    ISNULL(r.city, 'Unknown') as city,
                    COUNT(DISTINCT d.order_outlet_code) as customer_count,
                    COUNT(DISTINCT h.so_number) as order_count,
                    SUM(p.order_total_value_after_disc_ppn) as total_sales
                FROM TGU_tr_ordertake_sales_h h
                JOIN TGU_tr_ordertake_sales_d d ON h.order_code_h = d.order_code_h
                JOIN TGU_tr_ordertake_prod_d p ON d.order_code_d = p.order_code_d
                LEFT JOIN tgu_ms_retailer r ON d.order_outlet_code = r.code
                WHERE h.so_date >= DATEADD(day, -?, GETDATE())
                GROUP BY r.city
                ORDER BY SUM(p.order_total_value_after_disc_ppn) DESC
            ", [$limit, $days]);

            return collect($data)->map(fn ($row) => [
                'city' => $row->city,
                'customer_count' => (int) $row->customer_count,
                'order_count' => (int) $row->order_count,
                'total_sales' => (float) $row->total_sales,
            ])->toArray();
        });
    }

    /**
     * Get sales by salesperson
     */
    public function getSalesBySalesperson(int $limit = 10, int $days = 90): array
    {
        $cacheKey = "sales_by_salesperson_{$limit}_{$days}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($limit, $days) {
            $data = DB::connection($this->connection)->select("
                SELECT TOP (?)
                    d.order_sales_code as sales_code,
                    d.order_sales_name as sales_name,
                    COUNT(DISTINCT d.order_outlet_code) as customer_count,
                    COUNT(DISTINCT h.so_number) as order_count,
                    SUM(p.order_total_value_after_disc_ppn) as total_sales
                FROM TGU_tr_ordertake_sales_h h
                JOIN TGU_tr_ordertake_sales_d d ON h.order_code_h = d.order_code_h
                JOIN TGU_tr_ordertake_prod_d p ON d.order_code_d = p.order_code_d
                WHERE h.so_date >= DATEADD(day, -?, GETDATE())
                    AND d.order_sales_code IS NOT NULL
                    AND d.order_sales_code != ''
                GROUP BY d.order_sales_code, d.order_sales_name
                ORDER BY SUM(p.order_total_value_after_disc_ppn) DESC
            ", [$limit, $days]);

            return collect($data)->map(fn ($row) => [
                'sales_code' => $row->sales_code,
                'sales_name' => $row->sales_name,
                'customer_count' => (int) $row->customer_count,
                'order_count' => (int) $row->order_count,
                'total_sales' => (float) $row->total_sales,
            ])->toArray();
        });
    }

    /**
     * Get customer segmentation (RFM-like)
     */
    public function getCustomerSegmentation(): array
    {
        $cacheKey = "customer_segmentation";

        return Cache::remember($cacheKey, $this->cacheTtl, function () {
            // Active: ordered in last 30 days
            $active = DB::connection($this->connection)->selectOne("
                SELECT COUNT(DISTINCT d.order_retailer_code) as count
                FROM TGU_tr_ordertake_sales_d d
                JOIN TGU_tr_ordertake_sales_h h ON d.order_code_h = h.order_code_h
                WHERE h.so_date >= DATEADD(day, -30, GETDATE())
            ");

            // New: first order in last 30 days
            $new = DB::connection($this->connection)->selectOne("
                SELECT COUNT(*) as count FROM (
                    SELECT d.order_retailer_code
                    FROM TGU_tr_ordertake_sales_d d
                    JOIN TGU_tr_ordertake_sales_h h ON d.order_code_h = h.order_code_h
                    GROUP BY d.order_retailer_code
                    HAVING MIN(h.so_date) >= DATEADD(day, -30, GETDATE())
                ) t
            ");

            // At Risk: no order in 31-90 days
            $atRisk = DB::connection($this->connection)->selectOne("
                SELECT COUNT(DISTINCT d.order_retailer_code) as count
                FROM TGU_tr_ordertake_sales_d d
                JOIN TGU_tr_ordertake_sales_h h ON d.order_code_h = h.order_code_h
                WHERE d.order_retailer_code NOT IN (
                    SELECT DISTINCT d2.order_retailer_code
                    FROM TGU_tr_ordertake_sales_d d2
                    JOIN TGU_tr_ordertake_sales_h h2 ON d2.order_code_h = h2.order_code_h
                    WHERE h2.so_date >= DATEADD(day, -30, GETDATE())
                )
                AND h.so_date >= DATEADD(day, -90, GETDATE())
            ");

            // Dormant: no order in 90+ days
            $dormant = DB::connection($this->connection)->selectOne("
                SELECT COUNT(DISTINCT d.order_retailer_code) as count
                FROM TGU_tr_ordertake_sales_d d
                JOIN TGU_tr_ordertake_sales_h h ON d.order_code_h = h.order_code_h
                WHERE d.order_retailer_code NOT IN (
                    SELECT DISTINCT d2.order_retailer_code
                    FROM TGU_tr_ordertake_sales_d d2
                    JOIN TGU_tr_ordertake_sales_h h2 ON d2.order_code_h = h2.order_code_h
                    WHERE h2.so_date >= DATEADD(day, -90, GETDATE())
                )
            ");

            return [
                'active' => (int) ($active->count ?? 0),
                'new' => (int) ($new->count ?? 0),
                'at_risk' => (int) ($atRisk->count ?? 0),
                'dormant' => (int) ($dormant->count ?? 0),
            ];
        });
    }

    /**
     * Get payment aging (AR)
     */
    public function getPaymentAging(): array
    {
        $cacheKey = "payment_aging";

        return Cache::remember($cacheKey, $this->cacheTtl, function () {
            $result = DB::connection($this->connection)->selectOne("
                SELECT 
                    SUM(CASE WHEN DATEDIFF(day, inv_invoice_date, GETDATE()) <= 30 
                        THEN ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) ELSE 0 END) as current_0_30,
                    SUM(CASE WHEN DATEDIFF(day, inv_invoice_date, GETDATE()) > 30 AND DATEDIFF(day, inv_invoice_date, GETDATE()) <= 60 
                        THEN ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) ELSE 0 END) as days_31_60,
                    SUM(CASE WHEN DATEDIFF(day, inv_invoice_date, GETDATE()) > 60 AND DATEDIFF(day, inv_invoice_date, GETDATE()) <= 90 
                        THEN ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) ELSE 0 END) as days_61_90,
                    SUM(CASE WHEN DATEDIFF(day, inv_invoice_date, GETDATE()) > 90 AND DATEDIFF(day, inv_invoice_date, GETDATE()) <= 120 
                        THEN ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) ELSE 0 END) as days_91_120,
                    SUM(CASE WHEN DATEDIFF(day, inv_invoice_date, GETDATE()) > 120 
                        THEN ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0) ELSE 0 END) as days_over_120
                FROM tgu_tr_invoice_d
                WHERE inv_statuspay = '01'
            ");

            return [
                'current_0_30' => (float) ($result->current_0_30 ?? 0),
                'days_31_60' => (float) ($result->days_31_60 ?? 0),
                'days_61_90' => (float) ($result->days_61_90 ?? 0),
                'days_91_120' => (float) ($result->days_91_120 ?? 0),
                'days_over_120' => (float) ($result->days_over_120 ?? 0),
            ];
        });
    }

    /**
     * Compare periods (YoY, MoM)
     */
    public function getPeriodComparison(string $period = 'month'): array
    {
        $cacheKey = "period_comparison_{$period}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($period) {
            if ($period === 'month') {
                $currentStart = now()->startOfMonth();
                $currentEnd = now();
                $previousStart = now()->subMonth()->startOfMonth();
                $previousEnd = now()->subMonth()->endOfMonth();
            } else {
                $currentStart = now()->startOfYear();
                $currentEnd = now();
                $previousStart = now()->subYear()->startOfYear();
                $previousEnd = now()->subYear()->endOfYear();
            }

            $current = DB::connection($this->connection)->selectOne("
                SELECT 
                    COUNT(DISTINCT h.so_number) as orders,
                    SUM(p.order_total_value_after_disc_ppn) as sales
                FROM TGU_tr_ordertake_sales_h h
                JOIN TGU_tr_ordertake_sales_d d ON h.order_code_h = d.order_code_h
                JOIN TGU_tr_ordertake_prod_d p ON d.order_code_d = p.order_code_d
                WHERE h.so_date BETWEEN ? AND ?
            ", [$currentStart->format('Y-m-d'), $currentEnd->format('Y-m-d')]);

            $previous = DB::connection($this->connection)->selectOne("
                SELECT 
                    COUNT(DISTINCT h.so_number) as orders,
                    SUM(p.order_total_value_after_disc_ppn) as sales
                FROM TGU_tr_ordertake_sales_h h
                JOIN TGU_tr_ordertake_sales_d d ON h.order_code_h = d.order_code_h
                JOIN TGU_tr_ordertake_prod_d p ON d.order_code_d = p.order_code_d
                WHERE h.so_date BETWEEN ? AND ?
            ", [$previousStart->format('Y-m-d'), $previousEnd->format('Y-m-d')]);

            $currentSales = (float) ($current->sales ?? 0);
            $previousSales = (float) ($previous->sales ?? 0);
            $currentOrders = (int) ($current->orders ?? 0);
            $previousOrders = (int) ($previous->orders ?? 0);

            $salesGrowth = $previousSales > 0 ? (($currentSales - $previousSales) / $previousSales) * 100 : 0;
            $ordersGrowth = $previousOrders > 0 ? (($currentOrders - $previousOrders) / $previousOrders) * 100 : 0;

            return [
                'current' => [
                    'sales' => $currentSales,
                    'orders' => $currentOrders,
                    'period' => $currentStart->format('M Y') . ' - ' . $currentEnd->format('M Y'),
                ],
                'previous' => [
                    'sales' => $previousSales,
                    'orders' => $previousOrders,
                    'period' => $previousStart->format('M Y') . ' - ' . $previousEnd->format('M Y'),
                ],
                'growth' => [
                    'sales' => round($salesGrowth, 1),
                    'orders' => round($ordersGrowth, 1),
                ],
            ];
        });
    }

    /**
     * Clear all analytics cache
     */
    public function clearCache(): void
    {
        Cache::forget('sales_summary_*');
        Cache::forget('sales_trend_*');
        Cache::forget('top_customers_*');
        Cache::forget('top_products_*');
        Cache::forget('sales_by_city_*');
        Cache::forget('sales_by_salesperson_*');
        Cache::forget('customer_segmentation');
        Cache::forget('payment_aging');
        Cache::forget('period_comparison_*');
    }
}

