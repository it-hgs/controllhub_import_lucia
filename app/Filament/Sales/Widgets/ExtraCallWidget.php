<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Livewire\Attributes\On;

class ExtraCallWidget extends Widget
{
    protected string $view = 'filament.sales.widgets.extra-call-widget';
    protected static ?int $sort = 16;
    protected int | string | array $columnSpan = 'full';
    protected ?string $pollingInterval = '300s';
    protected static bool $isLazy = true;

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
        $this->dispatch('$refresh');
    }

    public function getExtraCallData(): array
    {
        $startDate = $this->filterStartDate;
        $endDate = $this->filterEndDate;

        // Get planned customers (from PJP assignments)
        $plannedCustomers = DB::table('pjp_assignments')
            ->pluck('retailer_code')
            ->toArray();

        // Get extra call list (customers NOT in PJP who have invoices this month)
        $query = DB::connection('sqlsrv_tgu')
            ->table('Tr_Invoice_Main as i')
            ->leftJoin('tgu_ms_retailer as r', 'i.Ms_Costumer', '=', 'r.code')
            ->selectRaw("
                i.Ms_Costumer as customer_code,
                COALESCE(r.business_name, i.Ms_Costumer) as customer_name,
                r.city,
                COUNT(DISTINCT i.Tr_Inv_Main_Code) as invoice_count,
                SUM(i.Value_Inv_Main) as total_value,
                MIN(i.Date_Inv_Main) as first_date,
                MAX(i.Date_Inv_Main) as last_date
            ")
            ->whereBetween('i.Date_Inv_Main', [$startDate, $endDate])
            ->groupBy('i.Ms_Costumer', 'r.business_name', 'r.city');

        // Exclude planned customers
        if (!empty($plannedCustomers)) {
            $query->whereNotIn('i.Ms_Costumer', $plannedCustomers);
        }

        $extraCalls = $query->orderByRaw('SUM(i.Value_Inv_Main) DESC')
            ->limit(15)
            ->get()
            ->toArray();

        // Calculate summary
        $summaryQuery = DB::connection('sqlsrv_tgu')
            ->table('Tr_Invoice_Main as i')
            ->selectRaw("
                COUNT(DISTINCT i.Tr_Inv_Main_Code) as total_invoices,
                COUNT(DISTINCT i.Ms_Costumer) as unique_customers,
                SUM(i.Value_Inv_Main) as total_value
            ")
            ->whereBetween('i.Date_Inv_Main', [$startDate, $endDate]);

        if (!empty($plannedCustomers)) {
            $summaryQuery->whereNotIn('i.Ms_Costumer', $plannedCustomers);
        }

        $summary = $summaryQuery->first();

        // EC Conversion (customers with multiple invoices)
        $conversionQuery = DB::connection('sqlsrv_tgu')
            ->table('Tr_Invoice_Main as i')
            ->selectRaw("
                COUNT(DISTINCT CASE WHEN invoice_count > 1 THEN customer_code END) as repeat_customers
            ")
            ->fromSub(
                DB::connection('sqlsrv_tgu')
                    ->table('Tr_Invoice_Main')
                    ->selectRaw('Ms_Costumer as customer_code, COUNT(*) as invoice_count')
                    ->whereBetween('Date_Inv_Main', [$startDate, $endDate])
                    ->when(!empty($plannedCustomers), function ($q) use ($plannedCustomers) {
                        return $q->whereNotIn('Ms_Costumer', $plannedCustomers);
                    })
                    ->groupBy('Ms_Costumer'),
                'customer_stats'
            );

        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $period = $start->format('d M') . ' - ' . $end->format('d M Y');

        return [
            'extraCalls' => $extraCalls,
            'summary' => [
                'total_invoices' => $summary->total_invoices ?? 0,
                'unique_customers' => $summary->unique_customers ?? 0,
                'total_value' => $summary->total_value ?? 0,
            ],
            'period' => $period,
        ];
    }
}
