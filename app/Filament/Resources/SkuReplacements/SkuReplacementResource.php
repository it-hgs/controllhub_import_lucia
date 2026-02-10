<?php

namespace App\Filament\Resources\SkuReplacements;

use App\Filament\Resources\SkuReplacements\Pages\CreateSkuReplacement;
use App\Filament\Resources\SkuReplacements\Pages\EditSkuReplacement;
use App\Filament\Resources\SkuReplacements\Pages\ListSkuReplacements;
use App\Filament\Resources\SkuReplacements\Pages\ViewSkuReplacement;
use App\Filament\Resources\SkuReplacements\Schemas\SkuReplacementForm;
use App\Filament\Resources\SkuReplacements\Schemas\SkuReplacementInfolist;
use App\Filament\Resources\SkuReplacements\Tables\SkuReplacementsTable;
use App\Models\SkuReplacement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class SkuReplacementResource extends Resource
{
    protected static ?string $model = SkuReplacement::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';

    protected static ?string $recordTitleAttribute = 'old_sku';

    protected static string|null $navigationLabel = 'SKU Replacement';

    protected static string|null $modelLabel = 'SKU Replacement';

    protected static string|null $pluralModelLabel = 'SKU Replacements';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static int|null $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return SkuReplacementForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SkuReplacementInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SkuReplacementsTable::configure($table);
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
            'index' => ListSkuReplacements::route('/'),
            'create' => CreateSkuReplacement::route('/create'),
            'view' => ViewSkuReplacement::route('/{record}'),
            'edit' => EditSkuReplacement::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('is_active', true)->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
