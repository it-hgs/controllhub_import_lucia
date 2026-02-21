<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Carbon\Carbon;

class TopProductsWidget extends Widget
{
    protected int|string|array $columnSpan = 1;
    protected string $view = 'filament.sales.widgets.top-products-widget';
    protected static ?int $sort = 6;

    public ?string $filterStartDate = null;
    public ?string $filterEndDate = null;

    public function mount(): void
    {
        $this->filterEndDate = Carbon::now()->format('Y-m-d');
        $this->filterStartDate = Carbon::now()->subMonths(3)->startOfMonth()->format('Y-m-d');
    }

    #[On('dashboard-filter-updated')]
    public function onFilterUpdated(string $startDate, string $endDate): void
    {
        $this->filterStartDate = $startDate;
        $this->filterEndDate = $endDate;
        unset($this->products);
    }

    #[Computed]
    public function products(): array
    {
        try {
            // Data dari warehouse tables (gudang) - inv_out_price sudah total per line
            // Flow: inv_out_h -> inv_out_d -> product master
            return DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_inv_out_h as h')
                ->join('TGU_tr_inv_out_d as d', 'h.inv_out_code', '=', 'd.inv_out_code')
                ->leftJoin('tgu_ms_product_Business as pb', 'd.inv_out_partbusinesscode', '=', 'pb.SKU_Business')
                ->select([
                    'd.inv_out_partbusinesscode as product_code',
                ])
                ->selectRaw("COALESCE(pb.SKU_description, CONCAT('SKU-', d.inv_out_partbusinesscode)) as product_name")
                ->selectRaw('SUM(d.inv_out_qty) as total_qty')
                ->selectRaw('SUM(d.inv_out_price) as total_sales')
                ->whereBetween('h.inv_out_date', [$this->filterStartDate, $this->filterEndDate])
                ->groupByRaw("d.inv_out_partbusinesscode, COALESCE(pb.SKU_description, CONCAT('SKU-', d.inv_out_partbusinesscode))")
                ->orderByRaw('SUM(d.inv_out_price) DESC')
                ->limit(10)
                ->get()
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getFilterLabel(): string
    {
        $start = Carbon::parse($this->filterStartDate);
        $end = Carbon::parse($this->filterEndDate);
        
        return $start->format('d M') . ' - ' . $end->format('d M Y');
    }
}
