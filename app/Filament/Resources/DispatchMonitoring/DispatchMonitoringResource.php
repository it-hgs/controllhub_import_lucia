<?php

namespace App\Filament\Resources\DispatchMonitoring;

use App\Filament\Resources\DispatchMonitoring\Pages\ListDispatch;
use App\Filament\Resources\DispatchMonitoring\Pages\ViewDispatch;
use App\Filament\Resources\DispatchMonitoring\Schemas\DispatchMonitoringInfolist;
use App\Filament\Resources\DispatchMonitoring\Tables\DispatchMonitoringTable;
use App\Models\SqlServer\DispatchMain;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DispatchMonitoringResource extends Resource
{
    protected static ?string $model = DispatchMain::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $navigationLabel = 'Dispatch Monitoring';
    protected static ?string $pluralLabel = 'Dispatch Monitoring';
    protected static ?string $modelLabel = 'Dispatch';
    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';
    protected static ?int $navigationSort = 20;
    protected static ?string $slug = 'dispatch-monitoring';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DispatchMonitoringInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DispatchMonitoringTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDispatch::route('/'),
            'view' => ViewDispatch::route('/{record}'),
        ];
    }
}
