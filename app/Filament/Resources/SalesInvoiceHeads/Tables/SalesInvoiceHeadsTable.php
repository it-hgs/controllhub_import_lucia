<?php

namespace App\Filament\Resources\SalesInvoiceHeads\Tables;

use App\Filament\Exports\SalesInvoiceHeadExporter;
use App\Filament\Imports\SalesInvoiceHeadImporter;
use App\Models\SalesInvoiceHead;
use App\Models\SqlServer\Retailer;
use App\Services\SalesInvoiceSyncService;
use App\Services\InvoiceSyncValidationService;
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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesInvoiceHeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->defaultPaginationPageOption(100)
            ->paginated([10, 25, 50, 100])
            ->modifyQueryUsing(fn ($query) => $query
                ->where('user_id', Auth::id())
                ->where('upload_status', '!=', 'sent') // Filter out sent invoices for performance
                ->select('sales_invoice_heads.*')
                ->selectSub(function ($subquery) {
                    $subquery->selectRaw('COUNT(*)')
                        ->from('sales_invoice_details')
                        ->whereColumn('sales_invoice_details.invoice_number', 'sales_invoice_heads.invoice_number')
                        ->whereColumn('sales_invoice_details.user_id', 'sales_invoice_heads.user_id')
                        ->whereNull('sales_invoice_details.deleted_at');
                }, 'details_count')
                ->orderBy('is_invoice_unique', 'asc')
                ->orderBy('is_retailer_valid', 'asc')
                ->orderBy('is_terms_valid', 'asc'))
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

                TextColumn::make('store_type')
                    ->label('Tipe Toko')
                    ->toggleable()
                    ->badge()
                    ->state(function ($record) {
                        static $cache = [];
                        $retailerCode = $record->retailer_code;
                        
                        if (empty($retailerCode)) return null;
                        
                        if (array_key_exists($retailerCode, $cache)) {
                            return $cache[$retailerCode];
                        }

                        try {
                            $retailer = \App\Models\SqlServer\Retailer::where('code', $retailerCode)->first();
                            if ($retailer) {
                                $cache[$retailerCode] = [
                                    'type' => $retailer->store_type,
                                    'limit' => $retailer->limit ?? 0,
                                ];
                            } else {
                                $cache[$retailerCode] = null;
                            }
                            return $cache[$retailerCode];
                        } catch (\Throwable $e) {
                            return null;
                        }
                    })
                    ->formatStateUsing(fn ($state) => $state['type'] ?? 'Unknown')
                    ->color(fn ($state) => match ($state['type'] ?? null) {
                        'Cash' => 'warning',
                        'Credit' => 'info',
                        default => 'gray',
                    })
                    ->icon(fn ($state) => match ($state['type'] ?? null) {
                        'Cash' => 'heroicon-o-banknotes',
                        'Credit' => 'heroicon-o-credit-card',
                        default => 'heroicon-o-question-mark-circle',
                    })
                    ->tooltip(function ($state) {
                        if (!$state) return 'Data toko tidak ditemukan';
                        
                        $type = $state['type'] ?? 'Unknown';
                        $limit = $state['limit'] ?? 0;
                        
                        if ($type === 'Credit' && $limit > 0) {
                            return "Toko Credit - Limit: Rp " . number_format($limit, 0, ',', '.');
                        }
                        
                        return "Toko {$type}";
                    }),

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

                TextColumn::make('sync_validation_status')
                    ->label('SO Match')
                    ->badge()
                    ->colors([
                        'gray'    => 'PENDING',
                        'success' => 'MATCHED',
                        'danger'  => 'MISMATCH',
                        'warning' => 'NOT_FOUND',
                    ])
                    ->tooltip(fn ($record) => $record->sync_validation_message ?? 'Belum divalidasi')
                    ->icon(fn ($state) => match ($state) {
                        'MATCHED' => 'heroicon-o-check-circle',
                        'MISMATCH' => 'heroicon-o-x-circle',
                        'NOT_FOUND' => 'heroicon-o-question-mark-circle',
                        default => 'heroicon-o-clock',
                    }),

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

                SelectFilter::make('sync_validation_status')
                    ->label('SO Match Status')
                    ->options([
                        'PENDING'   => 'Pending',
                        'MATCHED'   => 'Matched',
                        'MISMATCH'  => 'Mismatch',
                        'NOT_FOUND' => 'SO Not Found',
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



                Action::make('verifyAll')
                    ->label('Verifikasi & Validasi Data')
                    ->icon('heroicon-o-shield-check')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Mulai Verifikasi Data?')
                    ->modalDescription('Proses ini akan mengecek Integritas, Validitas Toko, Terms, dan Duplikasi data. Pastikan koneksi internet stabil.')
                    ->modalSubmitActionLabel('Ya, Verifikasi Sekarang')
                    ->action(function (\Livewire\Component $livewire) {
                        $userId = Auth::id();
                        $pending = SalesInvoiceHead::where('user_id', $userId)
                            ->where('upload_status', 'pending')
                            ->get();

                        if ($pending->isEmpty()) {
                            Notification::make()->title('Tidak ada invoice pending')->warning()->send();
                            return;
                        }

                        $errors = [
                            'integrity' => [],
                            'retailer' => [],
                            'terms' => [],
                            'duplicate' => [],
                            'sku' => [],
                        ];

                        // 1. Integrity Check (Has Details?)
                        // Use whereNotExists with explicit subquery because the relationship's scope
                        // ($this->user_id) doesn't work in query context, and we need to match
                        // BOTH invoice_number AND user_id
                        $errors['integrity'] = SalesInvoiceHead::whereIn('id', $pending->pluck('id'))
                            ->whereNotExists(function ($query) {
                                $query->select(DB::raw(1))
                                    ->from('sales_invoice_details')
                                    ->whereColumn('sales_invoice_details.invoice_number', 'sales_invoice_heads.invoice_number')
                                    ->whereColumn('sales_invoice_details.user_id', 'sales_invoice_heads.user_id')
                                    ->whereNull('sales_invoice_details.deleted_at');
                            })
                            ->pluck('invoice_number')
                            ->toArray();
                        
                        // 2 & 3. Check Retailer & Terms
                        $retailerCodes = $pending->pluck('retailer_code')->unique()->filter();
                        
                        try {
                            $rcmRetailers = Retailer::whereIn('code', $retailerCodes)->get()->keyBy('code');
                        } catch (\Throwable $e) {
                            Notification::make()->title('Gagal connect RCM (Retailer)')->body($e->getMessage())->danger()->send();
                            return;
                        }

                        foreach ($pending as $inv) {
                            $retailer = $rcmRetailers->get($inv->retailer_code);
                            
                            // Check Retailer
                            if (! $retailer) {
                                $inv->update([
                                    'is_retailer_valid' => false,
                                    'is_terms_valid' => false
                                ]);
                                $errors['retailer'][] = $inv->retailer_code;
                                continue;
                            } else {
                                $inv->update(['is_retailer_valid' => true]);
                            }

                            // Check Terms using store_type accessor
                            $storeType = $retailer->store_type;
                            $isValidTerms = false;
                            
                            if ($storeType === 'Cash') {
                                $isValidTerms = ($inv->terms == 0);
                            } elseif ($storeType === 'Credit') {
                                // Credit stores can have both cash (0) or credit (>0) terms
                                $isValidTerms = true; 
                            } else {
                                // Unknown store type - invalid
                                $isValidTerms = false;
                            }


                            $inv->update(['is_terms_valid' => $isValidTerms]);
                            if (! $isValidTerms) {
                                $errors['terms'][] = "{$inv->invoice_number} ({$inv->terms})";
                            }

                            // 5. Check SKU Valid in Master Product
                            try {
                                $details = \App\Models\SalesInvoiceDetail::where('invoice_number', $inv->invoice_number)
                                    ->where('user_id', $inv->user_id)
                                    ->whereNull('deleted_at')
                                    ->get();

                                if ($details->isNotEmpty()) {
                                    $skuList = $details->pluck('distributor_stock_keeping_unit')->unique()->filter()->toArray();
                                    
                                    if (!empty($skuList)) {
                                        $validSkus = \App\Models\SqlServer\ProductBusiness::whereIn('SKU_Business', $skuList)
                                            ->pluck('SKU_Business')
                                            ->toArray();

                                        foreach ($details as $detail) {
                                            $isValid = in_array($detail->distributor_stock_keeping_unit, $validSkus);
                                            $detail->update(['is_sku_valid' => $isValid]);

                                            if (!$isValid) {
                                                $errors['sku'][] = "{$inv->invoice_number}: {$detail->distributor_stock_keeping_unit}";
                                            }
                                        }
                                    }
                                }
                            } catch (\Throwable $e) {
                                $errors['sku'][] = "{$inv->invoice_number}: DB Check Failed";
                            }
                        }

                        // 4. Check Invoice Exists in RCM (HEAD and DRAFT tables)
                        // IMPORTANT: Always get fresh data from RCM, no caching
                        $invoiceNumbers = $pending->pluck('invoice_number')->unique()->filter()->values()->toArray();
                        try {
                            // Force fresh connection to SQL Server
                            $sqlConnection = DB::connection('sqlsrv_tgu');
                            $sqlConnection->reconnect();
                            
                            // Check HEAD table with fresh query
                            $existingInRcm = \App\Models\SqlServer\SqlServerSalesInvoiceHead::on('sqlsrv_tgu')
                                ->whereIn('invoice_number', $invoiceNumbers)
                                ->pluck('invoice_number')
                                ->toArray();
                            
                            // Check DRAFT table with fresh query
                            $existingInDraft = \App\Models\SqlServer\TrInvDraftMain::on('sqlsrv_tgu')
                                ->whereIn('invoice_number', $invoiceNumbers)
                                ->pluck('invoice_number')
                                ->toArray();
                            
                            // Merge duplicates from both tables
                            $allDuplicates = array_unique(array_merge($existingInRcm, $existingInDraft));
                        } catch (\Throwable $e) {
                             Notification::make()->title('Gagal connect RCM (Invoice)')->body($e->getMessage())->danger()->send();
                             return;
                        }

                        // Reset ALL pending invoices to unique FIRST (important for re-validation)
                        SalesInvoiceHead::whereIn('id', $pending->pluck('id'))->update(['is_invoice_unique' => true]);

                        if (! empty($allDuplicates)) {
                            SalesInvoiceHead::where('user_id', $userId)
                                ->whereIn('invoice_number', $allDuplicates)
                                ->update(['is_invoice_unique' => false]);
                            $errors['duplicate'] = $allDuplicates;
                        }

                        $livewire->dispatch('refreshStats');
                        
                        $hasErrors = false;

                        // 1. Integrity Notification
                        if (!empty($errors['integrity'])) {
                            $hasErrors = true;
                            $count = count($errors['integrity']);
                            $list = implode(', ', array_slice($errors['integrity'], 0, 5));
                            if ($count > 5) $list .= ", +".($count-5)." more";
                            
                            Notification::make()
                                ->title("❌ Integrity Check Failed ({$count})")
                                ->body("Invoice tanpa detail:\n{$list}")
                                ->danger()
                                ->duration(6000)
                                ->send()
                                ->sendToDatabase(Auth::user());
                        }

                        // 2. Retailer Notification
                        if (!empty($errors['retailer'])) {
                            $hasErrors = true;
                            $uniqueRetailers = array_unique($errors['retailer']);
                            $count = count($uniqueRetailers);
                            $list = implode(', ', array_slice($uniqueRetailers, 0, 5));
                            if ($count > 5) $list .= ", +".($count-5)." more";

                            Notification::make()
                                ->title("❌ Toko Tidak Valid ({$count})")
                                ->body("Kode toko tidak ditemukan di RCM:\n{$list}")
                                ->danger()
                                ->duration(6000)
                                ->send()
                                ->sendToDatabase(Auth::user());
                        }

                        // 3. Terms Notification
                        if (!empty($errors['terms'])) {
                            $hasErrors = true;
                            $count = count($errors['terms']);
                            $list = implode(', ', array_slice($errors['terms'], 0, 5));
                            if ($count > 5) $list .= ", +".($count-5)." more";

                            Notification::make()
                                ->title("⚠️ Terms Invalid ({$count})")
                                ->body("Terms tidak sesuai tipe toko:\n{$list}")
                                ->warning()
                                ->duration(6000)
                                ->send()
                                ->sendToDatabase(Auth::user());
                        }

                        // 4. Duplicate Notification
                        if (!empty($errors['duplicate'])) {
                            $hasErrors = true;
                            $count = count($errors['duplicate']);
                            $list = implode(', ', array_slice($errors['duplicate'], 0, 5));
                            if ($count > 5) $list .= ", +".($count-5)." more";

                            Notification::make()
                                ->title("⛔ Duplikat di RCM ({$count})")
                                ->body("Invoice sudah terdaftar di RCM:\n{$list}")
                                ->danger()
                                ->duration(6000)
                                ->send()
                                ->sendToDatabase(Auth::user());
                        }

                        // 5. SKU Notification (NEW)
                        if (!empty($errors['sku'])) {
                            $hasErrors = true;
                            $count = count($errors['sku']);
                            $list = implode(', ', array_slice($errors['sku'], 0, 5));
                            if ($count > 5) $list .= ", +".($count-5)." more";

                            Notification::make()
                                ->title("❌ SKU Tidak Valid ({$count})")
                                ->body("SKU tidak ditemukan di Master Product:\n{$list}")
                                ->danger()
                                ->duration(6000)
                                ->send()
                                ->sendToDatabase(Auth::user());
                        }

                        if (!$hasErrors) {
                            Notification::make()
                                ->title('Semua Validasi Sukses!')
                                ->body('Data siap dikirim. Integritas, Toko, Terms, Uniqueness, dan SKU aman.')
                                ->success()
                                ->send()
                                ->sendToDatabase(Auth::user());
                        } else {
                            // Optional: Global alert just to say check notifications
                            Notification::make()
                                ->title('Validasi Selesai (Ditemukan Masalah)')
                                ->body('Silakan cek daftar notifikasi untuk detail per kategori error.')
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('validateSoMatch')
                    ->label('Validasi SO Match')
                    ->icon('heroicon-o-link')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Validasi Kesesuaian dengan SO Invoice?')
                    ->modalDescription('Proses ini akan mengecek apakah data Sales Invoice sesuai dengan SO Invoice yang dikirim ke vendor. Pastikan SO Invoice sudah di-generate.')
                    ->modalSubmitActionLabel('Ya, Validasi Sekarang')
                    ->action(function (\Livewire\Component $livewire) {
                        /** @var InvoiceSyncValidationService $service */
                        $service = app(InvoiceSyncValidationService::class);

                        $result = $service->validateAllPending(Auth::id());

                        $matchedCount = collect($result)->where('status', 'MATCHED')->count();
                        $mismatchCount = collect($result)->where('status', 'MISMATCH')->count();
                        $notFoundCount = collect($result)->where('status', 'NOT_FOUND')->count();

                        if ($matchedCount > 0) {
                            Notification::make()
                                ->title("✅ Matched ({$matchedCount})")
                                ->body("Invoice yang sesuai dengan SO Invoice.")
                                ->success()
                                ->duration(6000)
                                ->send()
                                ->sendToDatabase(Auth::user());
                        }

                        if ($mismatchCount > 0) {
                            $mismatchList = collect($result)
                                ->where('status', 'MISMATCH')
                                ->take(5)
                                ->map(fn ($r) => "{$r['invoice_number']}: {$r['message']}")
                                ->implode("\n");
                            
                            Notification::make()
                                ->title("❌ Mismatch ({$mismatchCount})")
                                ->body("Data tidak sesuai:\n{$mismatchList}")
                                ->danger()
                                ->duration(8000)
                                ->send()
                                ->sendToDatabase(Auth::user());
                        }

                        if ($notFoundCount > 0) {
                            Notification::make()
                                ->title("⚠️ SO Not Found ({$notFoundCount})")
                                ->body("SO Invoice tidak ditemukan untuk beberapa Sales Invoice.")
                                ->warning()
                                ->duration(6000)
                                ->send()
                                ->sendToDatabase(Auth::user());
                        }

                        if (empty($result)) {
                            Notification::make()
                                ->title('Tidak ada invoice pending untuk divalidasi')
                                ->warning()
                                ->send();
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
                        $pendingHeads = \App\Models\SalesInvoiceHead::where('user_id', Auth::id())
                            ->where('upload_status', '!=', 'sent')
                            ->has('details')
                            ->get();

                        if ($pendingHeads->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada invoice pending')
                                ->warning()
                                ->send()
                                ->sendToDatabase(Auth::user());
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
                            ->sendToDatabase(Auth::user());

                        $livewire->dispatch('refreshStats');
                    })
                    ->form([
                        \Filament\Forms\Components\Select::make('site_code_selection')
                            ->label('Pilih Cabang / Area')
                            ->options(function () {
                                $allowed = config('rcm.allowed_cab_codes', []);
                                $query = \App\Models\SqlServer\MsCabang::query();
                                if (!empty($allowed)) {
                                    $query->whereIn('cab_code', $allowed);
                                }
                                return $query->pluck('cab_desc', 'cab_code');
                            })
                            ->searchable()
                            ->required(),
                        \Filament\Forms\Components\Select::make('client_selection')
                            ->label('Pilih Client (Optional)')
                            ->options(function () {
                                $allowed = config('rcm.allowed_gudang_codes', []);
                                $query = \App\Models\SqlServer\MsGudang::distinct();
                                if (!empty($allowed)) {
                                    $query->whereIn('Gudang_code', $allowed);
                                }
                                return $query->pluck('Gudang_code', 'Gudang_code')->toArray();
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
                    ->options(fn () => [
                        'user_id' => Auth::id(),
                        'import_batch' => now()->format('Ymd-His'),
                    ]),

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
                            ->sendToDatabase(Auth::user());

                        $livewire->dispatch('refreshStats');
                    })
                    ->form([
                        \Filament\Forms\Components\Select::make('site_code_selection')
                            ->label('Pilih Cabang / Area')
                            ->options(function () {
                                $allowed = config('rcm.allowed_cab_codes', []);
                                $query = \App\Models\SqlServer\MsCabang::query();
                                if (!empty($allowed)) {
                                    $query->whereIn('cab_code', $allowed);
                                }
                                return $query->pluck('cab_desc', 'cab_code');
                            })
                            ->searchable()
                            ->required(),
                        \Filament\Forms\Components\Select::make('client_selection')
                            ->label('Pilih Client (Optional)')
                            ->options(function () {
                                $allowed = config('rcm.allowed_gudang_codes', []);
                                $query = \App\Models\SqlServer\MsGudang::distinct();
                                if (!empty($allowed)) {
                                    $query->whereIn('Gudang_code', $allowed);
                                }
                                return $query->pluck('Gudang_code', 'Gudang_code')->toArray();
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
                                ->sendToDatabase(Auth::user());

                            $livewire->dispatch('refreshStats');
                        })
                        ->form([
                            \Filament\Forms\Components\Select::make('site_code_selection')
                                ->label('Pilih Cabang / Area')
                                ->options(function () {
                                    $allowed = config('rcm.allowed_cab_codes', []);
                                    $query = \App\Models\SqlServer\MsCabang::query();
                                    if (!empty($allowed)) {
                                        $query->whereIn('cab_code', $allowed);
                                    }
                                    return $query->pluck('cab_desc', 'cab_code');
                                })
                                ->searchable()
                                ->required(),
                            \Filament\Forms\Components\Select::make('client_selection')
                                ->label('Pilih Client (Optional)')
                                ->options(function () {
                                    $allowed = config('rcm.allowed_gudang_codes', []);
                                    $query = \App\Models\SqlServer\MsGudang::distinct();
                                    if (!empty($allowed)) {
                                        $query->whereIn('Gudang_code', $allowed);
                                    }
                                    return $query->pluck('Gudang_code', 'Gudang_code')->toArray();
                                })
                                ->searchable()
                                ->placeholder('Biarkan kosong untuk auto-detect'),
                        ]),
                ]),
            ]);
    }
}
