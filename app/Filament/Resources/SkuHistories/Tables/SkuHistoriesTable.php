<?php

namespace App\Filament\Resources\SkuHistories\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\DatePicker;
use Illuminate\Support\Facades\DB;

class SkuHistoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query->leftJoin('tgu_pickinglist_rack_h as pl', 'TGU_tr_inv_out_h.BKB_code', '=', 'pl.pl_rack_code')
                      ->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
                      ->select('TGU_tr_inv_out_h.*', 'pl.pl_dispaching_h', 'dsp.Dpcth_code_h', 'dsp.Dpcth_SO')
                      ->where('TGU_tr_inv_out_h.inv_out_date', '>=', '2025-01-01')
                      ->distinct();
            })
            ->defaultSort('rec_dateupdate', 'desc')
            ->columns([
                TextColumn::make('rec_dateupdate')
                    ->label('Inv Out Date')
                    ->date('d-m-Y')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('inv_out_code')
                    ->label('Inv Out Code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('BKB_code')
                    ->label('BKB Code')
                    ->searchable()
                    ->sortable(),
                // TextColumn::make('pl_dispaching_h')
                //     ->label('Picking List Code')
                //     ->searchable()
                //     ->sortable(),
                TextColumn::make('Dpcth_code_h')
                    ->label('Dispatch Code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('Dpcth_SO')
                    ->label('SO Number')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                Filter::make('inv_out_date')
                    ->form([
                        DatePicker::make('date_from')
                            ->label('Dari Tanggal')
                            ->placeholder('Pilih tanggal awal'),
                        DatePicker::make('date_until')
                            ->label('Sampai Tanggal')
                            ->placeholder('Pilih tanggal akhir'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('TGU_tr_inv_out_h.inv_out_date', '>=', $date),
                            )
                            ->when(
                                $data['date_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('TGU_tr_inv_out_h.inv_out_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['date_from'] ?? null) {
                            $indicators[] = 'Dari: ' . \Carbon\Carbon::parse($data['date_from'])->format('d M Y');
                        }
                        if ($data['date_until'] ?? null) {
                            $indicators[] = 'Sampai: ' . \Carbon\Carbon::parse($data['date_until'])->format('d M Y');
                        }
                        return $indicators;
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                // EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DeleteBulkAction::make(),
                ]),
            ]);
    }
}
