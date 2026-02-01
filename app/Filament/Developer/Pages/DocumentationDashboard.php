<?php

namespace App\Filament\Developer\Pages;

use App\Models\DocDomeConcept;
use App\Models\DocDomeErd;
use App\Models\DocDomeTable;
use App\Models\DocDomeWorkflow;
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

    public Collection $modules;
    public array $stats;

    public function mount(): void
    {
        $this->modules = $this->getModules();
        $this->stats = [
            'total_tables' => DocDomeTable::count(),
            'total_workflows' => DocDomeWorkflow::count(),
            'total_concepts' => DocDomeConcept::count(),
            'total_erds' => DocDomeErd::count(),
        ];
    }

    protected function getModules(): Collection
    {
        // Get unique modules from doc_dome tables
        $workflowModules = DocDomeWorkflow::select('module')
            ->selectRaw('COUNT(*) as workflow_count')
            ->groupBy('module')
            ->get()
            ->keyBy('module');

        $tableModules = DocDomeTable::select('module')
            ->selectRaw('COUNT(*) as table_count')
            ->groupBy('module')
            ->get()
            ->keyBy('module');

        // Merge and create module data
        $allModules = $workflowModules->keys()->merge($tableModules->keys())->unique();

        return $allModules->map(function ($module) use ($workflowModules, $tableModules) {
            return [
                'name' => $module,
                'slug' => Str::slug($module),
                'icon' => $this->getModuleIcon($module),
                'color' => $this->getModuleColor($module),
                'description' => $this->getModuleDescription($module),
                'workflow_count' => $workflowModules->get($module)?->workflow_count ?? 0,
                'table_count' => $tableModules->get($module)?->table_count ?? 0,
            ];
        })->sortBy('name')->values();
    }

    protected function getModuleIcon(string $module): string
    {
        return match (strtolower($module)) {
            'invoice' => 'heroicon-o-document-currency-dollar',
            'sales order', 'so' => 'heroicon-o-shopping-cart',
            'inventory' => 'heroicon-o-cube',
            'user', 'auth' => 'heroicon-o-users',
            'chat' => 'heroicon-o-chat-bubble-left-right',
            'activity' => 'heroicon-o-clock',
            'master data' => 'heroicon-o-circle-stack',
            default => 'heroicon-o-folder',
        };
    }

    protected function getModuleColor(string $module): string
    {
        return match (strtolower($module)) {
            'invoice' => 'amber',
            'sales order', 'so' => 'blue',
            'inventory' => 'green',
            'user', 'auth' => 'purple',
            'chat' => 'pink',
            'activity' => 'orange',
            'master data' => 'cyan',
            default => 'gray',
        };
    }

    protected function getModuleDescription(string $module): string
    {
        return match (strtolower($module)) {
            'invoice' => 'Sales Invoice Import & Sync System - CSV import, validation, dan sinkronisasi ke SQL Server.',
            'sales order', 'so' => 'Sales Order Management - Pengelolaan order penjualan.',
            'inventory' => 'Stock & Inventory Management - Manajemen stok dan persediaan.',
            'user', 'auth' => 'User Authentication & Management - Sistem autentikasi dan manajemen user.',
            'chat' => 'Real-time Chat System - Sistem chat antar user.',
            'activity' => 'Activity Logging & Audit Trail - Pencatatan aktivitas sistem.',
            'master data' => 'Master Data - Data dasar: Kendaraan, Parts, Warehouse, Supplier.',
            default => 'Dokumentasi modul ' . $module,
        };
    }
}
