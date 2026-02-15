<?php

namespace App\Filament\Resources\SoRejecteds;

use App\Filament\Resources\SoRejecteds\Pages\CreateSoRejected;
use App\Filament\Resources\SoRejecteds\Pages\EditSoRejected;
use App\Filament\Resources\SoRejecteds\Pages\ListSoRejecteds;
use App\Filament\Resources\SoRejecteds\Pages\ViewSoRejected;
use App\Filament\Resources\SoRejecteds\Schemas\SoRejectedForm;
use App\Filament\Resources\SoRejecteds\Schemas\SoRejectedInfolist;
use App\Filament\Resources\SoRejecteds\Tables\SoRejectedsTable;
use App\Models\VendorSalesOrderDRejected;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SoRejectedResource extends Resource
{
    protected static ?string $model = VendorSalesOrderDRejected::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedXCircle;
    
    protected static ?string $navigationLabel = 'SKU Rejected';
    
    protected static ?string $modelLabel = 'SKU Rejected';
    
    protected static ?string $pluralModelLabel = 'SKU Rejected';
    
    protected static string|UnitEnum|null $navigationGroup = 'Vendor SO & Draft Ready';
    
    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }
    
    public static function getNavigationBadgeColor(): ?string
    {
        $count = static::getModel()::count();
        return $count > 0 ? 'danger' : 'gray';
    }

    public static function form(Schema $schema): Schema
    {
        return SoRejectedForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SoRejectedInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SoRejectedsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSoRejecteds::route('/'),
            'view' => ViewSoRejected::route('/{record}'),
        ];
    }
    
    public static function canCreate(): bool
    {
        return false;
    }
}
