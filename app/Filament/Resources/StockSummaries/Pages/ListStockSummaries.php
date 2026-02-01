<?php

namespace App\Filament\Resources\StockSummaries\Pages;

use App\Filament\Resources\StockSummaries\StockSummaryResource;
use App\Services\StockSyncService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListStockSummaries extends ListRecords
{
    protected static string $resource = StockSummaryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')
                ->label('Sync from RCM')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Sync Stock Data')
                ->modalDescription('This will fetch the latest stock data from RCM. This may take 1-2 minutes.')
                ->modalSubmitActionLabel('Start Sync')
                ->action(function () {
                    try {
                        $service = new StockSyncService();
                        $log = $service->fullSync('manual');
                        
                        Notification::make()
                            ->success()
                            ->title('Sync Completed')
                            ->body("Created: {$log->records_created}, Updated: {$log->records_updated}")
                            ->send();
                    } catch (\Exception $e) {
                        Notification::make()
                            ->danger()
                            ->title('Sync Failed')
                            ->body($e->getMessage())
                            ->send();
                    }
                }),
                
            Action::make('sync_info')
                ->label('Last Sync')
                ->icon('heroicon-o-information-circle')
                ->color('gray')
                ->modalHeading('Sync Information')
                ->modalContent(function () {
                    $info = StockSyncService::getLastSyncInfo();
                    
                    return view('filament.components.sync-info', [
                        'info' => $info,
                    ]);
                })
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),
        ];
    }
}
