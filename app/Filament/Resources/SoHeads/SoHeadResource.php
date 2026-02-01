<?php

namespace App\Filament\Resources\SoHeads;

use App\Filament\Resources\SoHeads\Pages\CreateSoHead;
use App\Filament\Resources\SoHeads\Pages\EditSoHead;
use App\Filament\Resources\SoHeads\Pages\ListSoHeads;
use App\Filament\Resources\SoHeads\Pages\ViewSoHead;
use App\Filament\Resources\SoHeads\Schemas\SoHeadForm;
use App\Filament\Resources\SoHeads\Schemas\SoHeadInfolist;
use App\Filament\Resources\SoHeads\Tables\SoHeadsTable;
use App\Models\SoHead;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SoHeadResource extends Resource
{
    protected static ?string $model = SoHead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCurrencyDollar;

    protected static ?string $navigationLabel = 'Sales Order';
    protected static ?string $pluralLabel = 'Sales Orders';
    protected static ?string $modelLabel = 'Sales Order';
    protected static string|UnitEnum|null $navigationGroup = 'Import';
    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'so_number';

    public static function form(Schema $schema): Schema
    {
        return SoHeadForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SoHeadInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SoHeadsTable::configure($table);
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
            'index' => ListSoHeads::route('/'),
            // 'create' => CreateSoHead::route('/create'),
            'view' => ViewSoHead::route('/{record}'),
            // 'edit' => EditSoHead::route('/{record}/edit'),
        ];
    }
}
