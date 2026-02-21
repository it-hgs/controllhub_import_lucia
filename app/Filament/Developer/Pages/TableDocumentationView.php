<?php

namespace App\Filament\Developer\Pages;

use App\Models\DomeDocTable;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class TableDocumentationView extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected string $view = 'filament.developer.pages.table-documentation-view';

    protected static ?string $slug = 'table-detail/{record}';

    protected static bool $shouldRegisterNavigation = false;

    public ?DomeDocTable $record = null;

    public function mount(int|DomeDocTable $record): void
    {
        $this->record = $record instanceof DomeDocTable ? $record : DomeDocTable::findOrFail($record);
    }

    public function getTitle(): string
    {
        return $this->record?->table_name ?? 'Table Documentation';
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/developer/dashboard') => 'Dashboard',
            url('/developer/module/' . urlencode($this->record?->module ?? '')) => $this->record?->module ?? 'Module',
            '#' => $this->record?->table_name ?? 'Table',
        ];
    }
}
