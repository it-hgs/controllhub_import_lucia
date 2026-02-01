<?php

namespace App\Filament\Developer\Pages;

use App\Models\DocDomeWorkflow;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class WorkflowsList extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected string $view = 'filament.developer.pages.workflows-list';

    protected static ?string $title = 'All Workflows';

    protected static ?string $navigationLabel = 'Workflows';

    protected static string|UnitEnum|null $navigationGroup = 'Documentation';

    protected static ?int $navigationSort = 5;

    public Collection $workflows;
    public string $search = '';
    public string $filterModule = '';

    public function mount(): void
    {
        $this->loadWorkflows();
    }

    public function loadWorkflows(): void
    {
        $query = DocDomeWorkflow::query();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('description', 'like', '%' . $this->search . '%')
                  ->orWhere('code', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->filterModule) {
            $query->where('module', $this->filterModule);
        }

        $this->workflows = $query->orderBy('module')->orderBy('name')->get();
    }

    public function updatedSearch(): void
    {
        $this->loadWorkflows();
    }

    public function updatedFilterModule(): void
    {
        $this->loadWorkflows();
    }

    public function getModules(): Collection
    {
        return DocDomeWorkflow::select('module')->distinct()->orderBy('module')->pluck('module');
    }
}
