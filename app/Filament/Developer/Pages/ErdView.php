<?php

namespace App\Filament\Developer\Pages;

use App\Models\DomeDocErd;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ErdView extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected string $view = 'filament.developer.pages.erd-view';

    protected static ?string $slug = 'erd/{record}';

    protected static bool $shouldRegisterNavigation = false;

    public ?DomeDocErd $record = null;

    public function mount(int|DomeDocErd $record): void
    {
        $this->record = $record instanceof DomeDocErd ? $record : DomeDocErd::findOrFail($record);
    }

    public function getTitle(): string
    {
        return $this->record?->title ?? 'ERD Detail';
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/developer/dashboard') => 'Dashboard',
            url('/developer/erds-list') => 'ERD Diagrams',
            '#' => $this->record?->title ?? 'ERD',
        ];
    }

    public function getScopeColor(): string
    {
        return match (strtolower($this->record?->scope ?? '')) {
            'full' => 'purple',
            'module' => 'blue',
            'feature' => 'green',
            default => 'gray',
        };
    }
}
