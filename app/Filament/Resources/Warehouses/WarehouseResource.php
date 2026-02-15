<?php

namespace App\Filament\Resources\Warehouses;

use App\Filament\Resources\Warehouses\Pages\CreateWarehouse;
use App\Filament\Resources\Warehouses\Pages\EditWarehouse;
use App\Filament\Resources\Warehouses\Pages\ListWarehouses;
use App\Models\Warehouse;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class WarehouseResource extends Resource
{
    protected static ?string $model = Warehouse::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Warehouses 123';
    protected static ?string $pluralLabel = 'Warehouses';
    protected static ?string $modelLabel = 'Warehouse';
    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';
    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(50),
                    
                TextInput::make('name')
                    ->required()
                    ->maxLength(100),
                    
                TagsInput::make('rcm_codes')
                    ->label('RCM Codes')
                    ->helperText('Enter rec_comcode values from RCM that map to this warehouse')
                    ->placeholder('Add RCM code'),
                    
                Select::make('type')
                    ->options([
                        'main' => 'Main Warehouse',
                        'transit' => 'Transit',
                        'return' => 'Return',
                    ])
                    ->default('main')
                    ->required(),
                    
                TextInput::make('city')
                    ->maxLength(100),
                    
                Textarea::make('address')
                    ->rows(2),
                    
                Checkbox::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->searchable()
                    ->sortable(),
                    
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                    
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'main' => 'success',
                        'transit' => 'warning',
                        'return' => 'info',
                        default => 'gray',
                    }),
                    
                TextColumn::make('city')
                    ->searchable(),
                    
                TextColumn::make('rcm_codes')
                    ->label('RCM Codes')
                    ->badge()
                    ->separator(',')
                    ->limitList(3)
                    ->expandableLimitedList(),
                    
                TextColumn::make('stock_summaries_count')
                    ->label('Products')
                    ->counts('stockSummaries')
                    ->sortable(),
                    
                TextColumn::make('stock_summaries_sum_current_stock')
                    ->label('Total Stock')
                    ->sum('stockSummaries', 'current_stock')
                    ->numeric()
                    ->sortable(),
                    
                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'main' => 'Main',
                        'transit' => 'Transit',
                        'return' => 'Return',
                    ]),
                    
                TernaryFilter::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only'),
            ])
            ->actions([
                EditAction::make()
                    ->url(fn ($record) => static::getUrl('edit', ['record' => $record])),
            ])
            ->defaultSort('name');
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
            'index' => ListWarehouses::route('/'),
            'create' => CreateWarehouse::route('/create'),
            'edit' => EditWarehouse::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::active()->count();
    }
}
