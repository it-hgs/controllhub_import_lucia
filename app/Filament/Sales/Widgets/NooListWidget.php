<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Carbon\Carbon;

class NooListWidget extends Widget
{
    protected int|string|array $columnSpan = 1;
    protected string $view = 'filament.sales.widgets.noo-list-widget';
    protected static ?int $sort = 13;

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
        unset($this->newOutlets);
    }

    #[Computed]
    public function newOutlets(): array
    {
        try {
            return DB::connection('sqlsrv_tgu')
                ->select("
                    WITH FirstInvoice AS (
                        SELECT 
                            Ms_Costumer,
                            MIN(Date_Inv_Main) as first_date,
                            MIN(Tr_Inv_Main_Code) as first_invoice
                        FROM Tr_Invoice_Main
                        GROUP BY Ms_Costumer
                    )
                    SELECT TOP 10
                        fi.Ms_Costumer as customer_code,
                        COALESCE(r.business_name, fi.Ms_Costumer) as customer_name,
                        r.city,
                        fi.first_date,
                        i.Value_Inv_Main as first_value
                    FROM FirstInvoice fi
                    LEFT JOIN tgu_ms_retailer r ON fi.Ms_Costumer = r.code
                    LEFT JOIN Tr_Invoice_Main i ON fi.first_invoice = i.Tr_Inv_Main_Code
                    WHERE fi.first_date BETWEEN ? AND ?
                    ORDER BY fi.first_date DESC
                ", [$this->filterStartDate, $this->filterEndDate]);
        } catch (\Throwable $e) {
            return [];
        }
    }
}
