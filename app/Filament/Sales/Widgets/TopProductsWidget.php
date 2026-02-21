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
            return DB::connection('sqlsrv_tgu')
                ->table('Tr_Invoice_Main as i')
                ->join('Tr_Invoice_main_product as p', 'i.Tr_Inv_Main_Code', '=', 'p.Tr_Inv_Main_Code')
                ->leftJoin('tgu_ms_product_Business as pb', 'p.Ms_SKU', '=', 'pb.SKU_Business')
                ->select([
                    'p.Ms_SKU as product_code',
                ])
                ->selectRaw("COALESCE(pb.SKU_description, CONCAT('SKU-', p.Ms_SKU)) as product_name")
                ->selectRaw('SUM(p.Qty_in) as total_qty')
                ->selectRaw('SUM(p.Inv_Value) as total_sales')
                ->whereBetween('i.Date_Inv_Main', [$this->filterStartDate, $this->filterEndDate])
                ->groupByRaw("p.Ms_SKU, COALESCE(pb.SKU_description, CONCAT('SKU-', p.Ms_SKU))")
                ->orderByRaw('SUM(p.Inv_Value) DESC')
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
