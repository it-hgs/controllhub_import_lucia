<?php

namespace App\Filament\Widgets\Analytics;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;

class SalesByCityWidget extends Widget
{
    protected int|string|array $columnSpan = 1;

    protected string $view = 'filament.widgets.analytics.sales-by-city-widget';

    #[Computed]
    public function cities(): array
    {
        try {
            return DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_ordertake_sales_h as h')
                ->join('TGU_tr_ordertake_sales_d as d', 'h.order_code_h', '=', 'd.order_code_h')
                ->join('TGU_tr_ordertake_prod_d as p', 'd.order_code_d', '=', 'p.order_code_d')
                ->leftJoin('tgu_ms_retailer as r', 'd.order_outlet_code', '=', 'r.code')
                ->select([
                    DB::raw("ISNULL(r.city, 'Unknown') as city"),
                ])
                ->selectRaw('COUNT(DISTINCT d.order_outlet_code) as customer_count')
                ->selectRaw('COUNT(DISTINCT h.so_number) as order_count')
                ->selectRaw('SUM(p.order_total_value_after_disc_ppn) as total_sales')
                ->whereRaw('h.so_date >= DATEADD(day, -90, GETDATE())')
                ->groupBy('r.city')
                ->orderByRaw('SUM(p.order_total_value_after_disc_ppn) DESC')
                ->limit(10)
                ->get()
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }
}

