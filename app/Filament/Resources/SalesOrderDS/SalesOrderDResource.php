<?php

namespace App\Filament\Resources\SalesOrderDS;

use App\Filament\Resources\SalesOrderDS\Pages\CreateSalesOrderD;
use App\Filament\Resources\SalesOrderDS\Pages\EditSalesOrderD;
use App\Filament\Resources\SalesOrderDS\Pages\ListSalesOrderDS;
use App\Filament\Resources\SalesOrderDS\Pages\ViewSalesOrderD;
use App\Filament\Resources\SalesOrderDS\Schemas\SalesOrderDForm;
use App\Filament\Resources\SalesOrderDS\Schemas\SalesOrderDInfolist;
use App\Filament\Resources\SalesOrderDS\Tables\SalesOrderDSTable;
use App\Models\SalesOrderD;
use App\Models\VendorSalesOrderD;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SalesOrderDResource extends Resource
{
    protected static ?string $model = VendorSalesOrderD::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;
    
    protected static ?string $modelLabel = 'Vendor SO Import Detail';
    protected static ?string $pluralModelLabel = 'Vendor SO Import Detail';
    protected static ?string $navigationLabel = '1.2 Vendor SO Import Detail';
    
    protected static string|UnitEnum|null $navigationGroup = 'Vendor SO & Draft Ready';
    
    protected static ?int $navigationSort = -5;

    public static function form(Schema $schema): Schema
    {
        return SalesOrderDForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SalesOrderDInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SalesOrderDSTable::configure($table);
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
            'index' => ListSalesOrderDS::route('/'),
            'create' => CreateSalesOrderD::route('/create'),
            'view' => ViewSalesOrderD::route('/{record}'),
            'edit' => EditSalesOrderD::route('/{record}/edit'),
        ];
    }
}
