<?php

namespace App\Filament\Sales\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Carbon\Carbon;

class TopCustomersWidget extends Widget
{
    protected int|string|array $columnSpan = 1;
    protected string $view = 'filament.sales.widgets.top-customers-widget';
    protected static ?int $sort = 5;

    public ?string $filterStartDate = null;
    public ?string $filterEndDate = null;
    
    // Modal state
    public bool $showModal = false;
    public ?array $selectedCustomer = null;
    public array $selectedCustomerProducts = [];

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
        unset($this->customers);
    }

    #[Computed]
    public function customers(): array
    {
        try {
            // Get top 10 customers from warehouse out tables (gudang)
            // Flow: dispatch -> picking -> inv_out_h -> inv_out_d
            $customers = DB::connection('sqlsrv_tgu')
                ->table('TGU_dispatch_h as dsp')
                ->join('tgu_pickinglist_rack_h as pl', 'dsp.Dpcth_code_h', '=', 'pl.pl_dispaching_h')
                ->join('TGU_tr_inv_out_h as h', 'pl.pl_rack_code', '=', 'h.BKB_code')
                ->join('TGU_tr_inv_out_d as d', 'h.inv_out_code', '=', 'd.inv_out_code')
                ->leftJoin('tgu_ms_retailer as r', 'dsp.Dpch_retail', '=', 'r.code')
                ->select([
                    'dsp.Dpch_retail as code',
                    DB::raw("COALESCE(r.business_name, dsp.Dpch_retail) as business_name"),
                    'r.city',
                ])
                ->selectRaw('SUM(d.inv_out_price) as total_sales')
                ->selectRaw('COUNT(DISTINCT h.inv_out_code) as invoice_count')
                ->whereBetween('h.inv_out_date', [$this->filterStartDate, $this->filterEndDate])
                ->whereNotNull('dsp.Dpch_retail')
                ->where('dsp.Dpch_retail', '!=', '')
                ->groupBy('dsp.Dpch_retail', 'r.business_name', 'r.city')
                ->orderByRaw('SUM(d.inv_out_price) DESC')
                ->limit(10)
                ->get()
                ->toArray();
            
            // Get top products for each customer
            foreach ($customers as &$customer) {
                $customer->top_products = $this->getCustomerTopProducts($customer->code);
            }
            
            return $customers;
        } catch (\Throwable $e) {
            return [];
        }
    }
    
    /**
     * Get top 3 products for a customer from warehouse data
     */
    protected function getCustomerTopProducts(string $customerCode): array
    {
        try {
            return DB::connection('sqlsrv_tgu')
                ->table('TGU_dispatch_h as dsp')
                ->join('tgu_pickinglist_rack_h as pl', 'dsp.Dpcth_code_h', '=', 'pl.pl_dispaching_h')
                ->join('TGU_tr_inv_out_h as h', 'pl.pl_rack_code', '=', 'h.BKB_code')
                ->join('TGU_tr_inv_out_d as d', 'h.inv_out_code', '=', 'd.inv_out_code')
                ->leftJoin('tgu_ms_product_Business as pb', 'd.inv_out_partbusinesscode', '=', 'pb.SKU_Business')
                ->select([
                    'd.inv_out_partbusinesscode as sku',
                    DB::raw("COALESCE(pb.SKU_description, CONCAT('SKU-', d.inv_out_partbusinesscode)) as product_name"),
                ])
                ->selectRaw('SUM(d.inv_out_price) as total_value')
                ->selectRaw('SUM(d.inv_out_qty) as total_qty')
                ->where('dsp.Dpch_retail', $customerCode)
                ->whereBetween('h.inv_out_date', [$this->filterStartDate, $this->filterEndDate])
                ->groupBy('d.inv_out_partbusinesscode', 'pb.SKU_description')
                ->orderByRaw('SUM(d.inv_out_price) DESC')
                ->limit(3)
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
    
    /**
     * View all products for a customer
     */
    public function viewCustomerProducts(string $customerCode, string $customerName): void
    {
        try {
            $this->selectedCustomer = [
                'code' => $customerCode,
                'name' => $customerName,
            ];
            
            $this->selectedCustomerProducts = $this->getAllCustomerProducts($customerCode);
            $this->showModal = true;
        } catch (\Throwable $e) {
            $this->showModal = false;
        }
    }
    
    /**
     * Get all products for a customer from warehouse data
     */
    protected function getAllCustomerProducts(string $customerCode): array
    {
        try {
            return DB::connection('sqlsrv_tgu')
                ->table('TGU_dispatch_h as dsp')
                ->join('tgu_pickinglist_rack_h as pl', 'dsp.Dpcth_code_h', '=', 'pl.pl_dispaching_h')
                ->join('TGU_tr_inv_out_h as h', 'pl.pl_rack_code', '=', 'h.BKB_code')
                ->join('TGU_tr_inv_out_d as d', 'h.inv_out_code', '=', 'd.inv_out_code')
                ->leftJoin('tgu_ms_product_Business as pb', 'd.inv_out_partbusinesscode', '=', 'pb.SKU_Business')
                ->select([
                    'd.inv_out_partbusinesscode as sku',
                    DB::raw("COALESCE(pb.SKU_description, CONCAT('SKU-', d.inv_out_partbusinesscode)) as product_name"),
                ])
                ->selectRaw('SUM(d.inv_out_price) as total_value')
                ->selectRaw('SUM(d.inv_out_qty) as total_qty')
                ->selectRaw('COUNT(DISTINCT h.inv_out_code) as invoice_count')
                ->where('dsp.Dpch_retail', $customerCode)
                ->whereBetween('h.inv_out_date', [$this->filterStartDate, $this->filterEndDate])
                ->groupBy('d.inv_out_partbusinesscode', 'pb.SKU_description')
                ->orderByRaw('SUM(d.inv_out_price) DESC')
                ->get()
                ->map(fn($row) => [
                    'sku' => $row->sku,
                    'product_name' => $row->product_name,
                    'total_value' => (float) $row->total_value,
                    'total_qty' => (float) $row->total_qty,
                    'invoice_count' => (int) $row->invoice_count,
                ])
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
