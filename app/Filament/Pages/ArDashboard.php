<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use App\Filament\Widgets\ArSummaryWidget;
use App\Filament\Widgets\ArByStoreTypeWidget;
use App\Filament\Widgets\ArTopCustomersWidget;
use App\Filament\Widgets\CollectionPerformanceWidget;
use App\Filament\Widgets\PaymentSourceWidget;
use App\Filament\Widgets\PaymentMethodWidget;

class ArDashboard extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'AR Dashboard';
    protected static ?string $title = 'Accounts Receivable Dashboard';
    protected static string|\UnitEnum|null $navigationGroup = 'Finance';
    protected static ?int $navigationSort = 1;
    
    protected Width|string|null $maxContentWidth = Width::Full;

    public function getView(): string
    {
        return 'filament.pages.ar-dashboard';
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ArSummaryWidget::class,
            PaymentSourceWidget::class,
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            ArByStoreTypeWidget::class,
            CollectionPerformanceWidget::class,
            PaymentMethodWidget::class,
            ArTopCustomersWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 3;
    }
}
