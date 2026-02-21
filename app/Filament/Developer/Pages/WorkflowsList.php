<?php

namespace App\Filament\Developer\Pages;

use App\Models\DomeDocWorkflow;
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

    public function mount(): void
    {
        $this->loadWorkflows();
    }

    public function loadWorkflows(): void
    {
        $query = DomeDocWorkflow::query();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('title', 'like', '%' . $this->search . '%')
                  ->orWhere('summary', 'like', '%' . $this->search . '%')
                  ->orWhere('slug', 'like', '%' . $this->search . '%');
            });
        }

        $this->workflows = $query->orderBy('title')->get();
    }

    public function updatedSearch(): void
    {
        $this->loadWorkflows();
    }
}
