<?php

namespace App\Filament\Developer\Pages;

use App\Models\DocDomeConcept;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class ConceptsList extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected string $view = 'filament.developer.pages.concepts-list';

    protected static ?string $title = 'Architecture & Concepts';

    protected static ?string $navigationLabel = 'Concepts';

    protected static string|UnitEnum|null $navigationGroup = 'Documentation';

    protected static ?int $navigationSort = 2;

    public Collection $concepts;

    public function mount(): void
    {
        $this->concepts = DocDomeConcept::orderBy('category')->orderBy('title')->get();
    }

    public function getCategoryIcon(string $category): string
    {
        return match (strtolower($category)) {
            'architecture' => 'heroicon-o-building-library',
            'design pattern' => 'heroicon-o-puzzle-piece',
            'business logic' => 'heroicon-o-cog-6-tooth',
            'integration' => 'heroicon-o-arrows-right-left',
            'security' => 'heroicon-o-shield-check',
            default => 'heroicon-o-light-bulb',
        };
    }

    public function getCategoryColor(string $category): string
    {
        return match (strtolower($category)) {
            'architecture' => 'blue',
            'design pattern' => 'purple',
            'business logic' => 'amber',
            'integration' => 'green',
            'security' => 'red',
            default => 'gray',
        };
    }
}
