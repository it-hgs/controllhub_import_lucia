<?php

namespace App\Filament\Resources\PaymentHistory;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Filament\Forms\Components\DatePicker;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;
use UnitEnum;

/**
 * @deprecated This resource is disabled. Use PaymentHistoryList Page instead.
 * Kept for reference but hidden from navigation.
 */
class PaymentHistoryResource extends Resource
{
    // DISABLED - Filament 4 requires Eloquent Builder but we use raw SQL Server queries
    protected static bool $shouldRegisterNavigation = false;
    
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;
    protected static ?string $navigationLabel = 'Payment History (OLD)';
    protected static string|UnitEnum|null $navigationGroup = 'Finance';
    protected static ?int $navigationSort = 99;
    protected static ?string $modelLabel = 'Payment';
    protected static ?string $pluralModelLabel = 'Payment History';
    protected static ?string $slug = 'payment-history-old';

    public static function table(Table $table): Table
    {
        return $table
            ->query(fn () => static::getQuery())
            ->columns([
                TextColumn::make('inv_invoice_number')
                    ->label('Invoice')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                    
                TextColumn::make('inv_retailer_code')
                    ->label('Retailer')
                    ->searchable()
                    ->sortable(),
                    
                TextColumn::make('business_name')
                    ->label('Nama Toko')
                    ->searchable()
                    ->limit(25)
                    ->tooltip(fn ($record) => $record->business_name),
                    
                TextColumn::make('inv_invoice_date')
                    ->label('Tgl Invoice')
                    ->date('d M Y')
                    ->sortable(),
                    
                TextColumn::make('invsales_from')
                    ->label('Source')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Driver' => 'success',
                        'Sales' => 'info',
                        null, '', 'NONE' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => $state ?: 'NONE'),
                    
                TextColumn::make('inv_type')
                    ->label('Method')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Cash' => 'success',
                        'Dompet' => 'info',
                        'Bukti Transfer' => 'purple',
                        'Giro' => 'danger',
                        'Giro and Cash' => 'warning',
                        'Bukti Transfer and Cash' => 'pink',
                        default => 'gray',
                    }),
                    
                TextColumn::make('value_faktur_cash')
                    ->label('Cash')
                    ->money('IDR')
                    ->sortable()
                    ->color('success'),
                    
                TextColumn::make('inv_value_giro')
                    ->label('Giro')
                    ->money('IDR')
                    ->sortable()
                    ->color('info'),
                    
                TextColumn::make('total_payment')
                    ->label('Total')
                    ->money('IDR')
                    ->sortable()
                    ->weight('bold'),
                    
                TextColumn::make('inv_closingcode')
                    ->label('Closing Code')
                    ->searchable()
                    ->limit(15)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('invsales_from')
                    ->label('Payment Source')
                    ->options([
                        'Driver' => 'Driver',
                        'Sales' => 'Sales',
                        'NONE' => 'Direct/Legacy (NONE)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'],
                            fn (Builder $q, $value): Builder => $value === 'NONE' 
                                ? $q->whereNull('invsales_from')->orWhere('invsales_from', '')
                                : $q->where('invsales_from', $value),
                        );
                    }),
                    
                SelectFilter::make('inv_type')
                    ->label('Payment Method')
                    ->options([
                        'Cash' => 'Cash',
                        'Dompet' => 'Dompet',
                        'Bukti Transfer' => 'Bukti Transfer',
                        'Giro' => 'Giro',
                        'Giro and Cash' => 'Giro and Cash',
                        'Bukti Transfer and Cash' => 'Bukti Transfer and Cash',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['value'],
                            fn (Builder $q, $value): Builder => $q->where('inv_type', $value),
                        );
                    }),
                    
                Filter::make('date_range')
                    ->form([
                        DatePicker::make('from_date')
                            ->label('From Date'),
                        DatePicker::make('to_date')
                            ->label('To Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from_date'],
                                fn (Builder $q, $date): Builder => $q->whereDate('inv_invoice_date', '>=', $date),
                            )
                            ->when(
                                $data['to_date'],
                                fn (Builder $q, $date): Builder => $q->whereDate('inv_invoice_date', '<=', $date),
                            );
                    }),
            ])
            ->defaultSort('inv_invoice_date', 'desc')
            ->striped()
            ->paginated([25, 50, 100]);
    }

    public static function getQuery(): Builder
    {
        return DB::connection('sqlsrv_tgu')->table('tgu_tr_invsales_pay_d as p')
            ->leftJoin('tgu_ms_retailer as r', 'p.inv_retailer_code', '=', 'r.code')
            ->select([
                'p.inv_invoice_number',
                'p.inv_retailer_code',
                'r.business_name',
                'p.inv_invoice_date',
                'p.invsales_from',
                'p.inv_type',
                'p.value_faktur_cash',
                'p.inv_value_giro',
                DB::raw('(p.value_faktur_cash + ISNULL(p.inv_value_giro, 0)) as total_payment'),
                'p.inv_closingcode',
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentHistory::route('/'),
        ];
    }
}
