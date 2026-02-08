<?php

namespace App\Filament\Resources\InvoiceStagingHS;

use App\Filament\Resources\InvoiceStagingHS\Pages\CreateInvoiceStagingH;
use App\Filament\Resources\InvoiceStagingHS\Pages\EditInvoiceStagingH;
use App\Filament\Resources\InvoiceStagingHS\Pages\ListInvoiceStagingHS;
use App\Filament\Resources\InvoiceStagingHS\Pages\ViewInvoiceStagingH;
use App\Filament\Resources\InvoiceStagingHS\Schemas\InvoiceStagingHForm;
use App\Filament\Resources\InvoiceStagingHS\Schemas\InvoiceStagingHInfolist;
use App\Filament\Resources\InvoiceStagingHS\Tables\InvoiceStagingHSTable;
use App\Models\InvoiceStagingH;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class InvoiceStagingHResource extends Resource
{
    protected static ?string $model = InvoiceStagingH::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $recordTitleAttribute = 'invoice_number';
    
    protected static ?string $navigationLabel = 'Invoice Staging Head';
    
    protected static ?string $modelLabel = 'Invoice Staging';
    
    protected static ?string $pluralModelLabel = 'Invoice Staging';
    
    protected static string|UnitEnum|null $navigationGroup = 'Invoice Management';
    
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return InvoiceStagingHForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return InvoiceStagingHInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvoiceStagingHSTable::configure($table);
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
            'index' => ListInvoiceStagingHS::route('/'),
            // 'create' => CreateInvoiceStagingH::route('/create'),
            'view' => ViewInvoiceStagingH::route('/{record}'),
            // 'edit' => EditInvoiceStagingH::route('/{record}/edit'),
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
