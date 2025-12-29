<?php

namespace App\Filament\Resources\Historyinvoices\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Forms\Components\DatePicker;
use Illuminate\Support\Facades\Auth;

class HistoryinvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->defaultPaginationPageOption(50)
            ->paginated([10, 25, 50, 100])
            ->defaultSort('uploaded_at', 'desc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->searchable()
                    ->sortable()
                    ->label('Invoice No')
                    ->copyable()
                    ->copyMessage('Invoice number copied'),

                TextColumn::make('site_code')
                    ->sortable()
                    ->searchable()
                    ->label('Site'),

                TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->sortable()
                    ->visible(fn () => Auth::user()?->hasRole('Admin'))
                    ->badge()
                    ->color('gray'),

                TextColumn::make('retailer_code')
                    ->searchable()
                    ->label('Retailer Code'),

                TextColumn::make('retailer_name')
                    ->limit(25)
                    ->searchable()
                    ->label('Retailer'),

                TextColumn::make('sales_representative_code')
                    ->label('Sales Rep')
                    ->toggleable(),

                TextColumn::make('invoice_date')
                    ->date()
                    ->sortable()
                    ->label('Invoice Date'),

                TextColumn::make('terms')
                    ->label('Terms')
                    ->sortable(),

                TextColumn::make('net_value')
                    ->numeric(2)
                    ->sortable()
                    ->label('Net Value')
                    ->summarize(Sum::make()),

                TextColumn::make('upload_status')
                    ->badge()
                    ->color('success')
                    ->formatStateUsing(fn () => 'Sent')
                    ->label('Status'),

                TextColumn::make('uploaded_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Sent At')
                    ->since(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Imported At')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('uploaded_at')
                    ->label('Tanggal Kirim')
                    ->form([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('uploaded_at', '>=', $date))
                            ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('uploaded_at', '<=', $date));
                    }),

                Filter::make('invoice_date')
                    ->label('Tanggal Invoice')
                    ->form([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('invoice_date', '>=', $date))
                            ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('invoice_date', '<=', $date));
                    }),

                SelectFilter::make('site_code')
                    ->label('Site')
                    ->options(fn () => \App\Models\SalesInvoiceHead::query()
                        ->where('upload_status', 'sent')
                        ->select('site_code')
                        ->distinct()
                        ->pluck('site_code', 'site_code')
                        ->toArray()),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                // Read-only - no bulk actions needed
            ]);
    }
}
