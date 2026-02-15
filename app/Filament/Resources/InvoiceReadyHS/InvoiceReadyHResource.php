<?php

namespace App\Filament\Resources\InvoiceReadyHS;

use App\Filament\Resources\InvoiceReadyHS\Pages\CreateInvoiceReadyH;
use App\Filament\Resources\InvoiceReadyHS\Pages\EditInvoiceReadyH;
use App\Filament\Resources\InvoiceReadyHS\Pages\ListInvoiceReadyHS;
use App\Filament\Resources\InvoiceReadyHS\Pages\ViewInvoiceReadyH;
use App\Filament\Resources\InvoiceReadyHS\Schemas\InvoiceReadyHForm;
use App\Filament\Resources\InvoiceReadyHS\Schemas\InvoiceReadyHInfolist;
use App\Filament\Resources\InvoiceReadyHS\Tables\InvoiceReadyHSTable;
use App\Models\InvoiceReadyH;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class InvoiceReadyHResource extends Resource
{
    protected static ?string $model = InvoiceReadyH::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;
    protected static ?string $modelLabel = 'SO Siap kirim Heading';
    protected static ?string $pluralModelLabel = 'SO Siap kirim Heading';
    protected static ?string $navigationLabel = '2.1 SO Siap kirim Heading';
    protected static ?int $navigationSort = -4;
    
    protected static string|UnitEnum|null $navigationGroup = 'Vendor SO & Draft Ready';

    public static function form(Schema $schema): Schema
    {
        return InvoiceReadyHForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return InvoiceReadyHInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvoiceReadyHSTable::configure($table);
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
            'index' => ListInvoiceReadyHS::route('/'),
            // 'create' => CreateInvoiceReadyH::route('/create'),
            'view' => ViewInvoiceReadyH::route('/{record}'),
            // 'edit' => EditInvoiceReadyH::route('/{record}/edit'),
        ];
    }
}
