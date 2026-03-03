<?php

namespace App\Filament\Resources\SkuHistories;

use App\Filament\Resources\SkuHistories\Pages\CreateSkuHistory;
use App\Filament\Resources\SkuHistories\Pages\EditSkuHistory;
use App\Filament\Resources\SkuHistories\Pages\ListSkuHistories;
use App\Filament\Resources\SkuHistories\Pages\ViewSkuHistory;
use App\Filament\Resources\SkuHistories\Schemas\SkuHistoryForm;
use App\Filament\Resources\SkuHistories\Schemas\SkuHistoryInfolist;
use App\Filament\Resources\SkuHistories\Tables\SkuHistoriesTable;
use App\Models\SqlServer\SkuHistory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SkuHistoryResource extends Resource
{
    protected static ?string $model = SkuHistory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'COGS Check History';

    protected static ?string $modelLabel = 'COGS Check History';

    protected static ?string $pluralModelLabel = 'COGS Check Histories';
    protected static string|UnitEnum|null $navigationGroup = 'Vendor SO & Draft Ready';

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
