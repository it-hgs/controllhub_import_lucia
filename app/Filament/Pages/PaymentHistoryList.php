<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class PaymentHistoryList extends Page
{
    use WithPagination;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'Payment History';
    protected static ?string $title = 'Payment History';
    protected static string|\UnitEnum|null $navigationGroup = 'Finance';
    protected static ?int $navigationSort = 3;
    protected static ?string $slug = 'payment-history';
    
    protected Width|string|null $maxContentWidth = Width::Full;

    #[Url]
    public string $activeTab = 'all';
    
    #[Url]
    public string $search = '';
    
    public int $perPage = 25;

    public function getView(): string
    {
        return 'filament.pages.payment-history-list';
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    #[Computed]
    public function payments()
    {
        $query = DB::connection('sqlsrv_tgu')->table('tgu_tr_invsales_pay_d as p')
            ->leftJoin('tgu_ms_retailer as r', 'p.inv_retailer_code', '=', 'r.code')
            ->select([
                'p.inv_invoice_number',
                'p.inv_retailer_code',
                'r.business_name',
                'p.inv_invoice_date',
                'p.invsales_from',
                'p.inv_type',
                'p.value_faktur_cash',
                'p.inv_value_giro',
                DB::raw('ISNULL(p.value_faktur_cash, 0) + ISNULL(p.inv_value_giro, 0) as total_payment'),
            ])
            ->orderByDesc('p.inv_invoice_date');

        // Apply tab filter
        if ($this->activeTab === 'driver') {
            $query->where('p.invsales_from', 'Driver');
        } elseif ($this->activeTab === 'sales') {
            $query->where('p.invsales_from', 'Sales');
        } elseif ($this->activeTab === 'direct') {
            $query->where(function ($q) {
                $q->whereNull('p.invsales_from')
                  ->orWhere('p.invsales_from', '');
            });
        }

        // Apply search
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('p.inv_invoice_number', 'like', '%' . $this->search . '%')
                  ->orWhere('p.inv_retailer_code', 'like', '%' . $this->search . '%')
                  ->orWhere('r.business_name', 'like', '%' . $this->search . '%');
            });
        }

        return $query->paginate($this->perPage);
    }

    #[Computed]
    public function tabCounts(): array
    {
        $baseQuery = DB::connection('sqlsrv_tgu')->table('tgu_tr_invsales_pay_d');
        
        return [
            'all' => $baseQuery->count(),
            'driver' => $baseQuery->clone()->where('invsales_from', 'Driver')->count(),
            'sales' => $baseQuery->clone()->where('invsales_from', 'Sales')->count(),
            'direct' => $baseQuery->clone()->where(function ($q) {
                $q->whereNull('invsales_from')->orWhere('invsales_from', '');
            })->count(),
        ];
    }

    #[Computed]
    public function paymentSummary(): array
    {
        return DB::connection('sqlsrv_tgu')->table('tgu_tr_invsales_pay_d')
            ->select([
                DB::raw("ISNULL(invsales_from, 'Direct') as source"),
                DB::raw('COUNT(*) as payment_count'),
                DB::raw('SUM(ISNULL(value_faktur_cash, 0)) as total_cash'),
                DB::raw('SUM(ISNULL(inv_value_giro, 0)) as total_giro'),
                DB::raw('SUM(ISNULL(value_faktur_cash, 0) + ISNULL(inv_value_giro, 0)) as total_payment'),
            ])
            ->groupBy('invsales_from')
            ->get()
            ->toArray();
    }
}
