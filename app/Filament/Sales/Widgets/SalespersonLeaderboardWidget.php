<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\Widget;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SalespersonLeaderboardWidget extends Widget
{
    protected int|string|array $columnSpan = 1;
    protected string $view = 'filament.sales.widgets.salesperson-leaderboard-widget';
    protected static ?int $sort = 2;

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
        unset($this->salespersons);
    }

    #[Computed]
    public function salespersons(): array
    {
        try {
            // Extract sales code from inv_salescode (e.g., 'TGU0002-STR-02' → 'STR-02')
            // Pattern: [BRANCH]-[SALESCODE] - take everything after first dash
            $query = "
                WITH SalesData AS (
                    SELECT 
                        inv_salescode,
                        -- Extract sales code after first dash (e.g., 'TGU0002-STR-02' → 'STR-02')
                        CASE 
                            WHEN CHARINDEX('-', inv_salescode) > 0 
                            THEN SUBSTRING(inv_salescode, CHARINDEX('-', inv_salescode) + 1, LEN(inv_salescode))
                            ELSE inv_salescode
                        END as extracted_sales_code,
                        inv_customer,
                        inv_value
                    FROM tgu_tr_invsales_pay_d
                    WHERE inv_date BETWEEN ? AND ?
                        AND inv_salescode IS NOT NULL
                        AND inv_salescode != ''
                )
                SELECT 
                    sd.extracted_sales_code as sales_code,
                    COALESCE(s.name, sd.extracted_sales_code) as sales_name,
                    COUNT(DISTINCT sd.inv_customer) as customer_count,
                    COUNT(*) as invoice_count,
                    SUM(sd.inv_value) as total_sales
                FROM SalesData sd
                LEFT JOIN lucia_ms_sales_representatives s ON sd.extracted_sales_code = s.code
                GROUP BY sd.extracted_sales_code, s.name
                ORDER BY SUM(sd.inv_value) DESC
                OFFSET 0 ROWS FETCH NEXT 10 ROWS ONLY
            ";

            return DB::connection('sqlsrv_tgu')
                ->select($query, [$this->filterStartDate, $this->filterEndDate]);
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
