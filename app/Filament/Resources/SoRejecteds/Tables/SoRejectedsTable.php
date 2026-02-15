<?php

namespace App\Filament\Resources\SoRejecteds\Tables;

use App\Models\VendorSalesOrderDRejected;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class SoRejectedsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(fn () => VendorSalesOrderDRejected::query()->orderBy('rejected_at', 'desc'))
            ->groups([
                Group::make('sales_order_number')
                    ->label('SO Number')
                    ->collapsible()
                    ->titlePrefixedWithLabel(false)
                    ->getTitleFromRecordUsing(function ($record) {
                        $details = VendorSalesOrderDRejected::where('sales_order_number', $record->sales_order_number)->get();
                        $totalSku = $details->count();
                        $retailerName = $record->retailer_name ?? '-';
                        $types = $details->pluck('rejection_type')->unique()->map(fn ($t) => match ($t) {
                            'sku_invalid' => 'SKU Tidak Valid',
                            'sku_deprecated' => 'SKU Deprecated',
                            'sku_duplicate' => 'SKU Duplicate',
                            'stock_insufficient' => 'Stock Kurang',
                            'manual_reject' => 'Manual Reject',
                            default => $t,
                        })->implode(', ');

                        return "{$record->sales_order_number} | {$retailerName} | {$totalSku} SKU rejected ({$types})";
                    })
                    ->getDescriptionFromRecordUsing(function ($record) {
                        $rejectedAt = $record->rejected_at?->format('d M Y H:i') ?? '-';
                        $area = $record->area_code ?? '-';
                        $bisnis = $record->unit_bisnis ?? '-';
                        return "Rejected: {$rejectedAt} | Area: {$area} | Unit Bisnis: {$bisnis}";
                    }),
            ])
            ->groupingSettingsInDropdownOnDesktop()
            ->columns([
                TextColumn::make('rejected_at')
                    ->label('Rejected At')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('sales_order_number')
                    ->label('SO Number')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('stock_keeping_unit')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold')
                    ->color('danger'),

                TextColumn::make('product_name_from_master')
                    ->label('Nama Produk')
                    ->searchable()
                    ->limit(40)
                    ->tooltip(fn ($state) => $state)
                    ->wrap(),

                TextColumn::make('rejection_type')
                    ->label('Jenis')
                    ->badge()
                    ->searchable()
                    ->sortable()
                    ->color(fn (string $state): string => match ($state) {
                        'sku_invalid' => 'danger',
                        'sku_deprecated' => 'warning',
                        'sku_duplicate' => 'warning',
                        'stock_insufficient' => 'info',
                        'manual_reject' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'sku_invalid' => 'SKU Tidak Valid',
                        'sku_deprecated' => 'SKU Deprecated',
                        'sku_duplicate' => 'SKU Duplicate',
                        'stock_insufficient' => 'Stock Kurang',
                        'manual_reject' => 'Manual Reject',
                        default => $state,
                    }),

                TextColumn::make('retailer_code')
                    ->label('Kode Toko')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('retailer_name')
                    ->label('Nama Toko')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(fn ($state) => $state)
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('unit_quantity')
                    ->label('Qty')
                    ->numeric(0)
                    ->sortable(),

                TextColumn::make('unit')
                    ->label('Unit')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('line_net_value')
                    ->label('Net Value')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('suggested_correct_sku')
                    ->label('Saran SKU')
                    ->badge()
                    ->color('success')
                    ->copyable()
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('area_code')
                    ->label('Area')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('unit_bisnis')
                    ->label('Unit Bisnis')
                    ->badge()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('rejectedBy.name')
                    ->label('Rejected By')
                    ->searchable()
                    ->sortable()
                    ->placeholder('SYSTEM')
                    ->toggleable(),

                TextColumn::make('rejection_reason')
                    ->label('Alasan')
                    ->limit(50)
                    ->tooltip(fn ($state) => $state)
                    ->wrap()
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('rejection_type')
                    ->label('Tipe Rejection')
                    ->options([
                        'sku_invalid' => 'SKU Tidak Valid',
                        'sku_deprecated' => 'SKU Deprecated',
                        'sku_duplicate' => 'SKU Duplicate',
                        'stock_insufficient' => 'Stock Kurang',
                        'manual_reject' => 'Manual Reject',
                    ])
                    ->multiple(),

                SelectFilter::make('unit_bisnis')
                    ->label('Unit Bisnis')
                    ->options([
                        'Heinz' => 'Heinz',
                        'Kraft' => 'Kraft',
                        'ABC' => 'ABC',
                    ])
                    ->multiple(),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->headerActions([
                // Action::make('clearAll')
                //     ->label('Hapus Semua Rejected')
                //     ->icon('heroicon-o-trash')
                //     ->color('danger')
                //     ->requiresConfirmation()
                //     ->modalHeading('Hapus Semua SKU Rejected?')
                //     ->modalDescription('Semua data SKU yang di-reject akan dihapus permanen. Lanjutkan?')
                //     ->action(function () {
                //         try {
                //             VendorSalesOrderDRejected::truncate();

                //             Notification::make()
                //                 ->success()
                //                 ->title('Berhasil!')
                //                 ->body('Semua data SKU rejected telah dihapus.')
                //                 ->send();
                //         } catch (\Exception $e) {
                //             Notification::make()
                //                 ->danger()
                //                 ->title('Gagal!')
                //                 ->body($e->getMessage())
                //                 ->send();
                //         }
                //     }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('rejected_at', 'desc');
    }
}
