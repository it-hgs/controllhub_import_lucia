<?php

namespace App\Filament\Developer\Resources\Workflows\Schemas;

use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class WorkflowForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('General Information')
                    ->columns(2)
                    ->schema([
                        TextInput::make('workflow_code')
                            ->required()
                            ->maxLength(30),
                        TextInput::make('workflow_name')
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
                        TextInput::make('version')
                            ->numeric()
                            ->default(1),
                        Toggle::make('is_active')
                            ->default(true),
                        Textarea::make('description')
                            ->columnSpanFull()
                            ->rows(3),
                    ]),

                Section::make('Workflow Steps')
                    ->schema([
                        Repeater::make('steps')
                            ->schema([
                                Grid::make(2)->schema([
                                    TextInput::make('step')
                                        ->numeric()
                                        ->required(),
                                    TextInput::make('name')
                                        ->required(),
                                    TextInput::make('actor')
                                        ->required(),
                                    TextInput::make('action')
                                        ->required(),
                                    TextInput::make('system_response'),
                                    TextInput::make('validation'),
                                    Textarea::make('description')
                                        ->columnSpanFull(),
                                ]),
                            ])
                            ->itemLabel(fn (array $state): ?string => 'Step ' . ($state['step'] ?? '?') . ': ' . ($state['name'] ?? 'Untitled'))
                            ->collapsible()
                            ->collapsed()
                            ->cloneable(),
                    ]),

                Section::make('Technical Details')
                    ->schema([
                        Textarea::make('flowchart_mermaid')
                            ->label('Mermaid Flowchart Code')
                            ->rows(10),
                        KeyValue::make('api_endpoints')
                            ->keyLabel('Endpoint')
                            ->valueLabel('Description'),
                        TagsInput::make('related_tables')
                            ->placeholder('Add table name'),
                    ]),

                Section::make('Conditions & Rules')
                    ->columns(2)
                    ->schema([
                        Textarea::make('preconditions'),
                        Textarea::make('postconditions'),
                        Textarea::make('exceptions')
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Business Rules / Notes')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
