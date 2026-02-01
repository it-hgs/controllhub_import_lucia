<?php

namespace App\Filament\Resources\Retailers\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\WithPagination;

class SalesHistoryWidget extends Widget
{
    use WithPagination;

    public ?Model $record = null;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.sales-history-widget';

    public int $perPage = 10;

    #[Computed]
    public function salesHistory(): \Illuminate\Support\Collection
    {
        if (!$this->record) {
            return collect([]);
        }

        try {
            return DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_ordertake_sales_h as h')
                ->join('TGU_tr_ordertake_sales_d as d', 'h.order_code_h', '=', 'd.order_code_h')
                ->leftJoin('TGU_tr_ordertake_prod_d as p', 'd.order_code_d', '=', 'p.order_code_d')
                ->where('d.order_outlet_code', $this->record->code)
                ->select([
                    'h.order_code_h',
                    'h.so_number',
                    'h.so_date',
                    'd.order_outlet_code as retailer_code',
                    'd.order_outlet_name as retailer_name',
                ])
                ->selectRaw('SUM(ISNULL(p.order_total_value_after_disc_ppn, 0)) as total_value')
                ->selectRaw('COUNT(DISTINCT p.order_ms_prod) as item_count')
                ->groupBy('h.order_code_h', 'h.so_number', 'h.so_date', 'd.order_outlet_code', 'd.order_outlet_name')
                ->orderByDesc('h.so_date')
                ->limit(50)
                ->get();
        } catch (\Throwable $e) {
            return collect([]);
        }
    }
}

