<?php

namespace App\Filament\Developer\Pages;

use App\Models\DomeDocConcept;
use App\Models\DomeDocErd;
use App\Models\DomeDocTable;
use App\Models\DomeDocWorkflow;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DocumentationDashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected string $view = 'filament.developer.pages.documentation-dashboard';

    protected static ?string $title = 'Developer Documentation';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 1;

    public Collection $connections;
    public array $stats;

    public function mount(): void
    {
        $this->connections = $this->getConnections();
        $this->stats = [
            'total_tables' => DomeDocTable::count(),
            'total_workflows' => DomeDocWorkflow::count(),
            'total_concepts' => DomeDocConcept::count(),
            'total_erds' => DomeDocErd::count(),
        ];
    }

    protected function getConnections(): Collection
    {
        // Group tables by database connection
        return DomeDocTable::select('connection')
            ->selectRaw('COUNT(*) as table_count')
            ->groupBy('connection')
            ->get()
            ->map(function ($item) {
                return [
                    'name' => $item->connection,
                    'slug' => Str::slug($item->connection),
                    'icon' => $this->getConnectionIcon($item->connection),
                    'color' => $this->getConnectionColor($item->connection),
                    'description' => $this->getConnectionDescription($item->connection),
                    'table_count' => $item->table_count,
                ];
            });
    }

    protected function getConnectionIcon(string $connection): string
    {
        return match (strtolower($connection)) {
            'mysql' => 'heroicon-o-circle-stack',
            'sqlsrv_tgu', 'sqlsrv' => 'heroicon-o-server-stack',
            'mysql_hr' => 'heroicon-o-users',
            default => 'heroicon-o-circle-stack',
        };
    }

    protected function getConnectionColor(string $connection): string
    {
        return match (strtolower($connection)) {
            'mysql' => 'blue',
            'sqlsrv_tgu', 'sqlsrv' => 'amber',
            'mysql_hr' => 'green',
            default => 'gray',
        };
    }

    protected function getConnectionDescription(string $connection): string
    {
        return match (strtolower($connection)) {
            'mysql' => 'DOME Local Database - Staging tables untuk import dan validasi.',
            'sqlsrv_tgu' => 'SQL Server RCM - Production database TGU untuk sync invoice dan SO.',
            'mysql_hr' => 'MySQL HR - Database HR untuk data cabang dan karyawan.',
            default => 'Database connection: ' . $connection,
        };
    }
}
