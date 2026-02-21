<?php

namespace App\Filament\Developer\Pages;

use App\Models\DomeDocConcept;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class ConceptView extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected string $view = 'filament.developer.pages.concept-view';

    protected static ?string $slug = 'concept/{record}';

    protected static bool $shouldRegisterNavigation = false;

    public ?DomeDocConcept $record = null;

    public function mount(int|DomeDocConcept $record): void
    {
        $this->record = $record instanceof DomeDocConcept ? $record : DomeDocConcept::findOrFail($record);
    }

    public function getTitle(): string
    {
        return $this->record?->title ?? 'Concept Detail';
    }

    public function getBreadcrumbs(): array
    {
        return [
            url('/developer/dashboard') => 'Dashboard',
            url('/developer/concepts-list') => 'Concepts',
            '#' => $this->record?->title ?? 'Concept',
        ];
    }

    public function getCategoryColor(): string
    {
        return match (strtolower($this->record?->category ?? '')) {
            'architecture' => 'blue',
            'design pattern' => 'purple',
            'business logic' => 'amber',
            'integration' => 'green',
            'security' => 'red',
            default => 'gray',
        };
    }
}
