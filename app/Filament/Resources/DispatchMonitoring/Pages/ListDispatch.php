<?php

namespace App\Filament\Resources\DispatchMonitoring\Pages;

use App\Filament\Resources\DispatchMonitoring\DispatchMonitoringResource;
use App\Filament\Resources\DispatchMonitoring\Widgets\DispatchStatsWidget;
use App\Models\SqlServer\DispatchMain;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;

class ListDispatch extends ListRecords
{
    protected static string $resource = DispatchMonitoringResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderWidgets(): array
    {
        return [
            DispatchStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All')
                ->badge(fn () => DispatchMain::where('rec_status', '1')->count())
                ->badgeColor('gray'),

            'today' => Tab::make('Today')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('Dptch_date', today()))
                ->badge(fn () => DispatchMain::where('rec_status', '1')->whereDate('Dptch_date', today())->count())
                ->badgeColor('info'),

            'belum_kembali' => Tab::make('🚚 Belum Kembali')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->whereNotIn('Dpch_status', ['Close', 'close', 'CLOSE'])
                    ->where('Dpch_status', '!=', 'PLANING')
                )
                ->badge(fn () => DispatchMain::where('rec_status', '1')
                    ->whereNotIn('Dpch_status', ['Close', 'close', 'CLOSE'])
                    ->where('Dpch_status', '!=', 'PLANING')
                    ->count()
                )
                ->badgeColor('danger'),

            'open' => Tab::make('Open')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('Dpch_status', ['Open', 'open']))
                ->badge(fn () => DispatchMain::where('rec_status', '1')->whereIn('Dpch_status', ['Open', 'open'])->count())
                ->badgeColor('warning'),

            'closed' => Tab::make('Closed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('Dpch_status', 'Close'))
                ->badge(fn () => DispatchMain::where('rec_status', '1')->where('Dpch_status', 'Close')->count())
                ->badgeColor('success'),

            'planning' => Tab::make('Planning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('Dpch_status', 'PLANING'))
                ->badge(fn () => DispatchMain::where('rec_status', '1')->where('Dpch_status', 'PLANING')->count())
                ->badgeColor('primary'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label('Refresh')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(fn () => $this->resetTable()),

            Action::make('export')
                ->label('Export Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    // TODO: Implement export
                    Notification::make()
                        ->info()
                        ->title('Coming Soon')
                        ->body('Export feature will be available soon.')
                        ->send();
                }),
        ];
    }
}
