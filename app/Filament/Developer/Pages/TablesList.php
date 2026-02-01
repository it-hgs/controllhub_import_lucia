<?php

namespace App\Filament\Developer\Pages;

use App\Models\DocDomeTable;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class TablesList extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected string $view = 'filament.developer.pages.tables-list';

    protected static ?string $title = 'All Tables';

    protected static ?string $navigationLabel = 'Tables';

    protected static string|UnitEnum|null $navigationGroup = 'Database';

    protected static ?int $navigationSort = 4;

    public Collection $tables;
    public string $search = '';
    public string $filterModule = '';

    public function mount(): void
    {
        $this->loadTables();
    }

    public function loadTables(): void
    {
        $query = DocDomeTable::query();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('table_name', 'like', '%' . $this->search . '%')
                  ->orWhere('description', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->filterModule) {
            $query->where('module', $this->filterModule);
        }

        $this->tables = $query->orderBy('module')->orderBy('table_name')->get();
    }

    public function updatedSearch(): void
    {
        $this->loadTables();
    }

    public function updatedFilterModule(): void
    {
        $this->loadTables();
    }

    public function getModules(): Collection
    {
        return DocDomeTable::select('module')->distinct()->orderBy('module')->pluck('module');
    }
}
