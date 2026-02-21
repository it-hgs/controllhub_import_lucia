<?php

namespace App\Filament\Sales\Traits;

use Livewire\Attributes\On;
use Carbon\Carbon;

trait HasDashboardFilter
{
    public ?string $filterStartDate = null;
    public ?string $filterEndDate = null;
    public string $filterPreset = '3months'; // default

    public function mountHasDashboardFilter(): void
    {
        $this->setDefaultDates();
    }

    #[On('dashboard-filter-updated')]
    public function onDashboardFilterUpdated(string $startDate, string $endDate, string $preset): void
    {
        $this->filterStartDate = $startDate;
        $this->filterEndDate = $endDate;
        $this->filterPreset = $preset;
    }

    protected function setDefaultDates(): void
    {
        // Default: 3 bulan terakhir
        $this->filterEndDate = Carbon::now()->format('Y-m-d');
        $this->filterStartDate = Carbon::now()->subMonths(3)->startOfMonth()->format('Y-m-d');
    }

    protected function getFilterStartDate(): string
    {
        return $this->filterStartDate ?? Carbon::now()->subMonths(3)->startOfMonth()->format('Y-m-d');
    }

    protected function getFilterEndDate(): string
    {
        return $this->filterEndDate ?? Carbon::now()->format('Y-m-d');
    }

    protected function getFilterLabel(): string
    {
        $start = Carbon::parse($this->getFilterStartDate());
        $end = Carbon::parse($this->getFilterEndDate());
        
        return $start->format('d M Y') . ' - ' . $end->format('d M Y');
    }
}
