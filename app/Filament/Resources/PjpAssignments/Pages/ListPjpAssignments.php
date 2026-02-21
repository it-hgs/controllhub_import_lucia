<?php

namespace App\Filament\Resources\PjpAssignments\Pages;

use App\Filament\Resources\PjpAssignments\PjpAssignmentResource;
use App\Filament\Resources\PjpAssignments\Widgets\PjpAssignmentStatsWidget;
use App\Models\PjpAssignment;
use App\Models\PjpCode;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;

class ListPjpAssignments extends ListRecords
{
    protected static string $resource = PjpAssignmentResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            PjpAssignmentStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        // Get active PJP codes for today
        $activeTodayCodes = PjpCode::getActiveForToday()->pluck('code')->toArray();
        
        $tabs = [
            'all' => Tab::make('Semua')
                ->badge(fn () => PjpAssignment::count()),
                
            'today' => Tab::make('Hari Ini')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('pjp_code', $activeTodayCodes))
                ->badge(fn () => PjpAssignment::whereIn('pjp_code', $activeTodayCodes)->count())
                ->badgeColor('success')
                ->icon('heroicon-m-calendar'),
                
            'has_change' => Tab::make('Perubahan')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('has_change', true))
                ->badge(fn () => PjpAssignment::where('has_change', true)->count())
                ->badgeColor('warning')
                ->icon('heroicon-m-exclamation-triangle'),
                
            'not_synced' => Tab::make('Belum Sync')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_synced', false))
                ->badge(fn () => PjpAssignment::where('is_synced', false)->count())
                ->badgeColor('danger')
                ->icon('heroicon-m-clock'),
        ];
        
        // Add tabs for each PJP code group
        // Biweekly Odd (Week 1,3)
        $tabs['biweekly_odd'] = Tab::make('Minggu Ganjil')
            ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('pjp_code', ['B11', 'B12', 'B13', 'B14', 'B15', 'B16']))
            ->badge(fn () => PjpAssignment::whereIn('pjp_code', ['B11', 'B12', 'B13', 'B14', 'B15', 'B16'])->count())
            ->badgeColor('info');
            
        // Biweekly Even (Week 2,4)
        $tabs['biweekly_even'] = Tab::make('Minggu Genap')
            ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('pjp_code', ['B21', 'B22', 'B23', 'B24', 'B25', 'B26']))
            ->badge(fn () => PjpAssignment::whereIn('pjp_code', ['B21', 'B22', 'B23', 'B24', 'B25', 'B26'])->count())
            ->badgeColor('purple');
            
        // Weekly
        $tabs['weekly'] = Tab::make('Weekly')
            ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('pjp_code', ['W1', 'W2', 'W3', 'W4', 'W5', 'W6']))
            ->badge(fn () => PjpAssignment::whereIn('pjp_code', ['W1', 'W2', 'W3', 'W4', 'W5', 'W6'])->count())
            ->badgeColor('success');
        
        return $tabs;
    }
}
