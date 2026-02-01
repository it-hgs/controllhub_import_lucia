<?php

namespace App\Filament\Resources\SoApprovalConfigs\Schemas;

use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SoApprovalConfigForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic Information')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('code')
                                    ->label('Code')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(50),
                                TextInput::make('name')
                                    ->label('Name')
                                    ->required()
                                    ->maxLength(100),
                            ]),
                        Textarea::make('description')
                            ->label('Description')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Threshold Configuration')
                    ->schema([
                        Select::make('threshold_type')
                            ->label('Threshold Type')
                            ->options([
                                'PERCENT' => 'Percent Only',
                                'AMOUNT' => 'Amount Only',
                                'BOTH' => 'Both Percent & Amount',
                            ])
                            ->required()
                            ->default('PERCENT')
                            ->live(),
                        Grid::make(2)
                            ->schema([
                                TextInput::make('min_percent')
                                    ->label('Min Percent')
                                    ->numeric()
                                    ->suffix('%')
                                    ->minValue(0)
                                    ->maxValue(1000)
                                    ->visible(fn ($get) => in_array($get('threshold_type'), ['PERCENT', 'BOTH'])),
                                TextInput::make('max_percent')
                                    ->label('Max Percent')
                                    ->numeric()
                                    ->suffix('%')
                                    ->minValue(0)
                                    ->maxValue(1000)
                                    ->visible(fn ($get) => in_array($get('threshold_type'), ['PERCENT', 'BOTH'])),
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextInput::make('min_amount')
                                    ->label('Min Amount')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->minValue(0)
                                    ->visible(fn ($get) => in_array($get('threshold_type'), ['AMOUNT', 'BOTH'])),
                                TextInput::make('max_amount')
                                    ->label('Max Amount')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->minValue(0)
                                    ->visible(fn ($get) => in_array($get('threshold_type'), ['AMOUNT', 'BOTH'])),
                            ]),
                    ]),

                Section::make('Approval Settings')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                Select::make('approval_level')
                                    ->label('Approval Level')
                                    ->options([
                                        1 => 'Level 1 - Supervisor',
                                        2 => 'Level 2 - Area Manager',
                                        3 => 'Level 3 - Finance',
                                        4 => 'Level 4 - Director',
                                    ])
                                    ->required()
                                    ->default(1),
                                TextInput::make('approver_role')
                                    ->label('Approver Role')
                                    ->helperText('Spatie role name'),
                                TextInput::make('priority')
                                    ->label('Priority')
                                    ->numeric()
                                    ->default(100)
                                    ->required()
                                    ->helperText('Lower = Higher priority'),
                            ]),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
