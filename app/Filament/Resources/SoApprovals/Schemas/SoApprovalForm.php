<?php

namespace App\Filament\Resources\SoApprovals\Schemas;

use App\Models\SoApproval;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SoApprovalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Sales Order Information')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('approval_code')
                                    ->label('Approval Code')
                                    ->required()
                                    ->disabled()
                                    ->dehydrated(),
                                TextInput::make('so_code')
                                    ->label('SO Code')
                                    ->disabled(),
                                DatePicker::make('so_date')
                                    ->label('SO Date')
                                    ->disabled(),
                            ]),
                        Grid::make(3)
                            ->schema([
                                TextInput::make('retailer_code')
                                    ->label('Retailer Code')
                                    ->disabled(),
                                TextInput::make('retailer_name')
                                    ->label('Retailer Name')
                                    ->disabled()
                                    ->columnSpan(2),
                            ]),
                        Grid::make(3)
                            ->schema([
                                TextInput::make('area_code')
                                    ->label('Area')
                                    ->disabled(),
                                TextInput::make('branch_code')
                                    ->label('Branch')
                                    ->disabled(),
                                TextInput::make('source_system')
                                    ->label('Source')
                                    ->disabled(),
                            ]),
                    ]),

                Section::make('Credit Information')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('credit_limit')
                                    ->label('Credit Limit')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled(),
                                TextInput::make('current_ar')
                                    ->label('Current AR')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled(),
                                TextInput::make('available_limit')
                                    ->label('Available Limit')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled(),
                            ]),
                        Grid::make(3)
                            ->schema([
                                TextInput::make('so_value')
                                    ->label('SO Value')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled(),
                                TextInput::make('over_limit_amount')
                                    ->label('Over Limit Amount')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->disabled(),
                                TextInput::make('over_limit_percent')
                                    ->label('Over Limit %')
                                    ->numeric()
                                    ->suffix('%')
                                    ->disabled(),
                            ]),
                    ])
                    ->collapsible(),

                Section::make('Approval Status')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                Select::make('status')
                                    ->options([
                                        SoApproval::STATUS_PENDING => 'Pending',
                                        SoApproval::STATUS_LEVEL1_PENDING => 'Level 1 Pending',
                                        SoApproval::STATUS_LEVEL2_PENDING => 'Level 2 Pending',
                                        SoApproval::STATUS_LEVEL3_PENDING => 'Level 3 Pending',
                                        SoApproval::STATUS_LEVEL4_PENDING => 'Level 4 Pending',
                                        SoApproval::STATUS_APPROVED => 'Approved',
                                        SoApproval::STATUS_REJECTED => 'Rejected',
                                        SoApproval::STATUS_CANCELLED => 'Cancelled',
                                    ])
                                    ->required(),
                                TextInput::make('level_required')
                                    ->label('Required Level')
                                    ->numeric()
                                    ->required(),
                                TextInput::make('current_level')
                                    ->label('Current Level')
                                    ->numeric()
                                    ->required(),
                                Toggle::make('is_urgent')
                                    ->label('Urgent')
                                    ->inline(false),
                            ]),
                        Textarea::make('rejection_reason')
                            ->label('Rejection Reason')
                            ->rows(2)
                            ->visible(fn ($get) => $get('status') === SoApproval::STATUS_REJECTED),
                        Textarea::make('request_note')
                            ->label('Request Notes')
                            ->rows(2),
                    ]),

                Section::make('Approval History')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('level1_status')
                                    ->label('Level 1 Status')
                                    ->disabled(),
                                TextInput::make('level1_approved_by')
                                    ->label('Approved By')
                                    ->disabled(),
                                DateTimePicker::make('level1_approved_at')
                                    ->label('Approved At')
                                    ->disabled(),
                            ]),
                        Grid::make(3)
                            ->schema([
                                TextInput::make('level2_status')
                                    ->label('Level 2 Status')
                                    ->disabled(),
                                TextInput::make('level2_approved_by')
                                    ->label('Approved By')
                                    ->disabled(),
                                DateTimePicker::make('level2_approved_at')
                                    ->label('Approved At')
                                    ->disabled(),
                            ]),
                        Grid::make(3)
                            ->schema([
                                TextInput::make('level3_status')
                                    ->label('Level 3 Status')
                                    ->disabled(),
                                TextInput::make('level3_approved_by')
                                    ->label('Approved By')
                                    ->disabled(),
                                DateTimePicker::make('level3_approved_at')
                                    ->label('Approved At')
                                    ->disabled(),
                            ]),
                        Grid::make(3)
                            ->schema([
                                TextInput::make('level4_status')
                                    ->label('Level 4 Status')
                                    ->disabled(),
                                TextInput::make('level4_approved_by')
                                    ->label('Approved By')
                                    ->disabled(),
                                DateTimePicker::make('level4_approved_at')
                                    ->label('Approved At')
                                    ->disabled(),
                            ]),
                    ])
                    ->collapsible()
                    ->collapsed(),
            ]);
    }
}
