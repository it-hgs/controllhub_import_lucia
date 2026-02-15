<?php

namespace App\Filament\Resources\InvoiceReadyDS;

use App\Filament\Resources\InvoiceReadyDS\Pages\CreateInvoiceReadyD;
use App\Filament\Resources\InvoiceReadyDS\Pages\EditInvoiceReadyD;
use App\Filament\Resources\InvoiceReadyDS\Pages\ListInvoiceReadyDS;
use App\Filament\Resources\InvoiceReadyDS\Pages\ViewInvoiceReadyD;
use App\Filament\Resources\InvoiceReadyDS\Schemas\InvoiceReadyDForm;
use App\Filament\Resources\InvoiceReadyDS\Schemas\InvoiceReadyDInfolist;
use App\Filament\Resources\InvoiceReadyDS\Tables\InvoiceReadyDSTable;
use App\Models\InvoiceReadyD;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class InvoiceReadyDResource extends Resource
{
    protected static ?string $model = InvoiceReadyD::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;
    
    protected static ?string $navigationLabel = '2.2 Invoice Ready Detail';
    
    protected static string|UnitEnum|null $navigationGroup = 'Vendor SO & Draft Ready';
    protected static ?int $navigationSort = -3;

    public static function form(Schema $schema): Schema
    {
        return InvoiceReadyDForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return InvoiceReadyDInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvoiceReadyDSTable::configure($table);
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
            'index' => ListInvoiceReadyDS::route('/'),
            'create' => CreateInvoiceReadyD::route('/create'),
            'view' => ViewInvoiceReadyD::route('/{record}'),
            'edit' => EditInvoiceReadyD::route('/{record}/edit'),
        ];
    }
}
