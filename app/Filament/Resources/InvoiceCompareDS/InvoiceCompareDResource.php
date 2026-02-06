<?php

namespace App\Filament\Resources\InvoiceCompareDS;

use App\Filament\Resources\InvoiceCompareDS\Pages\CreateInvoiceCompareD;
use App\Filament\Resources\InvoiceCompareDS\Pages\EditInvoiceCompareD;
use App\Filament\Resources\InvoiceCompareDS\Pages\ListInvoiceCompareDS;
use App\Filament\Resources\InvoiceCompareDS\Pages\ViewInvoiceCompareD;
use App\Filament\Resources\InvoiceCompareDS\Schemas\InvoiceCompareDForm;
use App\Filament\Resources\InvoiceCompareDS\Schemas\InvoiceCompareDInfolist;
use App\Filament\Resources\InvoiceCompareDS\Tables\InvoiceCompareDSTable;
use App\Models\InvoiceCompareD;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class InvoiceCompareDResource extends Resource
{
    protected static ?string $model = InvoiceCompareD::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;
    
    protected static ?string $recordTitleAttribute = 'line_number';
    
    protected static ?string $navigationLabel = 'Invoice Compare Detail';
    
    protected static ?string $modelLabel = 'Invoice Compare Detail';
    
    protected static ?string $pluralModelLabel = 'Invoice Compare Details';
    
    protected static string|UnitEnum|null $navigationGroup = 'Invoice Management';
    
    protected static ?int $navigationSort = 4;
    
    protected static bool $shouldRegisterNavigation = true;

    public static function form(Schema $schema): Schema
    {
        return InvoiceCompareDForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return InvoiceCompareDInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvoiceCompareDSTable::configure($table);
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
            'index' => ListInvoiceCompareDS::route('/'),
            'create' => CreateInvoiceCompareD::route('/create'),
            'view' => ViewInvoiceCompareD::route('/{record}'),
            'edit' => EditInvoiceCompareD::route('/{record}/edit'),
        ];
    }
}
