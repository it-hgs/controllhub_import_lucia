<?php

namespace App\Filament\Resources\SalesInvoiceDetails\Tables;

use App\Filament\Exports\SalesInvoiceDetailExporter;
use App\Filament\Imports\SalesInvoiceDetailImporter;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;

class SalesInvoiceDetailsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->modifyQueryUsing(fn ($query) => $query->where('user_id', auth()->id()))
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice No')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('line_number')
                    ->sortable(),

                TextColumn::make('distributor_stock_keeping_unit')
                    ->label('SKU')
                    ->searchable(),

                TextColumn::make('unit_quantity')
                    ->numeric(2)
                    ->label('Qty (Unit)'),

                TextColumn::make('eaches_quantity')
                    ->numeric(2)
                    ->label('Qty (Eaches)')
                    ->toggleable(),

                TextColumn::make('unit_price')
                    ->numeric(2)
                    ->prefix('Rp')
                    ->label('Unit Price'),

                TextColumn::make('gross_value')
                    ->numeric(2)
                    ->prefix('Rp')
                    ->label('Gross'),

                TextColumn::make('discount_percentage')
                    ->label('Disc %')
                    ->toggleable(),

                TextColumn::make('net_value')
                    ->numeric(2)
                    ->prefix('Rp')
                    ->label('Net')
                    ->summarize(Sum::make()->money('IDR')),

                TextColumn::make('last_updated_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                 Filter::make('invoice_number')
                    ->form([
                        TextInput::make('invoice_number'),
                    ])
                    ->query(fn ($query, array $data) =>
                        $query->when($data['invoice_number'] ?? null, fn ($q, $v) =>
                            $q->where('invoice_number', 'like', "%{$v}%")
                        )
                    ),
            ])
            ->headerActions([
                ImportAction::make()
                    ->label('Import CSV')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->importer(SalesInvoiceDetailImporter::class)
                    ->options(fn () => ['user_id' => auth()->id()]),

                ExportAction::make()
                    ->label('Export')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->exporter(SalesInvoiceDetailExporter::class),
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
