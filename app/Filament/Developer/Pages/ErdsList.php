<?php

namespace App\Filament\Developer\Pages;

use App\Models\DomeDocErd;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class ErdsList extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected string $view = 'filament.developer.pages.erds-list';

    protected static ?string $title = 'Entity Relationship Diagrams';

    protected static ?string $navigationLabel = 'ERD Diagrams';

    protected static string|UnitEnum|null $navigationGroup = 'Database';

    protected static ?int $navigationSort = 3;

    public Collection $erds;

    public function mount(): void
    {
        $this->erds = DomeDocErd::orderBy('title')->get();
    }

    public function getScopeColor(string $scope): string
    {
        return match (strtolower($scope)) {
            'full' => 'purple',
            'module' => 'blue',
            'feature' => 'green',
            default => 'gray',
        };
    }
}
