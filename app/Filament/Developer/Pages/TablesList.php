<?php

namespace App\Filament\Developer\Pages;

use App\Models\DomeDocTable;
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
    public string $filterConnection = '';

    public function mount(): void
    {
        $this->loadTables();
    }

    public function loadTables(): void
    {
        $query = DomeDocTable::query();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('table_name', 'like', '%' . $this->search . '%')
                  ->orWhere('purpose', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->filterConnection) {
            $query->where('connection', $this->filterConnection);
        }

        $this->tables = $query->orderBy('connection')->orderBy('table_name')->get();
    }

    public function updatedSearch(): void
    {
        $this->loadTables();
    }

    public function updatedFilterConnection(): void
    {
        $this->loadTables();
    }

    public function getConnections(): Collection
    {
        return DomeDocTable::select('connection')->distinct()->orderBy('connection')->pluck('connection');
    }
}
