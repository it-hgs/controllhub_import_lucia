<?php

namespace App\Filament\Resources\SalesInvoiceDetails;

use App\Filament\Resources\SalesInvoiceDetails\Pages\CreateSalesInvoiceDetail;
use App\Filament\Resources\SalesInvoiceDetails\Pages\EditSalesInvoiceDetail;
use App\Filament\Resources\SalesInvoiceDetails\Pages\ListSalesInvoiceDetails;
use App\Filament\Resources\SalesInvoiceDetails\Pages\ViewSalesInvoiceDetail;
use App\Filament\Resources\SalesInvoiceDetails\Schemas\SalesInvoiceDetailForm;
use App\Filament\Resources\SalesInvoiceDetails\Schemas\SalesInvoiceDetailInfolist;
use App\Filament\Resources\SalesInvoiceDetails\Tables\SalesInvoiceDetailsTable;
use App\Models\SalesInvoiceDetail;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SalesInvoiceDetailResource extends Resource
{
    protected static ?string $model = SalesInvoiceDetail::class;
    protected static string | UnitEnum | null $navigationGroup = 'Import';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return SalesInvoiceDetailForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SalesInvoiceDetailInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SalesInvoiceDetailsTable::configure($table);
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
            'index' => ListSalesInvoiceDetails::route('/'),
            // 'create' => CreateSalesInvoiceDetail::route('/create'),
            'view' => ViewSalesInvoiceDetail::route('/{record}'),
            // 'edit' => EditSalesInvoiceDetail::route('/{record}/edit'),
        ];
    }
}
