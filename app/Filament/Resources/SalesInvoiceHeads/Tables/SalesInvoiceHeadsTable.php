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
            ->modifyQueryUsing(fn ($query) => $query->where('user_id', auth()->id())->where('upload_status', '!=', 'sent')->withCount('details')->orderBy('is_invoice_unique', 'asc')->orderBy('is_retailer_valid', 'asc')->orderBy('is_terms_valid', 'asc'))
            ->columns([
                TextColumn::make('invoice_number')
                    ->searchable()
                    ->sortable()
                    ->label('Invoice No')
                    ->color(fn ($record) => $record->details_count === 0 ? 'danger' : null)
                    ->tooltip(fn ($record) => $record->details_count === 0 ? 'Invoice tidak memiliki details (kosong)' : null),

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

                TextColumn::make('is_invoice_unique')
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
                    })
                    ->tooltip(fn ($state) => match ($state) {
                        true => 'Invoice belum ada di RCM (Aman)',
                        false => 'Invoice sudah ada di RCM (Duplikat)',
                        default => 'Belum dicek',
                    }),

                TextColumn::make('net_value')
                    ->numeric(2)
                    ->sortable()
                    ->label('Net')
                    ->summarize(Sum::make()),

                TextColumn::make('last_updated_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),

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

                SelectFilter::make('is_invoice_unique')
                    ->label('Status Unique')
                    ->options([
                        1 => 'Unique',
                        0 => 'Duplicate',
                    ]),
            ])
            ->headerActions([



                Action::make('checkIntegrity')
                    ->label('Check Integrity')
                    ->icon('heroicon-o-shield-check')
                    ->color('primary')
                    ->action(function (\Livewire\Component $livewire) {
                        $pendingHeads = SalesInvoiceHead::where('user_id', auth()->id())
                            ->where('upload_status', 'pending')
                            ->doesntHave('details')
                            ->get();

                        if ($pendingHeads->isEmpty()) {
                            Notification::make()
                                ->title('Integrity Check Passed')
                                ->body('Semua invoice pending memiliki details.')
                                ->success()
                                ->send()
                                ->sendToDatabase(auth()->user());
                        } else {
                            Notification::make()
                                ->title('Integrity Check Failed')
                                ->body('Ditemukan invoice tanpa details: ' . $pendingHeads->pluck('invoice_number')->implode(', '))
                                ->danger()
                                ->persistent()
                                ->send()
                                ->sendToDatabase(auth()->user());
                        }

                        $livewire->dispatch('refreshStats');
                    }),

                Action::make('checkStoreData')
                    ->label('Check Data Toko')
                    ->icon('heroicon-o-check-circle')
                    ->color('warning')
                    ->action(function (\Livewire\Component $livewire) {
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

                        // Check against RCM Retailer
                        try {
                            $existingRetailers = Retailer::whereIn('code', $retailerCodes)->pluck('code')->toArray();
                        } catch (\Throwable $e) {
                             Notification::make()
                                ->title('Gagal koneksi ke RCM')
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
                                ->update([
                                    'is_retailer_valid' => false,
                                    'is_terms_valid'    => false, // Also invalidate terms if retailer is missing
                                ]);
                        }

                        if ($missingRetailers->isEmpty()) {
                            Notification::make()
                                ->title('Semua data toko valid')
                                ->success()
                                ->send()
                                ->sendToDatabase(auth()->user());
                        } else {
                            Notification::make()
                                ->title('Data toko tidak ditemukan di RCM')
                                ->body('Kode toko: ' . $missingRetailers->implode(', '))
                                ->danger()
                                ->persistent()
                                ->send()
                                ->sendToDatabase(auth()->user());
                        }

                        $livewire->dispatch('refreshStats');
                    }),

                Action::make('checkTerms')
                    ->label('Check Terms')
                    ->icon('heroicon-o-document-check')
                    ->color('info')
                    ->action(function (\Livewire\Component $livewire) {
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
                                ->title('Gagal koneksi ke RCM')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                            return;
                        }

                        $invalidCount = 0;

                        foreach ($pendingInvoices as $invoice) {
                            $retailer = $retailers->get($invoice->retailer_code);
                            
                            if (!$retailer) {
                                // If retailer not found, mark terms as invalid too
                                $invoice->update(['is_terms_valid' => false]);
                                $invalidCount++;
                                continue; 
                            }

                            $attr = trim((string) $retailer->sales_attribute);
                            $normalizedAttr = strtolower($attr);
                            $terms = $invoice->terms;
                            $isValid = false;

                            // Rule: Cash/Tunai/0 -> Terms 0
                            // Credit/Kredit/Tempo/1-12 -> Terms != 0
                            if (in_array($normalizedAttr, ['cash', 'tunai', '0'])) {
                                $isValid = ($terms == 0);
                            } elseif (in_array($normalizedAttr, ['credit', 'kredit', 'tempo']) || in_array($normalizedAttr, array_map('strval', range(1, 12)))) {
                                $isValid = ($terms != 0);
                            } else {
                                // Unknown attribute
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

                        $livewire->dispatch('refreshStats');
                    }),

                Action::make('checkInvoiceExists')
                    ->label('Check Invoice di RCM')
                    ->icon('heroicon-o-magnifying-glass-circle')
                    ->color('danger')
                    ->action(function (\Livewire\Component $livewire) {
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

                        $invoiceNumbers = $pendingInvoices->pluck('invoice_number')->unique()->filter();

                        try {
                            $existingInvoices = \App\Models\SqlServer\SqlServerSalesInvoiceHead::whereIn('invoice_number', $invoiceNumbers)
                                ->pluck('invoice_number')
                                ->toArray();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal koneksi ke RCM')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                            return;
                        }

                        // Update status in DB
                        SalesInvoiceHead::where('user_id', auth()->id())
                            ->whereIn('invoice_number', $invoiceNumbers)
                            ->where('upload_status', 'pending')
                            ->update(['is_invoice_unique' => true]); // Default to true

                        if (!empty($existingInvoices)) {
                            SalesInvoiceHead::where('user_id', auth()->id())
                                ->whereIn('invoice_number', $existingInvoices)
                                ->where('upload_status', 'pending')
                                ->update(['is_invoice_unique' => false]); // Mark duplicates as false
                        }

                        if (empty($existingInvoices)) {
                            Notification::make()
                                ->title('Semua Invoice Aman')
                                ->body('Belum ada invoice yang terdaftar di RCM.')
                                ->success()
                                ->send()
                                ->sendToDatabase(auth()->user());
                        } else {
                            Notification::make()
                                ->title('Ditemukan Invoice Duplikat di RCM')
                                ->body('Invoice berikut sudah ada: ' . implode(', ', $existingInvoices))
                                ->danger()
                                ->persistent()
                                ->send()
                                ->sendToDatabase(auth()->user());
                        }

                        $livewire->dispatch('refreshStats');
                    }),

                Action::make('sendAllPending')
                    ->label('Kirim Semua Pending')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (array $data, \Livewire\Component $livewire) {
                        /** @var SalesInvoiceSyncService $service */
                        $service = app(SalesInvoiceSyncService::class);

                        // Ambil semua yang pending milik user ini
                        $pendingHeads = \App\Models\SalesInvoiceHead::where('user_id', auth()->id())
                            ->where('upload_status', '!=', 'sent')
                            ->has('details')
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
                        $forcedClient = $data['client_selection'] ?? null;
                        $result = $service->sendMany($pendingHeads, $forcedSiteCode, $forcedClient);

                        Notification::make()
                            ->title('Kirim Semua Selesai')
                            ->body("Total: {$result['total']}, Berhasil: {$result['success']}, Gagal: {$result['failed']}")
                            ->success()
                            ->send()
                            ->sendToDatabase(auth()->user());

                        $livewire->dispatch('refreshStats');
                    })
                    ->form([
                        \Filament\Forms\Components\Select::make('site_code_selection')
                            ->label('Pilih Cabang / Area')
                            ->options(function () {
                                return \App\Models\SqlServer\MsCabang::pluck('cab_desc', 'cab_code');
                            })
                            ->searchable()
                            ->searchable()
                            ->required(),
                        \Filament\Forms\Components\Select::make('client_selection')
                            ->label('Pilih Client (Optional)')
                            ->options(function () {
                                return \App\Models\SqlServer\MsGudang::distinct()->pluck('Gudang_code', 'Gudang_code')->toArray();
                            })
                            ->searchable()
                            ->placeholder('Biarkan kosong untuk auto-detect'),
                        ]),
                    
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
                    ->action(function (SalesInvoiceHead $record, array $data, \Livewire\Component $livewire) {
                        if ($record->details()->count() === 0) {
                            Notification::make()
                                ->title('Gagal')
                                ->body('Invoice tidak memiliki detail item. Tidak dapat dikirim.')
                                ->danger()
                                ->send();
                            return;
                        }

                        /** @var SalesInvoiceSyncService $service */
                        $service = app(SalesInvoiceSyncService::class);

                        $forcedSiteCode = $data['site_code_selection'] ?? null;
                        $forcedClient = $data['client_selection'] ?? null;
                        $result = $service->sendOne($record, $forcedSiteCode, $forcedClient);

                        Notification::make()
                            ->title($result['success'] ? 'Berhasil' : 'Gagal')
                            ->body($result['message'])
                            ->{$result['success'] ? 'success' : 'danger'}()
                            ->send()
                            ->sendToDatabase(auth()->user());

                        $livewire->dispatch('refreshStats');
                    })
                    ->form([
                        \Filament\Forms\Components\Select::make('site_code_selection')
                            ->label('Pilih Cabang / Area')
                            ->options(function () {
                                return \App\Models\SqlServer\MsCabang::pluck('cab_desc', 'cab_code');
                            })
                            ->searchable()
                            ->searchable()
                            ->required(),
                        \Filament\Forms\Components\Select::make('client_selection')
                            ->label('Pilih Client (Optional)')
                            ->options(function () {
                                return \App\Models\SqlServer\MsGudang::distinct()->pluck('Gudang_code', 'Gudang_code')->toArray();
                            })
                            ->searchable()
                            ->placeholder('Biarkan kosong untuk auto-detect'),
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
                        ->action(function (Collection $records, array $data, \Livewire\Component $livewire) {
                            // Filter records that have details
                            $validRecords = $records->filter(function ($record) {
                                return $record->details()->count() > 0;
                            });

                            if ($validRecords->isEmpty()) {
                                Notification::make()
                                    ->title('Tidak ada invoice valid')
                                    ->body('Semua invoice yang dipilih tidak memiliki detail.')
                                    ->warning()
                                    ->send();
                                return;
                            }

                            /** @var SalesInvoiceSyncService $service */
                            $service = app(SalesInvoiceSyncService::class);

                            $forcedSiteCode = $data['site_code_selection'] ?? null;
                            $forcedClient = $data['client_selection'] ?? null;
                            $result = $service->sendMany($validRecords, $forcedSiteCode, $forcedClient);

                            Notification::make()
                                ->title('Kirim bulk selesai')
                                ->body("Total: {$result['total']}, Berhasil: {$result['success']}, Gagal: {$result['failed']}")
                                ->success()
                                ->send()
                                ->sendToDatabase(auth()->user());

                            $livewire->dispatch('refreshStats');
                        })
                        ->form([
                            \Filament\Forms\Components\Select::make('site_code_selection')
                                ->label('Pilih Cabang / Area')
                                ->options(function () {
                                    return \App\Models\SqlServer\MsCabang::pluck('cab_desc', 'cab_code');
                                })
                                ->searchable()
                                ->searchable()
                                ->required(),
                            \Filament\Forms\Components\Select::make('client_selection')
                                ->label('Pilih Client (Optional)')
                                ->options(function () {
                                    return \App\Models\SqlServer\MsGudang::distinct()->pluck('Gudang_code', 'Gudang_code')->toArray();
                                })
                                ->searchable()
                                ->placeholder('Biarkan kosong untuk auto-detect'),
                        ]),
                ]),
            ]);
    }
}
