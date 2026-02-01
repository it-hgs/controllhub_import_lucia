<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;

class ArTopCustomersWidget extends Widget
{
    protected string $view = 'filament.widgets.ar-top-customers-widget';
    protected int|string|array $columnSpan = 'full';

    #[Computed]
    public function topCustomers(): array
    {
        // Check if credit_limit column exists
        $hasCreditLimit = $this->checkCreditLimitColumn();
        
        $selectColumns = [
            'inv.inv_retailer_code',
            'r.business_name',
            DB::raw("ISNULL(r.sales_attribute, 'Unknown') as tipe_toko"),
            DB::raw('COUNT(*) as invoice_count'),
            DB::raw('SUM(inv.inv_value) as total_invoice'),
            DB::raw('SUM(inv.inv_valuepay) as total_paid'),
            DB::raw('SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) as outstanding'),
        ];
        
        $groupByColumns = ['inv.inv_retailer_code', 'r.business_name', 'r.sales_attribute'];
        
        if ($hasCreditLimit) {
            $selectColumns[] = 'r.credit_limit';
            $groupByColumns[] = 'r.credit_limit';
        } else {
            $selectColumns[] = DB::raw('0 as credit_limit');
        }
        
        return DB::connection('sqlsrv_tgu')->table('tgu_tr_invoice_d as inv')
            ->leftJoin('tgu_ms_retailer as r', 'inv.inv_retailer_code', '=', 'r.code')
            ->select($selectColumns)
            ->where('inv.inv_statuspay', '01')
            ->groupBy($groupByColumns)
            ->orderByDesc('outstanding')
            ->limit(10)
            ->get()
            ->toArray();
    }
    
    protected function checkCreditLimitColumn(): bool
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
}
