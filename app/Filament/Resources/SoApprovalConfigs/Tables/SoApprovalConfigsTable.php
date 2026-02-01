<?php

namespace App\Filament\Resources\SoApprovalConfigs\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class SoApprovalConfigsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('threshold_type')
                    ->label('Type')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'PERCENT' => 'info',
                        'AMOUNT' => 'warning',
                        'BOTH' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('min_percent')
                    ->label('Min %')
                    ->suffix('%')
                    ->sortable(),
                TextColumn::make('max_percent')
                    ->label('Max %')
                    ->suffix('%')
                    ->sortable(),
                TextColumn::make('min_amount')
                    ->label('Min Amount')
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('max_amount')
                    ->label('Max Amount')
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('approval_level')
                    ->label('Level')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn ($state) => "Level {$state}"),
                TextColumn::make('approver_role')
                    ->label('Approver Role')
                    ->searchable(),
                TextColumn::make('priority')
                    ->label('Priority')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('priority', 'asc')
            ->filters([
                SelectFilter::make('threshold_type')
                    ->label('Threshold Type')
                    ->options([
                        'PERCENT' => 'Percent',
                        'AMOUNT' => 'Amount',
                        'BOTH' => 'Both',
                    ]),
                SelectFilter::make('approval_level')
                    ->label('Approval Level')
                    ->options([
                        1 => 'Level 1',
                        2 => 'Level 2',
                        3 => 'Level 3',
                        4 => 'Level 4',
                    ]),
                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        1 => 'Active',
                        0 => 'Inactive',
                    ]),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
