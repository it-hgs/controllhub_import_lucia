<?php

namespace App\Filament\Resources\DispatchMonitoring\Tables;

use App\Models\SqlServer\DispatchMain;
use App\Services\DispatchReconciliationService;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DispatchMonitoringTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(fn () => DispatchMain::query()->where('rec_status', '1'))
            ->poll(null) // Disable auto-refresh for performance
            ->defaultPaginationPageOption(25)
            ->paginated([10, 25, 50, 100])
            ->defaultSort('rec_datecreated', 'desc')
            ->columns(self::getColumns())
            ->filters(self::getFilters())
            ->filtersFormColumns(4)
            ->actions([
                ViewAction::make()
                    ->icon('heroicon-o-eye'),
            ])
            ->bulkActions([]);
    }

    protected static function getColumns(): array
    {
        return [
            TextColumn::make('Dpcth_code_h')
                ->label('Dispatch Code')
                ->searchable()
                ->sortable()
                ->copyable()
                ->weight('bold')
                ->color('primary'),

            TextColumn::make('Dptch_date')
                ->label('Date')
                ->date('d M Y')
                ->sortable(),

            TextColumn::make('rec_areacode')
                ->label('Area')
                ->searchable()
                ->sortable()
                ->badge()
                ->color('info'),

            TextColumn::make('Dpcth_Drv_code')
                ->label('Driver')
                ->searchable()
                ->sortable()
                ->limit(20)
                ->tooltip(fn ($record) => $record->Dpcth_Drv_code),

            TextColumn::make('Dpcth_Vhcl_code')
                ->label('Vehicle')
                ->searchable()
                ->sortable()
                ->badge()
                ->color('gray'),

            TextColumn::make('Dpch_type')
                ->label('Business')
                ->searchable()
                ->sortable()
                ->badge()
                ->color(fn ($state) => match($state) {
                    'Heinz' => 'danger',
                    'Gain Yum' => 'success',
                    default => 'gray',
                }),

            TextColumn::make('Dpch_dispach_inv_total')
                ->label('Total')
                ->numeric()
                ->sortable()
                ->alignCenter()
                ->badge()
                ->color('primary'),

            TextColumn::make('Dpch_dispach_inv_cash')
                ->label('✅')
                ->numeric()
                ->sortable()
                ->alignCenter()
                ->color('success')
                ->tooltip('Delivered/Cash'),

            TextColumn::make('Dpch_dispach_inv_cancel')
                ->label('❌')
                ->numeric()
                ->sortable()
                ->alignCenter()
                ->color(fn ($state) => $state > 0 ? 'danger' : 'gray')
                ->tooltip('Cancelled'),

            TextColumn::make('Dpch_dispach_inv_partial')
                ->label('🟡')
                ->numeric()
                ->sortable()
                ->alignCenter()
                ->color(fn ($state) => $state > 0 ? 'warning' : 'gray')
                ->tooltip('Partial'),

            TextColumn::make('Dpch_dispach_inv_reschedule')
                ->label('🔄')
                ->numeric()
                ->sortable()
                ->alignCenter()
                ->color(fn ($state) => $state > 0 ? 'info' : 'gray')
                ->tooltip('Rescheduled'),

            TextColumn::make('Dpch_status')
                ->label('Status')
                ->searchable()
                ->sortable()
                ->badge()
                ->color(fn ($state) => match(strtolower($state ?? '')) {
                    'close', 'delivered' => 'success',
                    'open' => 'warning',
                    'planing' => 'info',
                    'cancel' => 'danger',
                    'reschedule' => 'warning',
                    default => 'gray',
                }),

            // Reconciliation Status Column
            TextColumn::make('reconciliation_status')
                ->label('Recon')
                ->badge()
                ->getStateUsing(function ($record) {
                    static $cache = [];
                    $code = $record->Dpcth_code_h;
                    
                    if (!isset($cache[$code])) {
                        $service = app(DispatchReconciliationService::class);
                        $status = $service->calculateReconciliationStatus($code);
                        $cache[$code] = $status['overall'];
                    }
                    
                    return match($cache[$code]) {
                        'complete' => '✅ OK',
                        'mismatch' => '⚠️ Selisih',
                        default => '⏳ Proses',
                    };
                })
                ->color(fn ($state) => match(true) {
                    str_contains($state ?? '', 'OK') => 'success',
                    str_contains($state ?? '', 'Selisih') => 'danger',
                    default => 'warning',
                })
                ->tooltip('Status Reconciliation: Dispatching + Kasir + Gudang'),

            TextColumn::make('Dpch_value')
                ->label('Value')
                ->money('IDR')
                ->sortable()
                ->alignEnd()
                ->toggleable(isToggledHiddenByDefault: true),

            TextColumn::make('rec_datecreated')
                ->label('Created')
                ->dateTime('d M Y H:i')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    protected static function getFilters(): array
    {
        return [
            Filter::make('date_range')
                ->form([
                    DatePicker::make('from')
                        ->label('From Date'),
                    DatePicker::make('to')
                        ->label('To Date'),
                ])
                ->query(function (Builder $query, array $data): Builder {
                    return $query
                        ->when($data['from'], fn ($q, $date) => $q->whereDate('Dptch_date', '>=', $date))
                        ->when($data['to'], fn ($q, $date) => $q->whereDate('Dptch_date', '<=', $date));
                })
                ->indicateUsing(function (array $data): array {
                    $indicators = [];
                    if ($data['from'] ?? null) {
                        $indicators[] = 'From: ' . \Carbon\Carbon::parse($data['from'])->format('d M Y');
                    }
                    if ($data['to'] ?? null) {
                        $indicators[] = 'To: ' . \Carbon\Carbon::parse($data['to'])->format('d M Y');
                    }
                    return $indicators;
                }),

            SelectFilter::make('Dpch_status')
                ->label('Status')
                ->options(function () {
                    // Get status options dynamically from database with count
                    $statuses = DispatchMain::query()
                        ->where('rec_status', '1')
                        ->select('Dpch_status')
                        ->selectRaw('COUNT(*) as cnt')
                        ->whereNotNull('Dpch_status')
                        ->groupBy('Dpch_status')
                        ->orderByDesc('cnt')
                        ->get();

                    $icons = [
                        'open' => '🟡',
                        'close' => '🟢',
                        'planing' => '🔵',
                        'reschedule' => '🔄',
                        'cancel' => '❌',
                        'delivered' => '✅',
                    ];

                    return $statuses->mapWithKeys(function ($item) use ($icons) {
                        $status = $item->Dpch_status;
                        $icon = $icons[strtolower($status)] ?? '⚪';
                        return [$status => "{$icon} {$status} ({$item->cnt})"];
                    })->toArray();
                })
                ->multiple()
                ->searchable()
                ->preload(),

            SelectFilter::make('rec_areacode')
                ->label('Area')
                ->options(fn () => DispatchMain::query()
                    ->select('rec_areacode')
                    ->distinct()
                    ->whereNotNull('rec_areacode')
                    ->orderBy('rec_areacode')
                    ->limit(50)
                    ->pluck('rec_areacode', 'rec_areacode')
                    ->toArray()
                )
                ->searchable()
                ->preload(),

            SelectFilter::make('Dpch_type')
                ->label('Business')
                ->options(fn () => DispatchMain::query()
                    ->select('Dpch_type')
                    ->distinct()
                    ->whereNotNull('Dpch_type')
                    ->where('Dpch_type', '!=', 'NONE')
                    ->orderBy('Dpch_type')
                    ->limit(20)
                    ->pluck('Dpch_type', 'Dpch_type')
                    ->toArray()
                )
                ->searchable()
                ->preload(),
        ];
    }
}
