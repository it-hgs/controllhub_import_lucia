<?php

namespace App\Filament\Resources\InvoiceCompareHS;

use App\Filament\Resources\InvoiceCompareHS\Pages\CreateInvoiceCompareH;
use App\Filament\Resources\InvoiceCompareHS\Pages\EditInvoiceCompareH;
use App\Filament\Resources\InvoiceCompareHS\Pages\ListInvoiceCompareHS;
use App\Filament\Resources\InvoiceCompareHS\Pages\ViewInvoiceCompareH;
use App\Filament\Resources\InvoiceCompareHS\Schemas\InvoiceCompareHForm;
use App\Filament\Resources\InvoiceCompareHS\Schemas\InvoiceCompareHInfolist;
use App\Filament\Resources\InvoiceCompareHS\Tables\InvoiceCompareHSTable;
use App\Models\InvoiceCompareH;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class InvoiceCompareHResource extends Resource
{
    protected static ?string $model = InvoiceCompareH::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;
    
    protected static ?string $recordTitleAttribute = 'invoice_number';
    
    protected static ?string $navigationLabel = 'Invoice Compare Head';
    
    protected static ?string $modelLabel = 'Invoice Compare';
    
    protected static ?string $pluralModelLabel = 'Invoice Compares';
    
    protected static string|UnitEnum|null $navigationGroup = 'Invoice Management';
    
    protected static ?int $navigationSort = 3;
    
    protected static bool $shouldRegisterNavigation = true;

    public static function form(Schema $schema): Schema
    {
        return InvoiceCompareHForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return InvoiceCompareHInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvoiceCompareHSTable::configure($table);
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
            'index' => ListInvoiceCompareHS::route('/'),
            'create' => CreateInvoiceCompareH::route('/create'),
            'view' => ViewInvoiceCompareH::route('/{record}'),
            'edit' => EditInvoiceCompareH::route('/{record}/edit'),
        ];
    }
}
