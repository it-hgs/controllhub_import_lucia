<?php

namespace App\Filament\Resources\ArCustomers\Pages;

use App\Filament\Resources\ArCustomers\ArCustomerResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ListArCustomers extends ListRecords
{
    protected static string $resource = ArCustomerResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;
    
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

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')
                ->badge($this->getCount())
                ->badgeColor('gray'),
                
            'credit' => Tab::make('Credit')
                ->modifyQueryUsing(fn (Builder $query) => $query->having('tipe_toko', 'Credit'))
                ->badge($this->getCount('Credit'))
                ->badgeColor('danger'),
                
            'cash' => Tab::make('Cash')
                ->modifyQueryUsing(fn (Builder $query) => $query->having('tipe_toko', 'Cash'))
                ->badge($this->getCount('Cash'))
                ->badgeColor('success'),
                
            'over_limit' => Tab::make('Over Limit')
                ->modifyQueryUsing(fn (Builder $query) => $query->having('sisa_limit', '<', 0))
                ->badge($this->getOverLimitCount())
                ->badgeColor('danger'),
        ];
    }

    protected function getCount(?string $type = null): int
    {
        $query = DB::connection('sqlsrv_tgu')->table('tgu_tr_invoice_d as inv')
            ->leftJoin('tgu_ms_retailer as r', 'inv.inv_retailer_code', '=', 'r.code')
            ->where('inv.inv_statuspay', '01');

        if ($type) {
            $query->where('r.sales_attribute', $type);
        }

        return $query->distinct('inv.inv_retailer_code')->count('inv.inv_retailer_code');
    }

    protected function getOverLimitCount(): int
    {
        // Check if credit_limit column exists
        if (!$this->hasCreditLimitColumn()) {
            return 0;
        }
        
        try {
            $result = DB::connection('sqlsrv_tgu')->selectOne("
                SELECT COUNT(*) as cnt FROM (
                    SELECT inv.inv_retailer_code
                    FROM tgu_tr_invoice_d inv
                    LEFT JOIN tgu_ms_retailer r ON inv.inv_retailer_code = r.code
                    WHERE inv.inv_statuspay = '01'
                    GROUP BY inv.inv_retailer_code, r.credit_limit
                    HAVING ISNULL(r.credit_limit, 0) - SUM(inv.inv_value - ISNULL(inv.inv_valuepay, 0)) < 0
                ) as over_limit
            ");
            
            return $result->cnt ?? 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
