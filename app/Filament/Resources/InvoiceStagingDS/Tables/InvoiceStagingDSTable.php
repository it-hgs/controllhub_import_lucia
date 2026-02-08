<?php

namespace App\Filament\Resources\InvoiceStagingDS\Tables;

use App\Models\InvoiceStagingD;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class InvoiceStagingDSTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(fn () => InvoiceStagingD::query()
                ->whereHas('header', fn ($q) => $q->where('status', '!=', 'sent'))
            )
            ->columns([
                TextColumn::make('invoice_staging_h_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('vendor_so_code')
                    ->searchable(),
                TextColumn::make('vendor_so_detail_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('invimp_no')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('line_number')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('distributor_stock_keeping_unit')
                    ->searchable(),
                TextColumn::make('principal_stock_keeping_unit')
                    ->searchable(),
                TextColumn::make('product_name')
                    ->searchable(),
                TextColumn::make('unit')
                    ->searchable(),
                TextColumn::make('unit_quantity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('eaches_quantity')
                    ->searchable(),
                TextColumn::make('unit_price')
                    ->money()
                    ->sortable(),
                TextColumn::make('gross_value')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('discount_percentage')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('discount_value')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('ppn_value')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('subtotal_after_discount')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('net_value')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('harga_beli')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('cogs')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('margin')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('rec_comcode')
                    ->searchable(),
                TextColumn::make('rec_areacode')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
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
