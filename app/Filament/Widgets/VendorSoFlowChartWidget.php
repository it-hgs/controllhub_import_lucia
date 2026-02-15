<?php

namespace App\Filament\Widgets;

use App\Models\InvoiceReadyH;
use App\Models\VendorSalesOrderDRejected;
use App\Models\VendorSalesOrderH;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class VendorSoFlowChartWidget extends ChartWidget
{
    protected ?string $heading = 'Flow SO: Import → Ready → Terkirim';
    protected ?string $description = 'Perbandingan jumlah SO di setiap tahap';
    protected ?string $pollingInterval = '60s';
    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $userId = Auth::id();

        $imported = VendorSalesOrderH::where('user_id', $userId)->count();

        $pending = VendorSalesOrderH::where('user_id', $userId)
            ->where('invoice_status', 'PENDING')
            ->count();

        $clean = VendorSalesOrderH::where('user_id', $userId)
            ->whereNotNull('rec_areacode')
            ->whereNotNull('validated_at')
            ->where('invoice_status', 'PENDING')
            ->where(fn ($q) => $q->where('is_retailer_valid', '!=', false)->orWhereNull('is_retailer_valid'))
            ->where(fn ($q) => $q->where('is_sku_valid', '!=', false)->orWhereNull('is_sku_valid'))
            ->where(fn ($q) => $q->where('is_stock_sufficient', '!=', false)->orWhereNull('is_stock_sufficient'))
            ->where(fn ($q) => $q->where('is_duplicate', false)->orWhereNull('is_duplicate'))
            ->where('net_value', '>=', 55000)
            ->where(fn ($q) => $q->where('has_deprecated_sku', false)->orWhereNull('has_deprecated_sku'))
            ->where(fn ($q) => $q->where('has_gantungan', false)->orWhereNull('has_gantungan'))
            ->count();

        $hasIssue = $pending - $clean;

        $ready = InvoiceReadyH::whereIn('vendor_so_code', function ($q) use ($userId) {
            $q->select('sales_order_number')
                ->from('vendor_sales_order_h')
                ->where('user_id', $userId);
        })->where('status', '!=', 'sent')->count();

        $sent = InvoiceReadyH::where('status', 'sent')
            ->whereIn('vendor_so_code', function ($q) use ($userId) {
                $q->select('sales_order_number')
                    ->from('vendor_sales_order_h')
                    ->where('user_id', $userId);
            })->count();

        $rejected = VendorSalesOrderDRejected::count();

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah SO',
                    'data' => [$imported, $clean, max($hasIssue, 0), $ready, $sent, $rejected],
                    'backgroundColor' => [
                        '#3b82f6', // imported - blue
                        '#22c55e', // clean - green
                        '#f59e0b', // issue - amber
                        '#8b5cf6', // ready - purple
                        '#06b6d4', // sent - cyan
                        '#ef4444', // rejected - red
                    ],
                    'borderRadius' => 6,
                ],
            ],
            'labels' => ['Imported', 'Aman Dikirim', 'Ada Masalah', 'Invoice Ready', 'Terkirim RCM', 'SKU Rejected'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'stepSize' => 1,
                    ],
                ],
            ],
        ];
    }
}
