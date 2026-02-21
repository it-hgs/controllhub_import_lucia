<?php

namespace App\Filament\Sales\Widgets;

use App\Services\SalesDashboardService;
use Filament\Widgets\Widget;
use Livewire\Attributes\Computed;
use Carbon\Carbon;

class TopCollectorsWidget extends Widget
{
    protected int|string|array $columnSpan = 1;
    protected string $view = 'filament.sales.widgets.top-collectors-widget';

    #[Computed]
    public function collectors(): array
    {
        try {
            $service = app(SalesDashboardService::class);
            return $service->getPaymentBySalesperson(
                Carbon::now()->startOfMonth(),
                Carbon::now(),
                10
            );
        } catch (\Throwable $e) {
            return [];
        }
    }
}
