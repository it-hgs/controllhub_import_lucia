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
use Illuminate\Support\Facades\Auth;

class SalesInvoiceDetailsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->defaultPaginationPageOption(100)
            ->paginated([10, 25, 50, 100])

            ->modifyQueryUsing(fn ($query) => $query
                ->where('user_id', Auth::id())
                // Exclude details whose parent head has been sent
                ->whereNotIn('invoice_number', function ($subquery) {
                    $subquery->select('invoice_number')
                        ->from('sales_invoice_heads')
                        ->where('user_id', Auth::id())
                        ->where('upload_status', 'sent');
                })
                ->orderBy('is_sku_valid', 'asc')
                ->orderBy('is_unique', 'asc'))
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice No')
                    ->searchable()
                    ->label('Invoice No')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('is_unique')
                    ->label('Unique')
                    ->badge()
                    ->sortable()
                    ->colors([
                        'success' => true,
                        'danger' => false,
                    ])
                    ->formatStateUsing(fn ($state) => match ($state) {
                        true => 'Unique',
                        false => 'Duplicate',
                        default => 'Unchecked',
                    })
                    ->icon(fn ($state) => match ($state) {
                        true => 'heroicon-o-check-circle',
                        false => 'heroicon-o-x-circle',
                        default => 'heroicon-o-question-mark-circle',
                    }),

                TextColumn::make('line_number')
                    ->sortable(),

                TextColumn::make('distributor_stock_keeping_unit')
                    ->label('SKU')
                    ->searchable()
                    ->color(function ($state) {
                        if (empty($state)) return null;
                        
                        static $cache = [];
                        
                        if (array_key_exists($state, $cache)) {
                            return $cache[$state] ? 'success' : 'danger';
                        }

                        try {
                            $exists = \App\Models\SqlServer\ProductBusiness::where('SKU_Business', $state)->exists();
                            $cache[$state] = $exists;
                            return $exists ? 'success' : 'danger';
                        } catch (\Throwable $e) {
                            return null; // Fail safe
                        }
                    })
                    ->tooltip(function ($state) {
                        if (empty($state)) return null;
                        
                        static $cache = [];
                        
                        if (array_key_exists($state, $cache)) {
                            return $cache[$state] ? 'SKU ditemukan di RCM' : 'SKU tidak ditemukan di RCM';
                        }

                        try {
                            $exists = \App\Models\SqlServer\ProductBusiness::where('SKU_Business', $state)->exists();
                            $cache[$state] = $exists;
                            return $exists ? 'SKU ditemukan di RCM' : 'SKU tidak ditemukan di RCM';
                        } catch (\Throwable $e) {
                            return 'Gagal cek ke RCM';
                        }
                    }),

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
                
                \Filament\Tables\Filters\SelectFilter::make('is_unique')
                    ->label('Status Unique')
                    ->options([
                        1 => 'Unique',
                        0 => 'Duplicate',
                    ]),
            ])
            ->headerActions([
                \Filament\Actions\Action::make('checkDetails')
                    ->label('Check Detail di RCM')
                    ->icon('heroicon-o-magnifying-glass-circle')
                    ->color('danger')
                    ->action(function (\Livewire\Component $livewire) {
                        $details = \App\Models\SalesInvoiceDetail::where('user_id', Auth::id())->get();

                        if ($details->isEmpty()) {
                            \Filament\Notifications\Notification::make()->title('Tidak ada data')->warning()->send();
                            return;
                        }

                        $invoiceNumbers = $details->pluck('invoice_number')->unique()->filter();

                        try {
                            // Ambil semua detail dari RCM yang punya invoice number tersebut
                            $existingDetails = \App\Models\SqlServer\SqlServerSalesInvoiceDetail::whereIn('invoice_number', $invoiceNumbers)
                                ->select('invoice_number', 'line_number')
                                ->get();
                        } catch (\Throwable $e) {
                            \Filament\Notifications\Notification::make()->title('Gagal koneksi ke RCM')->body($e->getMessage())->danger()->send();
                            return;
                        }

                        // Map existing: "INV-123|1" => true
                        $existingMap = [];
                        foreach ($existingDetails as $ed) {
                            $key = $ed->invoice_number . '|' . $ed->line_number;
                            $existingMap[$key] = true;
                        }

                        $duplicateCount = 0;

                        foreach ($details as $detail) {
                            $key = $detail->invoice_number . '|' . $detail->line_number;
                            $isUnique = !isset($existingMap[$key]);
                            
                            $detail->update(['is_unique' => $isUnique]);

                            if (!$isUnique) {
                                $duplicateCount++;
                            }
                        }

                        if ($duplicateCount === 0) {
                            \Filament\Notifications\Notification::make()->title('Semua Detail Aman (Unique)')->success()->send();
                        } else {
                            \Filament\Notifications\Notification::make()
                                ->title("Ditemukan {$duplicateCount} detail duplikat")
                                ->danger()
                                ->persistent()
                                ->send();
                        }

                        $livewire->dispatch('refreshStats'); // Optional if you have stats
                    }),

                \Filament\Actions\Action::make('checkSku')
                    ->label('Validasi SKU')
                    ->icon('heroicon-o-cube')
                    ->color('info')
                    ->action(function (\Livewire\Component $livewire) {
                        $details = \App\Models\SalesInvoiceDetail::where('user_id', Auth::id())->get();

                        if ($details->isEmpty()) {
                            \Filament\Notifications\Notification::make()->title('Tidak ada data')->warning()->send();
                            return;
                        }

                        $skuList = $details->pluck('distributor_stock_keeping_unit')->unique()->filter();

                        try {
                            // Ambil SKU yang ada di RCM
                            $existingSkus = \App\Models\SqlServer\ProductBusiness::whereIn('SKU_Business', $skuList)
                                ->pluck('SKU_Business')
                                ->toArray();
                        } catch (\Throwable $e) {
                            \Filament\Notifications\Notification::make()->title('Gagal koneksi ke RCM')->body($e->getMessage())->danger()->send();
                            return;
                        }

                        $invalidCount = 0;

                        foreach ($details as $detail) {
                            $isValid = in_array($detail->distributor_stock_keeping_unit, $existingSkus);
                            $detail->update(['is_sku_valid' => $isValid]);

                            if (!$isValid) {
                                $invalidCount++;
                            }
                        }

                        if ($invalidCount === 0) {
                            \Filament\Notifications\Notification::make()->title('Semua SKU Valid')->success()->send();
                        } else {
                            \Filament\Notifications\Notification::make()
                                ->title("Ditemukan {$invalidCount} SKU tidak valid")
                                ->danger()
                                ->persistent()
                                ->send();
                        }

                        $livewire->dispatch('refreshStats');
                    }),

                ImportAction::make()
                    ->label('Import CSV')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->importer(SalesInvoiceDetailImporter::class)
                    ->options(fn () => [
                        'user_id' => Auth::id(),
                        'import_batch' => now()->format('Ymd-His'),
                    ]),

                ExportAction::make()
                    ->label('Export')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->exporter(SalesInvoiceDetailExporter::class),
            ])
            ->recordActions([
                ViewAction::make(),
                // EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
