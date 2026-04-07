<?php

namespace App\Filament\Resources\Retailers;

use App\Filament\Resources\Retailers\Pages\CreateRetailer;
use App\Filament\Resources\Retailers\Pages\EditRetailer;
use App\Filament\Resources\Retailers\Pages\ListRetailers;
use App\Filament\Resources\Retailers\Pages\ViewRetailer;
use App\Filament\Resources\Retailers\Schemas\RetailerForm;
use App\Filament\Resources\Retailers\Schemas\RetailerInfolist;
use App\Filament\Resources\Retailers\Tables\RetailersTable;
use App\Models\SqlServer\Retailer;
use BackedEnum;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RetailerResource extends Resource
{
    protected static ?string $model = Retailer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $navigationLabel = 'Customers';
    protected static ?string $pluralLabel = 'Customers';
    protected static ?string $modelLabel = 'Customer';
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'business_name';

    public static function form(Schema $schema): Schema
    {
        return RetailerForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RetailerInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RetailersTable::configure($table);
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
            'index' => ListRetailers::route('/'),
            'create' => CreateRetailer::route('/create'),
            'view' => ViewRetailer::route('/{record}'),
            'edit' => EditRetailer::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            return number_format(static::getModel()::count());
        } catch (\Exception $e) {
            return null; // Skip badge if SQL Server unavailable
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }
}
