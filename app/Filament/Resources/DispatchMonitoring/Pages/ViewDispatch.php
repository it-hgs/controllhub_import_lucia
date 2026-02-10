<?php

namespace App\Filament\Resources\DispatchMonitoring\Pages;

use App\Filament\Resources\DispatchMonitoring\DispatchMonitoringResource;
use App\Filament\Resources\DispatchMonitoring\Schemas\DispatchMonitoringInfolist;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;

class ViewDispatch extends ViewRecord
{
    protected static string $resource = DispatchMonitoringResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    public function getTitle(): string|Htmlable
    {
        return 'Dispatch: ' . $this->record->Dpcth_code_h;
    }

    public function infolist(Schema $schema): Schema
    {
        return DispatchMonitoringInfolist::configure($schema);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Back to List')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(DispatchMonitoringResource::getUrl('index')),

            Action::make('print')
                ->label('Print Manifest')
                ->icon('heroicon-o-printer')
                ->color('info')
                ->action(function () {
                    Notification::make()
                        ->info()
                        ->title('Coming Soon')
                        ->body('Print feature will be available soon.')
                        ->send();
                }),
        ];
    }
}
