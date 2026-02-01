<?php

namespace App\Filament\Resources\PaymentHistory\Pages;

use App\Filament\Resources\PaymentHistory\PaymentHistoryResource;
use App\Filament\Widgets\PaymentSourceWidget;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\Facades\DB;

class ListPaymentHistory extends ListRecords
{
    protected static string $resource = PaymentHistoryResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            PaymentSourceWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')
                ->badge(fn () => $this->formatBadge($this->getCount(null))),
                
            'driver' => Tab::make('Driver')
                ->badge(fn () => $this->formatBadge($this->getCount('Driver')))
                ->badgeColor('success')
                ->modifyQueryUsing(fn ($query) => $query->where('invsales_from', 'Driver')),
                
            'sales' => Tab::make('Sales')
                ->badge(fn () => $this->formatBadge($this->getCount('Sales')))
                ->badgeColor('info')
                ->modifyQueryUsing(fn ($query) => $query->where('invsales_from', 'Sales')),
                
            'direct' => Tab::make('Direct/Legacy')
                ->badge(fn () => $this->formatBadge($this->getCount('NONE')))
                ->badgeColor('warning')
                ->modifyQueryUsing(fn ($query) => $query->where(function ($q) {
                    $q->whereNull('invsales_from')->orWhere('invsales_from', '');
                })),
        ];
    }

    private function getCount(?string $source): int
    {
        $query = DB::connection('sqlsrv_tgu')->table('tgu_tr_invsales_pay_d');
        
        if ($source === null) {
            return $query->count();
        } elseif ($source === 'NONE') {
            return $query->where(function ($q) {
                $q->whereNull('invsales_from')->orWhere('invsales_from', '');
            })->count();
        } else {
            return $query->where('invsales_from', $source)->count();
        }
    }

    private function formatBadge(int $count): string
    {
        if ($count >= 1000000) {
            return number_format($count / 1000000, 1) . 'M';
        } elseif ($count >= 1000) {
            return number_format($count / 1000, 1) . 'K';
        }
        return number_format($count);
    }
}
