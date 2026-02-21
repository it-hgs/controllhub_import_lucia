<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

/**
 * Sales Dashboard Service
 * 
 * Key Tables (SQL Server - sqlsrv_tgu):
 * - Salesperson: lucia_ms_sales_representatives (code, name, area_code)
 * - Invoice Header: Tr_Invoice_Main (Tr_Inv_Main_Code, Date_Inv_Main, Value_Inv_Main, Ms_Costumer)
 * - Invoice Products: Tr_Invoice_main_product (Tr_Inv_Main_Code, Ms_SKU, Inv_Value, Qty_in)
 * - Invoice Import (Lucia): tgu_tr_invoice_h_import (invoice_number, invoice_date, net_value, sales_representative_code)
 * - SKU Master: tgu_ms_product_Business (SKU_Business, SKU_description)
 * - Customer: tgu_ms_retailer (code, business_name, city)
 * - Payment: tgu_tr_invsales_pay_h, tgu_tr_invsales_pay_d (inv_type, inv_value, inv_salescode)
 * - AR/Outstanding: tgu_tr_invoice_h (inv_totalsisa, inv_retailer_code)
 */
class SalesDashboardService
{
    protected string $connection = 'sqlsrv_tgu';
    protected int $cacheTtl = 300; // 5 minutes

    /**
     * Get payment summary by type (Cash, Giro, etc)
     */
    public function getPaymentByType(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $startDate = $startDate ?? now()->startOfMonth();
        $endDate = $endDate ?? now();

        $cacheKey = "payment_by_type_{$startDate->format('Ymd')}_{$endDate->format('Ymd')}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($startDate, $endDate) {
            $data = DB::connection($this->connection)->select("
                SELECT 
                    inv_type,
                    COUNT(*) as count,
                    SUM(ISNULL(inv_value, 0)) as total_cash,
                    SUM(ISNULL(inv_value_giro, 0)) as total_giro,
                    SUM(ISNULL(inv_value, 0) + ISNULL(inv_value_giro, 0)) as total_value
                FROM tgu_tr_invsales_pay_d
                WHERE inv_invoice_date BETWEEN ? AND ?
                GROUP BY inv_type
            ", [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);

            return collect($data)->map(fn ($row) => [
                'type' => $row->inv_type ?? 'Unknown',
                'count' => (int) $row->count,
                'total_cash' => (float) $row->total_cash,
                'total_giro' => (float) $row->total_giro,
                'total_value' => (float) $row->total_value,
            ])->toArray();
        });
    }

    /**
     * Get Credit vs Cash ratio from payment data (inv_type)
     * Note: Uses all data since payment dates may be in past
     */
    public function getCreditCashRatio(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $cacheKey = "credit_cash_ratio_all";

        return Cache::remember($cacheKey, $this->cacheTtl, function () {
            // From tgu_tr_invsales_pay_d - get breakdown by inv_type (ALL DATA)
            $data = DB::connection($this->connection)->select("
                SELECT 
                    ISNULL(inv_type, 'Unknown') as payment_type,
                    COUNT(*) as count,
                    SUM(ISNULL(inv_value, 0) + ISNULL(inv_value_giro, 0)) as total_value
                FROM tgu_tr_invsales_pay_d
                GROUP BY inv_type
                ORDER BY COUNT(*) DESC
            ");

            $result = [
                'types' => [],
                'total_count' => 0,
                'total_value' => 0,
            ];

            foreach ($data as $row) {
                $result['types'][] = [
                    'type' => $row->payment_type,
                    'count' => (int) $row->count,
                    'value' => (float) $row->total_value,
                ];
                $result['total_count'] += (int) $row->count;
                $result['total_value'] += (float) $row->total_value;
            }

            // Calculate percentages
            foreach ($result['types'] as &$type) {
                $type['percentage'] = $result['total_count'] > 0 
                    ? round(($type['count'] / $result['total_count']) * 100, 1) 
                    : 0;
            }

            return $result;
        });
    }

    /**
     * Get AR Aging breakdown
     */
    public function getArAging(): array
    {
        $cacheKey = "ar_aging_" . now()->format('Ymd');

        return Cache::remember($cacheKey, $this->cacheTtl, function () {
            $data = DB::connection($this->connection)->select("
                SELECT 
                    aging_bucket,
                    COUNT(*) as invoice_count,
                    SUM(ar_value) as ar_value
                FROM (
                    SELECT 
                        inv_totalsisa as ar_value,
                        CASE 
                            WHEN DATEDIFF(day, rec_datecreated, GETDATE()) <= 0 THEN 'Current'
                            WHEN DATEDIFF(day, rec_datecreated, GETDATE()) BETWEEN 1 AND 30 THEN '1-30 Days'
                            WHEN DATEDIFF(day, rec_datecreated, GETDATE()) BETWEEN 31 AND 60 THEN '31-60 Days'
                            WHEN DATEDIFF(day, rec_datecreated, GETDATE()) BETWEEN 61 AND 90 THEN '61-90 Days'
                            ELSE '>90 Days'
                        END as aging_bucket,
                        CASE 
                            WHEN DATEDIFF(day, rec_datecreated, GETDATE()) <= 0 THEN 1
                            WHEN DATEDIFF(day, rec_datecreated, GETDATE()) BETWEEN 1 AND 30 THEN 2
                            WHEN DATEDIFF(day, rec_datecreated, GETDATE()) BETWEEN 31 AND 60 THEN 3
                            WHEN DATEDIFF(day, rec_datecreated, GETDATE()) BETWEEN 61 AND 90 THEN 4
                            ELSE 5
                        END as sort_order
                    FROM tgu_tr_invoice_h
                    WHERE inv_totalsisa > 0
                ) sub
                GROUP BY aging_bucket, sort_order
                ORDER BY sort_order
            ");

            $buckets = [
                'Current' => ['count' => 0, 'value' => 0],
                '1-30 Days' => ['count' => 0, 'value' => 0],
                '31-60 Days' => ['count' => 0, 'value' => 0],
                '61-90 Days' => ['count' => 0, 'value' => 0],
                '>90 Days' => ['count' => 0, 'value' => 0],
            ];

            foreach ($data as $row) {
                if (isset($buckets[$row->aging_bucket])) {
                    $buckets[$row->aging_bucket] = [
                        'count' => (int) $row->invoice_count,
                        'value' => (float) $row->ar_value,
                    ];
                }
            }

            $totalAr = array_sum(array_column($buckets, 'value'));

            return [
                'buckets' => $buckets,
                'total_ar' => $totalAr,
            ];
        });
    }

    /**
     * Get payment collection summary
     */
    public function getPaymentCollection(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $startDate = $startDate ?? now()->startOfMonth();
        $endDate = $endDate ?? now();

        $cacheKey = "payment_collection_{$startDate->format('Ymd')}_{$endDate->format('Ymd')}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($startDate, $endDate) {
            $result = DB::connection($this->connection)->selectOne("
                SELECT 
                    COUNT(DISTINCT inv_code) as invoice_count,
                    COUNT(DISTINCT inv_retailer_code) as customer_count,
                    COUNT(DISTINCT inv_salescode) as sales_count,
                    SUM(ISNULL(inv_value, 0)) as total_cash,
                    SUM(ISNULL(inv_value_giro, 0)) as total_giro,
                    SUM(ISNULL(inv_value, 0) + ISNULL(inv_value_giro, 0)) as total_collected
                FROM tgu_tr_invsales_pay_d
                WHERE inv_invoice_date BETWEEN ? AND ?
            ", [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);

            return [
                'invoice_count' => (int) ($result->invoice_count ?? 0),
                'customer_count' => (int) ($result->customer_count ?? 0),
                'sales_count' => (int) ($result->sales_count ?? 0),
                'total_cash' => (float) ($result->total_cash ?? 0),
                'total_giro' => (float) ($result->total_giro ?? 0),
                'total_collected' => (float) ($result->total_collected ?? 0),
            ];
        });
    }

    /**
     * Get payment by salesperson
     */
    public function getPaymentBySalesperson(?Carbon $startDate = null, ?Carbon $endDate = null, int $limit = 10): array
    {
        $startDate = $startDate ?? now()->startOfMonth();
        $endDate = $endDate ?? now();

        $cacheKey = "payment_by_sales_{$startDate->format('Ymd')}_{$endDate->format('Ymd')}_{$limit}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($startDate, $endDate, $limit) {
            $data = DB::connection($this->connection)->select("
                SELECT TOP {$limit}
                    p.inv_salescode as sales_code,
                    s.name as sales_name,
                    COUNT(DISTINCT p.inv_code) as invoice_count,
                    COUNT(DISTINCT p.inv_retailer_code) as customer_count,
                    SUM(ISNULL(p.inv_value, 0) + ISNULL(p.inv_value_giro, 0)) as total_collected
                FROM tgu_tr_invsales_pay_d p
                LEFT JOIN lucia_ms_sales_representatives s ON p.inv_salescode = s.code
                WHERE p.inv_invoice_date BETWEEN ? AND ?
                    AND p.inv_salescode IS NOT NULL
                    AND p.inv_salescode != ''
                GROUP BY p.inv_salescode, s.name
                ORDER BY SUM(ISNULL(p.inv_value, 0) + ISNULL(p.inv_value_giro, 0)) DESC
            ", [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);

            return collect($data)->map(fn ($row) => [
                'sales_code' => $row->sales_code,
                'sales_name' => $row->sales_name ?? $row->sales_code,
                'invoice_count' => (int) $row->invoice_count,
                'customer_count' => (int) $row->customer_count,
                'total_collected' => (float) $row->total_collected,
            ])->toArray();
        });
    }

    /**
     * Get delivery status from invoice import
     */
    public function getDeliveryStatus(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $startDate = $startDate ?? now()->startOfMonth();
        $endDate = $endDate ?? now();

        $cacheKey = "delivery_status_{$startDate->format('Ymd')}_{$endDate->format('Ymd')}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($startDate, $endDate) {
            $data = DB::connection($this->connection)->select("
                SELECT 
                    status_operasi,
                    COUNT(*) as count,
                    SUM(net_value) as total_value
                FROM tgu_tr_invoice_h_import
                WHERE invoice_date BETWEEN ? AND ?
                GROUP BY status_operasi
            ", [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);

            return collect($data)->map(fn ($row) => [
                'status' => $row->status_operasi ?? 'Unknown',
                'count' => (int) $row->count,
                'total_value' => (float) $row->total_value,
            ])->toArray();
        });
    }

    /**
     * Get invoice summary from Tr_Invoice_Main
     */
    public function getInvoiceSummary(?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $startDate = $startDate ?? now()->startOfMonth();
        $endDate = $endDate ?? now();

        $cacheKey = "invoice_summary_{$startDate->format('Ymd')}_{$endDate->format('Ymd')}";

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($startDate, $endDate) {
            $data = DB::connection($this->connection)->select("
                SELECT 
                    Ms_Inv_Status as status,
                    COUNT(*) as count,
                    SUM(Value_Inv_Main) as total_value,
                    SUM(Value_paid) as total_paid
                FROM Tr_Invoice_Main
                WHERE Date_Inv_Main BETWEEN ? AND ?
                GROUP BY Ms_Inv_Status
            ", [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);

            return collect($data)->map(fn ($row) => [
                'status' => $row->status ?? 'Unknown',
                'count' => (int) $row->count,
                'total_value' => (float) $row->total_value,
                'total_paid' => (float) $row->total_paid,
            ])->toArray();
        });
    }
}
