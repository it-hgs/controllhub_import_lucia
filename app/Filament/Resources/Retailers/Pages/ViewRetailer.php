<?php

namespace App\Filament\Resources\Retailers\Pages;

use App\Filament\Resources\Retailers\RetailerResource;
use App\Filament\Resources\Retailers\Widgets\CreditLimitWidget;
use App\Filament\Resources\Retailers\Widgets\CustomerSalesStatsWidget;
use App\Filament\Resources\Retailers\Widgets\PaymentHistoryWidget;
use App\Filament\Resources\Retailers\Widgets\RetailerInvoicesWidget;
use App\Filament\Resources\Retailers\Widgets\RetailerStatsWidget;
use App\Filament\Resources\Retailers\Widgets\SalesHistoryWidget;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;

class ViewRetailer extends ViewRecord
{
    protected static string $resource = RetailerResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected static ?string $title = 'Detail Customer';

    public function getTitle(): string
    {
        return $this->record->business_name ?? 'Detail Customer';
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            
            Action::make('whatsapp')
                ->label('WhatsApp')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('success')
                ->url(fn () => "https://wa.me/" . preg_replace('/[^0-9]/', '', $this->record->mobile ?? ''))
                ->openUrlInNewTab()
                ->visible(fn () => !empty($this->record->mobile)),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            // RetailerStatsWidget::class,
            // CreditLimitWidget::class,
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            CustomerSalesStatsWidget::class,
            RetailerInvoicesWidget::class,
            SalesHistoryWidget::class,
            PaymentHistoryWidget::class,
        ];
    }
}
