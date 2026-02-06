<?php

namespace App\Filament\Resources\SoInvoices;

use App\Filament\Resources\SoInvoices\Pages\CreateSoInvoice;
use App\Filament\Resources\SoInvoices\Pages\EditSoInvoice;
use App\Filament\Resources\SoInvoices\Pages\ListSoInvoices;
use App\Filament\Resources\SoInvoices\Pages\ViewSoInvoice;
use App\Filament\Resources\SoInvoices\Schemas\SoInvoiceForm;
use App\Filament\Resources\SoInvoices\Schemas\SoInvoiceInfolist;
use App\Filament\Resources\SoInvoices\Tables\SoInvoicesTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Models\SoInvoiceH;
use UnitEnum;

class SoInvoiceResource extends Resource
{
    protected static ?string $model = SoInvoiceH::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCurrencyDollar;

    protected static ?string $navigationLabel = 'Sales Order Invoice';
    protected static ?string $pluralLabel = 'Sales Order Invoices';
    protected static ?string $modelLabel = 'Sales Order Invoice';
    protected static string|UnitEnum|null $navigationGroup = 'Import';

    public static function form(Schema $schema): Schema
    {
        return SoInvoiceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SoInvoiceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SoInvoicesTable::configure($table);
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
            'index' => ListSoInvoices::route('/'),
            'view' => ViewSoInvoice::route('/{record}'),
            // 'edit' => EditSoInvoice::route('/{record}/edit'),
        ];
    }
}
