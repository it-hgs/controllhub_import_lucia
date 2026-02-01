<?php

namespace App\Filament\Resources\Retailers\Tables;

use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RetailersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultPaginationPageOption(25)
            ->defaultSort('business_name', 'asc')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('business_name')
                    ->label('Nama Toko')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                TextColumn::make('sales_attribute')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn ($state) => match (strtolower($state ?? '')) {
                        'cash' => 'success',
                        'credit' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'Active' => 'success',
                        'Deactive' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'Active' => 'Aktif',
                        'Deactive' => 'Tidak Aktif',
                        default => $state ?? 'Unknown',
                    }),

                TextColumn::make('city')
                    ->label('Kota')
                    ->searchable(),

                TextColumn::make('mobile')
                    ->label('HP')
                    ->searchable()
                    ->copyable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
