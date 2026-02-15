<?php

namespace App\Filament\Resources\SkuReplacements\Tables;

use App\Filament\Imports\SkuReplacementImporter;
use App\Models\SkuReplacement;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\ImportAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class SkuReplacementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('old_sku')
                    ->label('SKU Lama')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold')
                    ->color('danger'),

                TextColumn::make('old_sku_description')
                    ->label('Nama Produk (Lama)')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn ($record) => $record->old_sku_description)
                    ->placeholder('—')
                    ->formatStateUsing(function ($state, $record) {
                        // Jika sudah ada di database, tampilkan
                        if ($state) {
                            return $state;
                        }
                        // Jika belum ada, fetch dari ProductBusiness
                        try {
                            $product = \App\Models\SqlServer\ProductBusiness::where('SKU_Business', $record->old_sku)
                                ->where('rec_status', '1')
                                ->select('SKU_description')
                                ->first();
                            return $product ? trim($product->SKU_description) : '—';
                        } catch (\Throwable $e) {
                            return '—';
                        }
                    }),

                TextColumn::make('new_sku')
                    ->label('SKU Baru')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold')
                    ->color('success')
                    ->placeholder('—'),

                TextColumn::make('new_sku_description')
                    ->label('Nama Produk (Baru)')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn ($record) => $record->new_sku_description)
                    ->placeholder('—')
                    ->formatStateUsing(function ($state, $record) {
                        // Jika tidak ada SKU baru, skip
                        if (!$record->new_sku) {
                            return '—';
                        }
                        // Jika sudah ada di database, tampilkan
                        if ($state) {
                            return $state;
                        }
                        // Jika belum ada, fetch dari ProductBusiness
                        try {
                            $product = \App\Models\SqlServer\ProductBusiness::where('SKU_Business', $record->new_sku)
                                ->where('rec_status', '1')
                                ->select('SKU_description')
                                ->first();
                            return $product ? trim($product->SKU_description) : '—';
                        } catch (\Throwable $e) {
                            return '—';
                        }
                    }),

                TextColumn::make('business')
                    ->label('Bisnis')
                    ->badge()
                    ->color(fn ($state) => match($state) {
                        'Heinz' => 'danger',
                        'Gain Yum' => 'success',
                        default => 'gray',
                    })
                    ->placeholder('Semua'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($record) => $record->getStatusColor())
                    ->formatStateUsing(fn ($state) => SkuReplacement::getStatusOptions()[$state] ?? $state),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                TextColumn::make('reason')
                    ->label('Alasan')
                    ->searchable()
                    ->limit(20)
                    ->tooltip(fn ($record) => $record->reason)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('notes')
                    ->label('Catatan')
                    ->searchable()
                    ->limit(20)
                    ->tooltip(fn ($record) => $record->notes)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('createdBy.name')
                    ->label('Dibuat Oleh')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Tanggal Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Terakhir Update')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(SkuReplacement::getStatusOptions()),

                SelectFilter::make('business')
                    ->label('Unit Bisnis')
                    ->options([
                        'Heinz' => 'Heinz',
                        'Gain Yum' => 'Gain Yum',
                    ]),

                TernaryFilter::make('is_active')
                    ->label('Aktif')
                    ->placeholder('Semua')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak Aktif'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->headerActions([
                ImportAction::make()
                    ->importer(SkuReplacementImporter::class)
                    ->label('Import CSV')
                    ->color('primary')
                    ->icon('heroicon-o-arrow-up-tray'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
