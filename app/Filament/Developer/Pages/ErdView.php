<?php

namespace App\Filament\Developer\Pages;

use App\Models\DocDomeErd;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ErdView extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected string $view = 'filament.developer.pages.erd-view';

    protected static ?string $slug = 'erd/{record}';

    protected static bool $shouldRegisterNavigation = false;

    public ?DocDomeErd $record = null;

    public function mount(int|DocDomeErd $record): void
    {
        $this->record = $record instanceof DocDomeErd ? $record : DocDomeErd::findOrFail($record);
    }

    public function getTitle(): string
    {
        return $this->record?->name ?? 'ERD Detail';
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/developer/dashboard') => 'Dashboard',
            url('/developer/erds-list') => 'ERD Diagrams',
            '#' => $this->record?->name ?? 'ERD',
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
