<?php

namespace App\Filament\Resources\SkuHistories;

use App\Filament\Resources\SkuHistories\Pages\CreateSkuHistory;
use App\Filament\Resources\SkuHistories\Pages\EditSkuHistory;
use App\Filament\Resources\SkuHistories\Pages\ListSkuHistories;
use App\Filament\Resources\SkuHistories\Pages\ViewSkuHistory;
use App\Filament\Resources\SkuHistories\Schemas\SkuHistoryForm;
use App\Filament\Resources\SkuHistories\Schemas\SkuHistoryInfolist;
use App\Filament\Resources\SkuHistories\Tables\SkuHistoriesTable;
use App\Models\Sqlserver\SkuHistory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SkuHistoryResource extends Resource
{
    protected static ?string $model = SkuHistory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'SKU History';

    protected static ?string $modelLabel = 'SKU History';

    protected static ?string $pluralModelLabel = 'SKU Histories';

    public static function form(Schema $schema): Schema
    {
        return SkuHistoryForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SkuHistoryInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SkuHistoriesTable::configure($table);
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
            'index' => ListSkuHistories::route('/'),
            'view' => ViewSkuHistory::route('/{record}'),
        ];
    }
}
