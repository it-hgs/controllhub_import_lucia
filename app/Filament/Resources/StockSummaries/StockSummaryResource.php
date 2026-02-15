<?php

namespace App\Filament\Resources\StockSummaries;

use App\Filament\Resources\StockSummaries\Pages\ListStockSummaries;
use App\Filament\Resources\StockSummaries\Pages\ViewStockSummary;
use App\Models\StockSummary;
use App\Models\Warehouse;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class StockSummaryResource extends Resource
{
    protected static ?string $model = StockSummary::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?string $navigationLabel = 'Stock Summary';
    protected static ?string $pluralLabel = 'Stock Summary';
    protected static ?string $modelLabel = 'Stock';
    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';
    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('min_stock_level')
                    ->numeric()
                    ->default(0)
                    ->helperText('Set minimum stock level for low stock alerts'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product_code')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                    
                TextColumn::make('product.sku_description')
                    ->label('Product Name')
                    ->searchable()
                    ->wrap()
                    ->limit(40),
                    
                TextColumn::make('area_name')
                    ->label('Area')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),
                    
                TextColumn::make('area_code')
                    ->label('Area Code')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('warehouse.name')
                    ->label('Warehouse')
                    ->sortable()
                    ->badge()
                    ->color('primary')
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('current_stock')
                    ->label('Current')
                    ->numeric()
                    ->sortable()
                    ->alignEnd(),
                    
                TextColumn::make('reserved_stock')
                    ->label('Reserved')
                    ->numeric()
                    ->sortable()
                    ->alignEnd()
                    ->color(fn ($state) => $state > 0 ? 'warning' : null),
                    
                TextColumn::make('available_stock')
                    ->label('Available')
                    ->numeric()
                    ->sortable()
                    ->alignEnd()
                    ->color(fn ($state) => $state <= 0 ? 'danger' : 'success')
                    ->weight('bold'),
                    
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (StockSummary $record): string => $record->status_color),
                    
                TextColumn::make('qty_expiring_soon')
                    ->label('Expiring')
                    ->numeric()
                    ->sortable()
                    ->alignEnd()
                    ->color(fn ($state) => $state > 0 ? 'warning' : null)
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('last_sync_at')
                    ->label('Last Sync')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // SelectFilter::make('area_code')
                //     ->label('Area')
                //     ->options(fn () => StockSummary::whereNotNull('area_code')
                //         ->distinct()
                //         // ->pluck('area_name', 'area_code')
                //         // ->filter()
                //         ->toArray())
                //     ->searchable(),
                    
                SelectFilter::make('warehouse_id')
                    ->label('Warehouse')
                    ->options(Warehouse::active()->pluck('name', 'id'))
                    ->searchable(),
                    
                Filter::make('low_stock')
                    ->label('Low Stock Only')
                    ->query(fn (Builder $query): Builder => $query->lowStock()),
                    
                Filter::make('out_of_stock')
                    ->label('Out of Stock')
                    ->query(fn (Builder $query): Builder => $query->outOfStock()),
                    
                Filter::make('has_expiring')
                    ->label('Has Expiring Stock')
                    ->query(fn (Builder $query): Builder => $query->hasExpiringStock()),
                    
                Filter::make('positive_stock')
                    ->label('Has Stock')
                    ->query(fn (Builder $query): Builder => $query->whereRaw('(current_stock - reserved_stock) > 0'))
                    ->default(),
            ])
            ->actions([
                Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->iconButton()
                    ->url(fn ($record) => static::getUrl('view', ['record' => $record])),
            ])
            ->defaultSort('current_stock', 'desc')
            ->poll('60s'); // Auto refresh every 60 seconds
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
            'index' => ListStockSummaries::route('/'),
            'view' => ViewStockSummary::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        // Show count of low stock items
        $lowStock = static::getModel()::lowStock()->count();
        return $lowStock > 0 ? (string) $lowStock : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Low stock items';
    }
}
