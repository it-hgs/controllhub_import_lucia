<?php

namespace App\Filament\Resources\SalesOrderHS;

use App\Filament\Resources\SalesOrderHS\Pages\CreateSalesOrderH;
use App\Filament\Resources\SalesOrderHS\Pages\EditSalesOrderH;
use App\Filament\Resources\SalesOrderHS\Pages\ListSalesOrderHS;
use App\Filament\Resources\SalesOrderHS\Pages\ViewSalesOrderH;
use App\Filament\Resources\SalesOrderHS\Schemas\SalesOrderHForm;
use App\Filament\Resources\SalesOrderHS\Schemas\SalesOrderHInfolist;
use App\Filament\Resources\SalesOrderHS\Tables\SalesOrderHSTable;
use App\Models\SalesOrderH;
use App\Models\VendorSalesOrderH;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SalesOrderHResource extends Resource
{
    protected static ?string $model = VendorSalesOrderH::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;
    protected static ?string $modelLabel = 'Vendor SO Import Heading';
    protected static ?string $pluralModelLabel = 'Vendor SO Import Heading';
    protected static ?string $navigationLabel = '1.1 Vendor SO Import Heading';
    
    protected static string|UnitEnum|null $navigationGroup = 'Vendor SO & Draft Ready';
    
    protected static ?int $navigationSort = -6;
    protected static ?string $slug = 'sales-order-h-s';

    public static function form(Schema $schema): Schema
    {
        return SalesOrderHForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SalesOrderHInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SalesOrderHSTable::configure($table);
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
            'index' => ListSalesOrderHS::route('/'),
            'create' => CreateSalesOrderH::route('/create'),
            'view' => ViewSalesOrderH::route('/{record}'),
            'edit' => EditSalesOrderH::route('/{record}/edit'),
        ];
    }
}
