<?php

namespace App\Filament\Resources\InvoiceStagingHS\Pages;

use App\Filament\Resources\InvoiceStagingHS\InvoiceStagingHResource;
use App\Services\InvoiceReconciliationService;
use Filament\Actions\CreateAction;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;

class ListInvoiceStagingHS extends ListRecords
{
    protected static string $resource = InvoiceStagingHResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tutorial')
                ->label('Panduan')
                ->icon('heroicon-o-academic-cap')
                ->color('info')
                ->url(route('filament.admin.pages.tutorial-import')),
            Action::make('run_matching')
                ->label('Run Matching')
                ->icon('heroicon-o-arrows-right-left')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Run Invoice Matching')
                ->modalDescription('This will match Invoice Staging data with Compare CSV data based on sales_order_number')
                ->action(function () {
                    $service = app(InvoiceReconciliationService::class);
                    $result = $service->matchInvoices();
                    
                    if ($result['success']) {
                        Notification::make()
                            ->title('Matching Completed')
                            ->body("Matched: {$result['matched']}, Discrepancies: {$result['discrepancies']}, Not Found: {$result['not_found']}")
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Matching Failed')
                            ->body($result['error'] ?? 'Unknown error')
                            ->danger()
                            ->send();
                    }
                }),
            // CreateAction::make(),
        ];
    }
}

