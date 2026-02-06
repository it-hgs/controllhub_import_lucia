<?php

namespace App\Filament\Resources\InvoiceStagingDS;

use App\Filament\Resources\InvoiceStagingDS\Pages\CreateInvoiceStagingD;
use App\Filament\Resources\InvoiceStagingDS\Pages\EditInvoiceStagingD;
use App\Filament\Resources\InvoiceStagingDS\Pages\ListInvoiceStagingDS;
use App\Filament\Resources\InvoiceStagingDS\Schemas\InvoiceStagingDForm;
use App\Filament\Resources\InvoiceStagingDS\Tables\InvoiceStagingDSTable;
use App\Models\InvoiceStagingD;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class InvoiceStagingDResource extends Resource
{
    protected static ?string $model = InvoiceStagingD::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?string $recordTitleAttribute = 'distributor_stock_keeping_unit';
    
    protected static ?string $navigationLabel = 'Invoice Staging Detail';
    
    protected static string|UnitEnum|null $navigationGroup = 'Invoice Management';
    
    protected static ?int $navigationSort = 2;
    
    protected static bool $shouldRegisterNavigation = false; // Hide from navigation

    public static function form(Schema $schema): Schema
    {
        return InvoiceStagingDForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvoiceStagingDSTable::configure($table);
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
            'index' => ListInvoiceStagingDS::route('/'),
            'create' => CreateInvoiceStagingD::route('/create'),
            'edit' => EditInvoiceStagingD::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
