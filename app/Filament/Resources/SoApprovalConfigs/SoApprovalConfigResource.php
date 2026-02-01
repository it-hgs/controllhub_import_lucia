<?php

namespace App\Filament\Resources\SoApprovalConfigs;

use App\Filament\Resources\SoApprovalConfigs\Pages\CreateSoApprovalConfig;
use App\Filament\Resources\SoApprovalConfigs\Pages\EditSoApprovalConfig;
use App\Filament\Resources\SoApprovalConfigs\Pages\ListSoApprovalConfigs;
use App\Filament\Resources\SoApprovalConfigs\Pages\ViewSoApprovalConfig;
use App\Filament\Resources\SoApprovalConfigs\Schemas\SoApprovalConfigForm;
use App\Filament\Resources\SoApprovalConfigs\Schemas\SoApprovalConfigInfolist;
use App\Filament\Resources\SoApprovalConfigs\Tables\SoApprovalConfigsTable;
use App\Models\SoApprovalConfig;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SoApprovalConfigResource extends Resource
{
    protected static ?string $model = SoApprovalConfig::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Approval Config';
    protected static ?string $pluralLabel = 'Approval Configs';
    protected static ?string $modelLabel = 'Approval Config';
    protected static string|\UnitEnum|null $navigationGroup = 'Sales Approval';
    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return SoApprovalConfigForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SoApprovalConfigInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SoApprovalConfigsTable::configure($table);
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
            'index' => ListSoApprovalConfigs::route('/'),
            'create' => CreateSoApprovalConfig::route('/create'),
            'view' => ViewSoApprovalConfig::route('/{record}'),
            'edit' => EditSoApprovalConfig::route('/{record}/edit'),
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
