<?php

namespace App\Filament\Developer\Resources\TableDocumentations\Schemas;

use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TableDocumentationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Table Information')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('table_name')
                            ->required()
                            ->maxLength(100),
                        Select::make('module')
                            ->options([
                                'Master Data' => 'Master Data',
                                'Check-in' => 'Check-in',
                                'Diagnosis' => 'Diagnosis',
                                'Work Order' => 'Work Order',
                                'Part Request' => 'Part Request',
                                'Stock' => 'Stock',
                                'Tyre' => 'Tyre',
                                'Procurement' => 'Procurement',
                                'Shift' => 'Shift',
                            ])
                            ->required(),
                        TextInput::make('prefix')
                            ->maxLength(10)
                            ->placeholder('tr_ws_'),
                        Textarea::make('description')
                            ->columnSpanFull()
                            ->rows(2)
                            ->required(),
                    ]),

                Section::make('Structure')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('columns_description')
                            ->label('Column Definitions')
                            ->schema([
                                Grid::make(12)->schema([
                                    TextInput::make('name')
                                        ->columnSpan(3)
                                        ->required()
                                        ->placeholder('id'),
                                    Select::make('type')
                                        ->columnSpan(2)
                                        ->options([
                                            'Standard' => [
                                                'id' => 'id (PK)',
                                                'string' => 'string',
                                                'integer' => 'integer',
                                                'boolean' => 'boolean',
                                                'text' => 'text',
                                            ],
                                            'Numeric' => [
                                                'bigint' => 'bigint',
                                                'int' => 'int',
                                                'smallint' => 'smallint',
                                                'tinyint' => 'tinyint',
                                                'decimal' => 'decimal',
                                                'float' => 'float',
                                                'double' => 'double',
                                            ],
                                            'String & Text' => [
                                                'varchar' => 'varchar',
                                                'char' => 'char',
                                                'longtext' => 'longtext',
                                                'mediumtext' => 'mediumtext',
                                                'json' => 'json',
                                                'uuid' => 'uuid',
                                            ],
                                            'Date & Time' => [
                                                'date' => 'date',
                                                'datetime' => 'datetime',
                                                'timestamp' => 'timestamp',
                                                'time' => 'time',
                                            ],
                                        ])
                                        ->searchable()
                                        ->required()
                                        ->placeholder('Type'),
                                    Select::make('attributes')
                                        ->columnSpan(3)
                                        ->multiple()
                                        ->options([
                                            'PK' => 'Primary Key',
                                            'FK' => 'Foreign Key',
                                            'UQ' => 'Unique',
                                            'NULL' => 'Nullable',
                                            'IDX' => 'Indexed',
                                        ])
                                        ->placeholder('Attributes'),
                                    TextInput::make('description')
                                        ->columnSpan(4)
                                        ->required(),
                                ]),
                            ])
                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                            ->reorderable()
                            ->collapsible()
                            ->collapsed(false)
                            ->cloneable(),

                        KeyValue::make('indexes')
                            ->keyLabel('Index Type')
                            ->valueLabel('Columns'),
                    ]),

                Section::make('Relationships & Data')
                    ->schema([
                        KeyValue::make('relationships')
                            ->keyLabel('Relation Name')
                            ->valueLabel('Model / Description'),
                            
                        // Sample Data Repeater
                        // Automatically handles converting array of objects <-> Repeater rows
                        Repeater::make('sample_data')
                            ->label('Sample Data')
                            ->schema([
                                Textarea::make('json_content')
                                    ->label('JSON Object')
                                    ->rows(5)
                                    ->required()
                                    // Validation to ensure each item is valid JSON
                                    ->rules(['json'])
                                    // Format individual item: Object -> String
                                    ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : $state)
                            ])
                            ->itemLabel(fn ($state) => 'Sample Item')
                            ->collapsible()
                            ->collapsed(false)
                            ->cloneable()
                            // Hydrate: DB ([{id:1}, {id:2}]) -> Form ([{json_content: "{id:1}"}, ...])
                            ->formatStateUsing(function ($state) {
                                if (empty($state)) return [];
                                // If it's a single object (associative), wrap it first
                                if (is_array($state) && array_keys($state) !== range(0, count($state) - 1)) {
                                    $state = [$state];
                                }
                                // Map each sample object to the repeater structure
                                return collect($state)->map(function ($item) {
                                    return ['json_content' => json_encode($item, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)];
                                })->all();
                            })
                            // Dehydrate: Form ([{json_content: "{id:1}"}]) -> DB ([{id:1}])
                            ->dehydrateStateUsing(function ($state) {
                                if (empty($state)) return [];
                                return collect($state)->map(function ($item) {
                                    return json_decode($item['json_content'], true);
                                })->all();
                            }),
                    ]),

                Section::make('Business Rules & Notes')
                    ->schema([
                        Textarea::make('business_rules')
                            ->rows(4),
                        Textarea::make('notes')
                            ->rows(3),
                    ]),
            ]);
    }
}
