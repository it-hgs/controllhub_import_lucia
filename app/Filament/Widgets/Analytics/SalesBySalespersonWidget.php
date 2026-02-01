<?php

namespace App\Filament\Widgets\Analytics;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;

class SalesBySalespersonWidget extends Widget
{
    protected int|string|array $columnSpan = 1;

    protected string $view = 'filament.widgets.analytics.sales-by-salesperson-widget';

    // Modal state
    public bool $showModal = false;
    public ?string $selectedSalesCode = null;
    public ?string $selectedSalesName = null;
    public array $salesDetail = [];

    #[Computed]
    public function salespersons(): array
    {
        try {
            return DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_ordertake_sales_h as h')
                ->join('TGU_tr_ordertake_sales_d as d', 'h.order_code_h', '=', 'd.order_code_h')
                ->join('TGU_tr_ordertake_prod_d as p', 'd.order_code_d', '=', 'p.order_code_d')
                ->select([
                    'd.order_sales_code as sales_code',
                    'd.order_sales_name as sales_name',
                ])
                ->selectRaw('COUNT(DISTINCT d.order_outlet_code) as customer_count')
                ->selectRaw('COUNT(DISTINCT h.so_number) as order_count')
                ->selectRaw('SUM(p.order_total_value_after_disc_ppn) as total_sales')
                ->whereRaw('h.so_date >= DATEADD(day, -90, GETDATE())')
                ->whereNotNull('d.order_sales_code')
                ->where('d.order_sales_code', '!=', '')
                ->groupBy('d.order_sales_code', 'd.order_sales_name')
                ->orderByRaw('SUM(p.order_total_value_after_disc_ppn) DESC')
                ->limit(10)
                ->get()
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function showSalesDetail(string $salesCode, string $salesName): void
    {
        $this->selectedSalesCode = $salesCode;
        $this->selectedSalesName = $salesName;
        $this->salesDetail = $this->getSalesOrders($salesCode);
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->selectedSalesCode = null;
        $this->selectedSalesName = null;
        $this->salesDetail = [];
    }

    protected function getSalesOrders(string $salesCode): array
    {
        try {
            return DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_ordertake_sales_h as h')
                ->join('TGU_tr_ordertake_sales_d as d', 'h.order_code_h', '=', 'd.order_code_h')
                ->leftJoin('TGU_tr_ordertake_prod_d as p', 'd.order_code_d', '=', 'p.order_code_d')
                ->select([
                    'h.so_number',
                    'h.so_date',
                    'd.order_outlet_code as retailer_code',
                    'd.order_outlet_name as retailer_name',
                ])
                ->selectRaw('COUNT(DISTINCT p.order_ms_prod) as product_count')
                ->selectRaw('SUM(ISNULL(p.order_total_value_after_disc_ppn, 0)) as total_value')
                ->where('d.order_sales_code', $salesCode)
                ->whereRaw('h.so_date >= DATEADD(day, -90, GETDATE())')
                ->groupBy('h.so_number', 'h.so_date', 'd.order_outlet_code', 'd.order_outlet_name')
                ->orderBy('h.so_date', 'desc')
                ->limit(50)
                ->get()
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }
}

