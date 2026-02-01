<?php

namespace App\Filament\Developer\Pages;

use App\Models\DocDomeTable;
use App\Models\DocDomeWorkflow;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class ModuleDetail extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.developer.pages.module-detail';

    protected static ?string $slug = 'module/{module}';

    protected static bool $shouldRegisterNavigation = false;

    public string $module = '';
    public Collection $workflows;
    public Collection $tables;

    public function mount(string $module): void
    {
        $this->module = urldecode($module);
        $this->workflows = DocDomeWorkflow::where('module', $this->module)->get();
        $this->tables = DocDomeTable::where('module', $this->module)->get();
    }

    public function getTitle(): string
    {
        return $this->module . ' Documentation';
    }

    public function getModuleIcon(): string
    {
        return match (strtolower($this->module)) {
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

    public function getModuleColor(): string
    {
        return match (strtolower($this->module)) {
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

    public function getBreadcrumbs(): array
    {
        return [
            url('/developer/dashboard') => 'Dashboard',
            '#' => $this->module,
        ];
    }
}
