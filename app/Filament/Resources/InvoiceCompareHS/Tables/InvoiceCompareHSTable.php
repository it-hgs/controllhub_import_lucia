<?php

namespace App\Filament\Resources\InvoiceCompareHS\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvoiceCompareHSTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')
                    ->searchable(),
                TextColumn::make('sales_order_number')
                    ->searchable(),
                TextColumn::make('retailer_code')
                    ->searchable(),
                TextColumn::make('retailer_name')
                    ->searchable(),
                TextColumn::make('distributor_code')
                    ->searchable(),
                TextColumn::make('bill_to')
                    ->searchable(),
                TextColumn::make('payer')
                    ->searchable(),
                TextColumn::make('ship_to')
                    ->searchable(),
                TextColumn::make('invoice_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('delivery_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('sold_to')
                    ->searchable(),
                TextColumn::make('subtotal')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('tax')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('net_value')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('discount_format')
                    ->searchable(),
                IconColumn::make('is_matched')
                    ->boolean(),
                IconColumn::make('has_discrepancy')
                    ->boolean(),
                TextColumn::make('matchedStaging.id')
                    ->searchable(),
                TextColumn::make('imported_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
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
