<?php

namespace App\Filament\Resources\Retailers\Pages;

use App\Filament\Resources\Retailers\RetailerResource;
use App\Filament\Resources\Retailers\Widgets\RetailerStatsWidget;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;

class ListRetailers extends ListRecords
{
    protected static string $resource = RetailerResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            RetailerStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')
                ->badge(fn () => $this->getModel()::count()),
                
            'active' => Tab::make('Aktif')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Active'))
                ->badge(fn () => $this->getModel()::where('status', 'Active')->count())
                ->badgeColor('success'),
                
            'inactive' => Tab::make('Tidak Aktif')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', '!=', 'Active'))
                ->badge(fn () => $this->getModel()::where('status', '!=', 'Active')->count())
                ->badgeColor('gray'),
                
            'credit' => Tab::make('Credit')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('sales_attribute', 'Credit'))
                ->badge(fn () => $this->getModel()::where('sales_attribute', 'Credit')->count())
                ->badgeColor('warning'),
                
            'cash' => Tab::make('Cash')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('sales_attribute', 'Cash'))
                ->badge(fn () => $this->getModel()::where('sales_attribute', 'Cash')->count())
                ->badgeColor('success'),
        ];
    }
}
