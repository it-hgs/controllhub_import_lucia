<?php

namespace App\Filament\Widgets\Analytics;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;

class TopCustomersWidget extends Widget
{
    protected int|string|array $columnSpan = 1;

    protected string $view = 'filament.widgets.analytics.top-customers-widget';

    #[Computed]
    public function customers(): array
    {
        try {
            return DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_ordertake_sales_d as d')
                ->join('TGU_tr_ordertake_sales_h as h', 'd.order_code_h', '=', 'h.order_code_h')
                ->join('TGU_tr_ordertake_prod_d as p', 'd.order_code_d', '=', 'p.order_code_d')
                ->join('tgu_ms_retailer as r', 'd.order_outlet_code', '=', 'r.code')
                ->select([
                    'r.code',
                    'r.business_name',
                    'r.city',
                ])
                ->selectRaw('SUM(p.order_total_value_after_disc_ppn) as total_sales')
                ->selectRaw('COUNT(DISTINCT h.so_number) as order_count')
                ->whereRaw('h.so_date >= DATEADD(month, -3, GETDATE())')
                ->groupBy('r.code', 'r.business_name', 'r.city')
                ->orderByRaw('SUM(p.order_total_value_after_disc_ppn) DESC')
                ->limit(10)
                ->get()
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }
}

