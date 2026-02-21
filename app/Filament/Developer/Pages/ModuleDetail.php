<?php

namespace App\Filament\Developer\Pages;

use App\Models\DomeDocTable;
use App\Models\DomeDocWorkflow;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class ModuleDetail extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.developer.pages.module-detail';

    protected static ?string $slug = 'connection/{connection}';

    protected static bool $shouldRegisterNavigation = false;

    public string $connection = '';
    public Collection $workflows;
    public Collection $tables;

    public function mount(string $connection): void
    {
        $this->connection = urldecode($connection);
        $this->workflows = DomeDocWorkflow::all(); // Workflows don't have connection
        $this->tables = DomeDocTable::where('connection', $this->connection)->get();
    }

    public function getTitle(): string
    {
        return $this->getConnectionLabel() . ' Tables';
    }

    public function getConnectionLabel(): string
    {
        return match (strtolower($this->connection)) {
            'mysql' => 'DOME Local (MySQL)',
            'sqlsrv_tgu' => 'RCM SQL Server',
            'mysql_hr' => 'HR Database',
            default => $this->connection,
        };
    }

    public function getModuleIcon(): string
    {
        return match (strtolower($this->connection)) {
            'mysql' => 'heroicon-o-circle-stack',
            'sqlsrv_tgu', 'sqlsrv' => 'heroicon-o-server-stack',
            'mysql_hr' => 'heroicon-o-users',
            default => 'heroicon-o-circle-stack',
        };
    }

    public function getModuleColor(): string
    {
        return match (strtolower($this->connection)) {
            'mysql' => 'blue',
            'sqlsrv_tgu', 'sqlsrv' => 'amber',
            'mysql_hr' => 'green',
            default => 'gray',
        };
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/developer/dashboard') => 'Dashboard',
            '#' => $this->getConnectionLabel(),
        ];
    }
}
