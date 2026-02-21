<?php

namespace App\Filament\Sales\Widgets;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Widgets\Widget;
use Carbon\Carbon;

class DashboardFilterWidget extends Widget implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.sales.widgets.dashboard-filter-widget';
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = -100; // Always first

    public ?string $startDate = null;
    public ?string $endDate = null;

    public function mount(): void
    {
        // Default: 1 tahun terakhir
        $this->endDate = Carbon::now()->format('Y-m-d');
        $this->startDate = Carbon::now()->subYear()->format('Y-m-d');
        
        // Broadcast initial filter
        $this->broadcastFilter();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                DatePicker::make('startDate')
                    ->label('Start date')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->default($this->startDate)
                    ->required(),

                DatePicker::make('endDate')
                    ->label('End date')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->default($this->endDate)
                    ->required(),
            ])
            ->columns(2);
    }

    public function applyFilter(): void
    {
        $this->broadcastFilter();
    }

    public function broadcastFilter(): void
    {
        $this->dispatch('dashboard-filter-updated', 
            startDate: $this->startDate,
            endDate: $this->endDate
        );
    }

    public function getFilterSummary(): string
    {
        if (!$this->startDate || !$this->endDate) {
            return '';
        }
        
        $start = Carbon::parse($this->startDate);
        $end = Carbon::parse($this->endDate);
        
        return $start->format('d M Y') . ' - ' . $end->format('d M Y');
    }
}
