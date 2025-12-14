<?php

namespace App\Filament\Resources\SalesInvoiceHeads;

use App\Filament\Resources\SalesInvoiceHeads\Pages\CreateSalesInvoiceHead;
use App\Filament\Resources\SalesInvoiceHeads\Pages\EditSalesInvoiceHead;
use App\Filament\Resources\SalesInvoiceHeads\Pages\ListSalesInvoiceHeads;
use App\Filament\Resources\SalesInvoiceHeads\Pages\ViewSalesInvoiceHead;
use App\Filament\Resources\SalesInvoiceHeads\Schemas\SalesInvoiceHeadForm;
use App\Filament\Resources\SalesInvoiceHeads\Schemas\SalesInvoiceHeadInfolist;
use App\Filament\Resources\SalesInvoiceHeads\Tables\SalesInvoiceHeadsTable;
use App\Models\SalesInvoiceHead;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SalesInvoiceHeadResource extends Resource
{
    protected static ?string $model = SalesInvoiceHead::class;
    protected static ?string $navigationLabel = 'Sales Invoice Head';
    protected static ?string $pluralLabel = 'Sales Invoice Heads';
    protected static ?string $modelLabel = 'Sales Invoice Head';
    protected static string | UnitEnum | null $navigationGroup = 'Import';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;
    protected static ?int $navigationSort = 0;
    public static function form(Schema $schema): Schema
    {
        return SalesInvoiceHeadForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SalesInvoiceHeadInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SalesInvoiceHeadsTable::configure($table);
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
            'index' => ListSalesInvoiceHeads::route('/'),
            // 'create' => CreateSalesInvoiceHead::route('/create'),
            'view' => ViewSalesInvoiceHead::route('/{record}'),
            // 'edit' => EditSalesInvoiceHead::route('/{record}/edit'),
        ];
    }
}
