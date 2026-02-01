<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class ArCustomerList extends Page
{
    use WithPagination;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'AR per Customer';
    protected static ?string $title = 'AR per Customer';
    protected static string|\UnitEnum|null $navigationGroup = 'Finance';
    protected static ?int $navigationSort = 2;
    protected static ?string $slug = 'ar-customers';
    
    protected Width|string|null $maxContentWidth = Width::Full;

    #[Url]
    public string $activeTab = 'all';
    
    #[Url]
    public string $search = '';
    
    #[Url]
    public int $perPage = 25;
    
    #[Url]
    public string $sortBy = 'outstanding';
    
    #[Url]
    public string $sortDirection = 'desc';
    
    #[Url]
    public string $filterMinOutstanding = '';
    
    #[Url]
    public string $filterMaxOutstanding = '';

    public function getView(): string
    {
        return 'filament.pages.ar-customer-list';
    }
    
    protected function hasCreditLimitColumn(): bool
    {
        static $hasCreditLimit = null;
        
        if ($hasCreditLimit === null) {
            try {
                $result = DB::connection('sqlsrv_tgu')->selectOne("
                    SELECT COUNT(*) as cnt 
                    FROM INFORMATION_SCHEMA.COLUMNS 
                    WHERE TABLE_NAME = 'tgu_ms_retailer' 
                    AND COLUMN_NAME = 'credit_limit'
                ");
                $hasCreditLimit = ($result->cnt ?? 0) > 0;
            } catch (\Throwable $e) {
                $hasCreditLimit = false;
            }
        }
        
        return $hasCreditLimit;
    }

    #[Computed]
    public function customers()
    {
        $hasCreditLimit = $this->hasCreditLimitColumn();
        
        $selectColumns = [
            'inv.inv_retailer_code',
            'r.business_name',
            DB::raw("ISNULL(r.sales_attribute, 'Unknown') as tipe_toko"),
            DB::raw('COUNT(*) as invoice_count'),
            DB::raw('SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) as outstanding'),
        ];
        
        $groupByColumns = ['inv.inv_retailer_code', 'r.business_name', 'r.sales_attribute'];
        
        if ($hasCreditLimit) {
            $selectColumns[] = 'r.credit_limit';
            $selectColumns[] = DB::raw('ISNULL(r.credit_limit, 0) - SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) as sisa_limit');
            $groupByColumns[] = 'r.credit_limit';
        } else {
            $selectColumns[] = DB::raw('0 as credit_limit');
            $selectColumns[] = DB::raw('0 - SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) as sisa_limit');
        }
        
        $query = DB::connection('sqlsrv_tgu')->table('tgu_tr_invoice_d as inv')
            ->leftJoin('tgu_ms_retailer as r', 'inv.inv_retailer_code', '=', 'r.code')
            ->select($selectColumns)
            ->where('inv.inv_statuspay', '01')
            ->groupBy($groupByColumns);

        // Apply tab filter
        if ($this->activeTab === 'credit') {
            $query->having(DB::raw("ISNULL(r.sales_attribute, 'Unknown')"), '=', 'Credit');
        } elseif ($this->activeTab === 'cash') {
            $query->having(DB::raw("ISNULL(r.sales_attribute, 'Unknown')"), '=', 'Cash');
        } elseif ($this->activeTab === 'over_limit') {
            if ($hasCreditLimit) {
                $query->havingRaw('ISNULL(r.credit_limit, 0) - SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) < 0');
            } else {
                // If no credit_limit column, show nothing (or all negative = all records)
                $query->havingRaw('0 - SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) < 0');
            }
        }

        // Apply search
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('inv.inv_retailer_code', 'like', "%{$this->search}%")
                  ->orWhere('r.business_name', 'like', "%{$this->search}%");
            });
        }

        // Apply outstanding filter
        if ($this->filterMinOutstanding !== '') {
            $query->havingRaw('SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) >= ?', [(float) $this->filterMinOutstanding]);
        }
        if ($this->filterMaxOutstanding !== '') {
            $query->havingRaw('SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) <= ?', [(float) $this->filterMaxOutstanding]);
        }

        // Apply sorting
        $sortColumn = match($this->sortBy) {
            'retailer_code' => 'inv.inv_retailer_code',
            'business_name' => 'r.business_name',
            'invoice_count' => DB::raw('COUNT(*)'),
            'outstanding' => DB::raw('SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0))'),
            'credit_limit' => $hasCreditLimit ? 'r.credit_limit' : DB::raw('0'),
            'sisa_limit' => $hasCreditLimit 
                ? DB::raw('ISNULL(r.credit_limit, 0) - SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0))')
                : DB::raw('0 - SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0))'),
            default => DB::raw('SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0))'),
        };
        
        if ($this->sortDirection === 'asc') {
            $query->orderBy($sortColumn);
        } else {
            $query->orderByDesc($sortColumn);
        }

        return $query->paginate($this->perPage);
    }

    #[Computed]
    public function tabCounts(): array
    {
        $hasCreditLimit = $this->hasCreditLimitColumn();
        
        $baseQuery = "
            SELECT 
                COUNT(DISTINCT inv.inv_retailer_code) as cnt
            FROM tgu_tr_invoice_d inv
            LEFT JOIN tgu_ms_retailer r ON inv.inv_retailer_code = r.code
            WHERE inv.inv_statuspay = '01'
        ";

        $all = DB::connection('sqlsrv_tgu')->selectOne($baseQuery)->cnt ?? 0;
        
        $credit = DB::connection('sqlsrv_tgu')->selectOne($baseQuery . " AND r.sales_attribute = 'Credit'")->cnt ?? 0;
        
        $cash = DB::connection('sqlsrv_tgu')->selectOne($baseQuery . " AND r.sales_attribute = 'Cash'")->cnt ?? 0;
        
        // Over limit count - only if credit_limit column exists
        $overLimit = 0;
        if ($hasCreditLimit) {
            try {
                $overLimit = DB::connection('sqlsrv_tgu')->selectOne("
                    SELECT COUNT(*) as cnt FROM (
                        SELECT inv.inv_retailer_code
                        FROM tgu_tr_invoice_d inv
                        LEFT JOIN tgu_ms_retailer r ON inv.inv_retailer_code = r.code
                        WHERE inv.inv_statuspay = '01'
                        GROUP BY inv.inv_retailer_code, r.credit_limit
                        HAVING ISNULL(r.credit_limit, 0) - SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) < 0
                    ) as over_limit
                ")->cnt ?? 0;
            } catch (\Throwable $e) {
                $overLimit = 0;
            }
        }

        return [
            'all' => $all,
            'credit' => $credit,
            'cash' => $cash,
            'over_limit' => $overLimit,
        ];
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function sort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'desc';
        }
        $this->resetPage();
    }

    public function updatedFilterMinOutstanding(): void
    {
        $this->resetPage();
    }

    public function updatedFilterMaxOutstanding(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->filterMinOutstanding = '';
        $this->filterMaxOutstanding = '';
        $this->resetPage();
    }

    public function getSortIcon(string $column): string
    {
        if ($this->sortBy !== $column) {
            return 'heroicon-o-chevron-up-down';
        }
        return $this->sortDirection === 'asc' ? 'heroicon-o-chevron-up' : 'heroicon-o-chevron-down';
    }
}
