<?php

namespace App\Filament\Pages;

use App\Services\DispatchReconciliationService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use UnitEnum;

class DispatchReconciliationDashboard extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static string|null $navigationLabel = 'Reconciliation';
    protected static string|null $title = 'Dispatch Reconciliation Dashboard';
    protected static string|UnitEnum|null $navigationGroup = 'Dispatch Monitoring';
    protected static int|null $navigationSort = 2;

    protected string $view = 'filament.pages.dispatch-reconciliation-dashboard';

    protected Width|string|null $maxContentWidth = Width::Full;

    public ?string $dateFrom = null;
    public ?string $dateTo = null;
    public ?string $activeTab = 'overview';

    public function mount(): void
    {
        // Get latest dispatch date from system
        $latestDate = \App\Models\SqlServer\DispatchMain::where('rec_status', '1')
            ->max('Dptch_date');
        
        $latestDate = $latestDate ? Carbon::parse($latestDate) : now();
        
        $this->dateFrom = $latestDate->copy()->subDays(7)->format('Y-m-d');
        $this->dateTo = $latestDate->format('Y-m-d');
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Section::make('Filter')
                    ->columns(3)
                    ->schema([
                        DatePicker::make('dateFrom')
                            ->label('From Date')
                            ->default(now()->subDays(7))
                            ->live(),

                        DatePicker::make('dateTo')
                            ->label('To Date')
                            ->default(now())
                            ->live(),
                    ]),
            ]);
    }

    public function getSummary(): array
    {
        $service = app(DispatchReconciliationService::class);
        
        return $service->getReconciliationSummary(
            $this->dateFrom ? Carbon::parse($this->dateFrom) : null,
            $this->dateTo ? Carbon::parse($this->dateTo) : null
        );
    }

    public function getPendingHandovers(): \Illuminate\Support\Collection
    {
        $service = app(DispatchReconciliationService::class);
        
        return $service->getPendingHandovers(
            $this->dateFrom ? Carbon::parse($this->dateFrom) : null,
            $this->dateTo ? Carbon::parse($this->dateTo) : null,
            50
        );
    }

    public function getTrend(): array
    {
        $service = app(DispatchReconciliationService::class);
        return $service->getReconciliationTrend(7);
    }

    public function setActiveTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function getDispatchDetail(string $dispatchCode): array
    {
        $service = app(DispatchReconciliationService::class);
        return $service->getDispatchReconciliationDetail($dispatchCode);
    }

    public function refreshData(): void
    {
        // Force refresh by re-mounting
        $this->dispatch('$refresh');
    }
}
