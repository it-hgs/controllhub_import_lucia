<?php

namespace App\Filament\Developer\Resources\TableDocumentations;

use App\Filament\Developer\Resources\TableDocumentations\Pages\CreateTableDocumentation;
use App\Filament\Developer\Resources\TableDocumentations\Pages\EditTableDocumentation;
use App\Filament\Developer\Resources\TableDocumentations\Pages\ListTableDocumentations;
use App\Filament\Developer\Resources\TableDocumentations\Pages\ViewTableDocumentation;
use App\Filament\Developer\Resources\TableDocumentations\Schemas\TableDocumentationForm;
use App\Filament\Developer\Resources\TableDocumentations\Schemas\TableDocumentationInfolist;
use App\Filament\Developer\Resources\TableDocumentations\Tables\TableDocumentationsTable;
use App\Models\DomeDocTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TableDocumentationResource extends Resource
{
    protected static ?string $model = DomeDocTable::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'table_name';

    public static function form(Schema $schema): Schema
    {
        return TableDocumentationForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TableDocumentationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TableDocumentationsTable::configure($table);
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
            'index' => ListTableDocumentations::route('/'),
            'create' => CreateTableDocumentation::route('/create'),
            'view' => ViewTableDocumentation::route('/{record}'),
            'edit' => EditTableDocumentation::route('/{record}/edit'),
        ];
    }
}
