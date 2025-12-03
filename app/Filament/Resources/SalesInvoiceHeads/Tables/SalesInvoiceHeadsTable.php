<?php

namespace App\Filament\Resources\SalesInvoiceHeads\Tables;

use App\Filament\Exports\SalesInvoiceHeadExporter;
use App\Filament\Imports\SalesInvoiceHeadImporter;
use App\Models\SalesInvoiceHead;
use App\Models\SqlServer\Retailer;
use App\Services\SalesInvoiceSyncService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Collection;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SalesInvoiceHeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->modifyQueryUsing(fn ($query) => $query->where('user_id', auth()->id())->where('upload_status', '!=', 'sent')->orderBy('is_retailer_valid', 'asc')->orderBy('is_terms_valid', 'asc'))
            ->columns([
                TextColumn::make('invoice_number')
                    ->searchable()
                    ->sortable()
                    ->label('Invoice No'),

                TextColumn::make('site_code')
                    ->sortable()
                    ->searchable()
                    ->label('Site'),

                TextColumn::make('retailer_code')
                    ->toggleable()
                    ->searchable()
                    ->color(function ($state) {
                        if (empty($state)) return null;
                        
                        static $cache = [];
                        
                        if (array_key_exists($state, $cache)) {
                            return $cache[$state] ? null : 'danger';
                        }

                        try {
                            $exists = \App\Models\SqlServer\Retailer::where('code', $state)->exists();
                            $cache[$state] = $exists;
                            return $exists ? null : 'danger';
                        } catch (\Throwable $e) {
                            return null; // Fail safe
                        }
                    })
                    ->tooltip(function ($state) {
                         if (empty($state)) return null;
                        
                        static $cache = [];
                        
                        // Re-use cache if populated (likely populated by color() call if it ran first, but order isn't guaranteed)
                        if (array_key_exists($state, $cache)) {
                            return $cache[$state] ? null : 'Toko tidak ditemukan di RCM';
                        }

                        try {
                            $exists = \App\Models\SqlServer\Retailer::where('code', $state)->exists();
                            $cache[$state] = $exists;
                            return $exists ? null : 'Toko tidak ditemukan di RCM';
                        } catch (\Throwable $e) {
                            return 'Gagal cek ke RCM';
                        }
                    }),

                TextColumn::make('retailer_name')
                    ->toggleable()
                    ->limit(25)
                    ->searchable(),

                TextColumn::make('sales_representative_code')
                    ->label('Sales Rep')
                    ->toggleable()
                    ->searchable(),

                TextColumn::make('invoice_date')
                    ->date()
                    ->sortable(),

                TextColumn::make('terms')
                    ->label('Terms')
                    ->sortable()
                    ->color(fn ($state, $record) => match ($record->is_terms_valid) {
                        true => 'success',
                        false => 'danger',
                        default => null,
                    })
                    ->tooltip(fn ($state, $record) => match ($record->is_terms_valid) {
                        false => 'Terms tidak sesuai dengan data toko (Cash/Credit)',
                        default => null,
                    }),

                TextColumn::make('net_value')
                    ->numeric(2)
                    ->sortable()
                    ->label('Net')
                    ->summarize(Sum::make()),

                TextColumn::make('last_updated_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('invoice_number')->searchable(),
                TextColumn::make('site_code'),
                TextColumn::make('upload_status')
                    ->badge()
                    ->colors([
                        'gray'   => 'pending',
                        'success'=> 'sent',
                        'danger' => 'failed',
                    ]),
                TextColumn::make('upload_message')
                    ->label('Warning')
                    ->limit(50)
                    ->tooltip(fn ($state) => $state)
                    ->badge()
                    ->color('warning')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('uploaded_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('invoice_date')
                    ->form([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('invoice_date', '>=', $date))
                            ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('invoice_date', '<=', $date));
                    }),

                SelectFilter::make('site_code')
                    ->options(fn () => SalesInvoiceHead::query()
                        ->select('site_code')
                        ->distinct()
                        ->pluck('site_code', 'site_code')
                        ->toArray()),

                SelectFilter::make('upload_status')
                    ->options([
                        'pending' => 'Pending',
                        'sent'    => 'Sent',
                        'failed'  => 'Failed',
                    ]),

                SelectFilter::make('is_retailer_valid')
                    ->label('Status Toko')
                    ->options([
                        1 => 'Valid',
                        0 => 'Tidak Valid',
                    ]),

                SelectFilter::make('is_terms_valid')
                    ->label('Status Terms')
                    ->options([
                        1 => 'Valid',
                        0 => 'Tidak Valid',
                    ]),
            ])
            ->headerActions([


                Action::make('checkStoreData')
                    ->label('Check Data Toko')
                    ->icon('heroicon-o-check-circle')
                    ->color('warning')
                    ->action(function () {
                        $retailerCodes = SalesInvoiceHead::where('user_id', auth()->id())
                            ->where('upload_status', 'pending')
                            ->distinct()
                            ->pluck('retailer_code')
                            ->filter();
                        
                        if ($retailerCodes->isEmpty()) {
                             Notification::make()
                                ->title('Tidak ada data pending atau kode toko kosong')
                                ->warning()
                                ->send();
                            return;
                        }

                        // Check against SQL Server Retailer
                        try {
                            $existingRetailers = Retailer::whereIn('code', $retailerCodes)->pluck('code')->toArray();
                        } catch (\Throwable $e) {
                             Notification::make()
                                ->title('Gagal koneksi ke SQL Server')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                            return;
                        }

                        $missingRetailers = $retailerCodes->diff($existingRetailers);

                        // Update validity in DB
                        SalesInvoiceHead::where('user_id', auth()->id())
                            ->whereIn('retailer_code', $existingRetailers)
                            ->where('upload_status', 'pending')
                            ->update(['is_retailer_valid' => true]);

                        if ($missingRetailers->isNotEmpty()) {
                            SalesInvoiceHead::where('user_id', auth()->id())
                                ->whereIn('retailer_code', $missingRetailers)
                                ->where('upload_status', 'pending')
                                ->update(['is_retailer_valid' => false]);
                        }

                        if ($missingRetailers->isEmpty()) {
                            Notification::make()
                                ->title('Semua data toko valid')
                                ->success()
                                ->send()
                                ->sendToDatabase(auth()->user());
                        } else {
                            Notification::make()
                                ->title('Data toko tidak ditemukan di SQL Server')
                                ->body('Kode toko: ' . $missingRetailers->implode(', '))
                                ->danger()
                                ->persistent()
                                ->send()
                                ->sendToDatabase(auth()->user());
                        }
                    }),

                Action::make('checkTerms')
                    ->label('Check Terms')
                    ->icon('heroicon-o-document-check')
                    ->color('info')
                    ->action(function () {
                        $pendingInvoices = SalesInvoiceHead::where('user_id', auth()->id())
                            ->where('upload_status', 'pending')
                            ->get();

                        if ($pendingInvoices->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada data pending')
                                ->warning()
                                ->send();
                            return;
                        }

                        $retailerCodes = $pendingInvoices->pluck('retailer_code')->unique()->filter();

                        try {
                            $retailers = Retailer::whereIn('code', $retailerCodes)->get()->keyBy('code');
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal koneksi ke SQL Server')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                            return;
                        }

                        $invalidCount = 0;

                        foreach ($pendingInvoices as $invoice) {
                            $retailer = $retailers->get($invoice->retailer_code);
                            
                            if (!$retailer) {
                                // If retailer not found, we can't validate terms properly, or consider it invalid?
                                // Let's skip or mark as invalid? 
                                // Ideally Check Data Toko handles existence. Here we just check terms logic.
                                continue; 
                            }

                            $attr = trim((string) $retailer->sales_attribute);
                            $normalizedAttr = strtolower($attr);
                            $terms = $invoice->terms;
                            $isValid = false;

                            // Rule: Cash/0 -> Terms 0, Credit/1-12 -> Terms != 0
                            if (in_array($normalizedAttr, ['cash', '0'])) {
                                $isValid = ($terms == 0);
                            } elseif ($normalizedAttr === 'credit' || in_array($normalizedAttr, array_map('strval', range(1, 12)))) {
                                $isValid = ($terms != 0);
                            } else {
                                // Unknown attribute, mark as invalid or handle specifically?
                                // For now, let's assume if it's not explicitly Cash/Credit/0-12, it might be invalid or we just default to false
                                $isValid = false; 
                            }

                            $invoice->update(['is_terms_valid' => $isValid]);

                            if (!$isValid) {
                                $invalidCount++;
                            }
                        }

                        if ($invalidCount === 0) {
                            Notification::make()
                                ->title('Semua Terms Valid')
                                ->success()
                                ->send()
                                ->sendToDatabase(auth()->user());
                        } else {
                            Notification::make()
                                ->title("Ditemukan {$invalidCount} invoice dengan Terms tidak valid")
                                ->warning()
                                ->send()
                                ->sendToDatabase(auth()->user());
                        }
                    }),

                // Import dari CSV (bisa dibuat dari Excel)
                ImportAction::make()
                    ->label('Import CSV')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->importer(SalesInvoiceHeadImporter::class)
                    ->options(fn () => ['user_id' => auth()->id()]),

                // Export ke CSV / XLSX
                ExportAction::make()
                    ->label('Export')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->exporter(SalesInvoiceHeadExporter::class),

                Action::make('sendAllPending')
                    ->label('Kirim Semua Pending')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (array $data) {
                        /** @var SalesInvoiceSyncService $service */
                        $service = app(SalesInvoiceSyncService::class);

                        // Ambil semua yang pending milik user ini
                        $pendingHeads = \App\Models\SalesInvoiceHead::where('user_id', auth()->id())
                            ->where('upload_status', '!=', 'sent')
                            ->get();

                        if ($pendingHeads->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada invoice pending')
                                ->warning()
                                ->send()
                                ->sendToDatabase(auth()->user());
                            return;
                        }

                        $forcedSiteCode = $data['site_code_selection'] ?? null;
                        $result = $service->sendMany($pendingHeads, $forcedSiteCode);

                        Notification::make()
                            ->title('Kirim Semua Selesai')
                            ->body("Total: {$result['total']}, Berhasil: {$result['success']}, Gagal: {$result['failed']}")
                            ->success()
                            ->send()
                            ->sendToDatabase(auth()->user());
                    })
                    ->form([
                        \Filament\Forms\Components\Select::make('site_code_selection')
                            ->label('Pilih Cabang / Area')
                            ->options(function () {
                                return \App\Models\SqlServer\MsCabang::pluck('cab_desc', 'cab_code');
                            })
                            ->searchable()
                            ->required(),
                    ]),

                
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('sendOne')
                    ->label('Kirim ke RCM')
                    ->icon('heroicon-m-arrow-up-tray')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (SalesInvoiceHead $record) => $record->upload_status !== 'sent')
                    ->action(function (SalesInvoiceHead $record, array $data) {
                        /** @var SalesInvoiceSyncService $service */
                        $service = app(SalesInvoiceSyncService::class);

                        $forcedSiteCode = $data['site_code_selection'] ?? null;
                        $result = $service->sendOne($record, $forcedSiteCode);

                        Notification::make()
                            ->title($result['success'] ? 'Berhasil' : 'Gagal')
                            ->body($result['message'])
                            ->{$result['success'] ? 'success' : 'danger'}()
                            ->send()
                            ->sendToDatabase(auth()->user());
                    })
                    ->form([
                        \Filament\Forms\Components\Select::make('site_code_selection')
                            ->label('Pilih Cabang / Area')
                            ->options(function () {
                                return \App\Models\SqlServer\MsCabang::pluck('cab_desc', 'cab_code');
                            })
                            ->searchable()
                            ->required(),
                    ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('sendSelected')
                        ->label('Kirim yang dipilih ke RCM')
                        ->icon('heroicon-m-arrow-up-tray')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (Collection $records, array $data) {
                            /** @var SalesInvoiceSyncService $service */
                            $service = app(SalesInvoiceSyncService::class);

                            $forcedSiteCode = $data['site_code_selection'] ?? null;
                            $result = $service->sendMany($records, $forcedSiteCode);

                            Notification::make()
                                ->title('Kirim bulk selesai')
                                ->body("Total: {$result['total']}, Berhasil: {$result['success']}, Gagal: {$result['failed']}")
                                ->success()
                                ->send()
                                ->sendToDatabase(auth()->user());
                        })
                        ->form([
                            \Filament\Forms\Components\Select::make('site_code_selection')
                                ->label('Pilih Cabang / Area')
                                ->options(function () {
                                    return \App\Models\SqlServer\MsCabang::pluck('cab_desc', 'cab_code');
                                })
                                ->searchable()
                                ->required(),
                        ]),
                ]),
            ]);
    }
}
