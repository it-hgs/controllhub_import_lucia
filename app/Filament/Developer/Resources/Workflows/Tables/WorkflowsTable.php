<?php

namespace App\Filament\Developer\Resources\Workflows\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WorkflowsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('workflow_code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('workflow_name')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('module')
                    ->badge()
                    ->colors([
                        'primary' => 'Master Data',
                        'success' => 'Check-in',
                        'warning' => 'Diagnosis',
                        'danger' => 'Work Order',
                        'info' => 'Stock',
                    ])
                    ->sortable(),
                TextColumn::make('version')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('module')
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
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
