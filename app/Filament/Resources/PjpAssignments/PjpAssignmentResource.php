<?php

namespace App\Filament\Resources\PjpAssignments;

use App\Filament\Resources\PjpAssignments\Pages\CreatePjpAssignment;
use App\Filament\Resources\PjpAssignments\Pages\EditPjpAssignment;
use App\Filament\Resources\PjpAssignments\Pages\ListPjpAssignments;
use App\Filament\Resources\PjpAssignments\Pages\ViewPjpAssignment;
use App\Filament\Resources\PjpAssignments\Schemas\PjpAssignmentForm;
use App\Filament\Resources\PjpAssignments\Schemas\PjpAssignmentInfolist;
use App\Filament\Resources\PjpAssignments\Tables\PjpAssignmentsTable;
use App\Models\PjpAssignment;
use App\Models\PjpCode;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PjpAssignmentResource extends Resource
{
    protected static ?string $model = PjpAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $recordTitleAttribute = 'retailer_code';
    
    protected static ?string $navigationLabel = 'PJP Assignment';
    
    protected static ?string $modelLabel = 'PJP Assignment';
    
    protected static ?string $pluralModelLabel = 'PJP Assignments';
    
    // protected static ?string $navigationGroup = 'PJP Management';
    protected static string|UnitEnum|null $navigationGroup = 'PJP Management';
    
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return PjpAssignmentForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PjpAssignmentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PjpAssignmentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    public static function getNavigationBadge(): ?string
    {
        // Show count of today's active PJP codes
        $activeCodes = PjpCode::getActiveForToday()->pluck('code')->toArray();
        $todayCount = static::getModel()::whereIn('pjp_code', $activeCodes)->count();
        
        return $todayCount > 0 ? (string) $todayCount : null;
    }
    
    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }
    
    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Toko yang harus ditagih hari ini';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPjpAssignments::route('/'),
            'create' => CreatePjpAssignment::route('/create'),
            'view' => ViewPjpAssignment::route('/{record}'),
            'edit' => EditPjpAssignment::route('/{record}/edit'),
        ];
    }
}
