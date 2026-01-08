<?php

namespace App\Filament\Resources\SoHeads\Tables;

use App\Filament\Imports\SoHeadImporter;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ImportAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;


class SoHeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (\Illuminate\Database\Eloquent\Builder $query) {
                // Hide sent records from table (only show pending and failed)
                $query->where(function ($q) {
                    $q->whereNull('upload_status')
                      ->orWhere('upload_status', '!=', 'sent');
                });
                
                // Prioritize invalid records (0) at the top. 
                // is_retailer_valid: 0=invalid, 1=valid, null=unchecked
                // is_business_name_valid: 0=invalid, 1=valid, null=unchecked
                // Logic: check is_retailer_valid = 0 OR is_business_name_valid = 0 OR is_sku_valid = 0 -> priority 0, else 1
                $query->orderByRaw("CASE WHEN is_retailer_valid = 0 OR is_business_name_valid = 0 OR is_sku_valid = 0 THEN 0 ELSE 1 END");
            })
            ->poll('5s')
            ->defaultPaginationPageOption(100)
            ->paginated([10, 25, 50, 100])
            ->columns([
                TextColumn::make('so_date')
                    ->label('SO Date')
                    ->date('d/m/Y')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('so_number')
                    ->label('SO Number')
                    ->sortable()
                    ->searchable()
                    ->copyable(),

                TextColumn::make('retailer_code')
                    ->toggleable()
                    ->searchable()
                    ->color(function ($state, $record) {
                        if (empty($state))
                            return null;

                        // Gunakan nilai cached dari database (diset saat import)
                        if ($record->is_retailer_valid === false || $record->is_retailer_valid === 0) {
                            return 'danger';
                        }

                        return null; // Valid atau belum dicek = no color
                    })
                    ->tooltip(function ($state, $record) {
                        if (empty($state))
                            return null;

                        if ($record->is_retailer_valid === false || $record->is_retailer_valid === 0) {
                            return 'Toko tidak ditemukan di RCM';
                        }

                        return null;
                    }),


                TextColumn::make('business_name')
                    ->label('Business Name')
                    ->limit(30)
                    ->tooltip(function ($state, $record) {
                        if (empty($state))
                            return null;
                        if ($record->is_business_name_valid === false) {
                            return 'Business Name berbeda dengan RCM';
                        }
                        return $state;
                    })
                    ->color(function ($state, $record) {
                        if (empty($state))
                            return null;
                        // Kuning: kode ada tapi nama berbeda
                        if ($record->is_business_name_valid === false || $record->is_business_name_valid === 0) {
                            return 'warning';
                        }
                        return null;
                    })
                    ->searchable(),

                TextColumn::make('cat1')
                    ->label('Cat1')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'RT' => 'success',
                        'MT' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('cat2')
                    ->label('Cat2')
                    ->badge(),

                TextColumn::make('sr_code')
                    ->label('SR Code')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('sr_name')
                    ->label('SR Name')
                    ->limit(20)
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('principal_stock_keeping_unit')
                    ->label('SKU')
                    ->searchable()
                    ->copyable()
                    ->color(function ($state, $record) {
                        if (empty($state))
                            return null;
                        if ($record->is_sku_valid === false) {
                            return 'danger';
                        }
                        return null;
                    })
                    ->tooltip(function ($state, $record) {
                        if (empty($state))
                            return null;
                        if ($record->is_sku_valid === false) {
                            return 'SKU tidak tersedia di stok gudang';
                        }
                        return null;
                    }),

                TextColumn::make('description')
                    ->label('Description')
                    ->limit(30)
                    ->tooltip(fn($record) => $record->description)
                    ->searchable(),

                TextColumn::make('order_quantity')
                    ->label('Order Qty')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('order_amt')
                    ->label('Order Amt')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('delivered_quantity')
                    ->label('Delivered Qty')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('invoice_amt')
                    ->label('Invoice Amt')
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('so_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Credit Checked' => 'success',
                        'Pending' => 'warning',
                        'Cancelled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('category')
                    ->label('Category')
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('is_retailer_valid')
                    ->label('Retailer Valid')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('is_sku_valid')
                    ->label('SKU Valid')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('rec_areacode')
                    ->label('Area')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->searchable(),


                TextColumn::make('stock_heinz')
                    ->label('Stok Heinz')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(fn($state) => $state === null ? 'Belum divalidasi' : "Stok Heinz: {$state}"),

                TextColumn::make('stock_heinz_project')
                    ->label('Stok Heinz Project')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(fn($state) => $state === null ? 'Belum divalidasi' : "Stok Heinz Project: {$state}"),

                TextColumn::make('available_stock')
                    ->label('Stok Tersedia')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->placeholder('-')
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(function ($state, $record) {
                        if ($state === null)
                            return 'Belum divalidasi';
                        if ($state <= 0)
                            return 'Stok tidak tersedia';
                        if ($record->order_quantity && $state < $record->order_quantity) {
                            return "Stok kurang: Order {$record->order_quantity}, Tersedia {$state}";
                        }
                        return "Stok mencukupi: {$state}";
                    }),

                TextColumn::make('preferred_unit_bisnis')
                    ->label('Unit Bisnis')
                    ->badge()
                    ->color(fn(?string $state): string => match ($state) {
                        'Heinz Project' => 'success',
                        'Heinz' => 'warning',
                        'Multi' => 'info',
                        'Trading' => 'gray',
                        default => 'gray',
                    })
                    ->placeholder('Default (Heinz)')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('upload_status')
                    ->label('Upload')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'pending' => 'warning',
                        'sent' => 'success',
                        'failed' => 'danger',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('import_batch')
                    ->label('Batch')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('cat1')
                    ->options([
                        'RT' => 'RT',
                        'MT' => 'MT',
                    ]),
                SelectFilter::make('cat2')
                    ->options([
                        'BZ1' => 'BZ1',
                        'BZ2' => 'BZ2',
                    ]),
                SelectFilter::make('so_status')
                    ->options([
                        'Credit Checked' => 'Credit Checked',
                        'Pending' => 'Pending',
                        'Cancelled' => 'Cancelled',
                    ]),
                SelectFilter::make('upload_status')
                    ->options([
                        'pending' => 'Pending',
                        'sent' => 'Sent',
                        'failed' => 'Failed',
                    ]),
                SelectFilter::make('is_retailer_valid')
                    ->label('Status Retailer')
                    ->options([
                        1 => 'Valid',
                        0 => 'Tidak Valid',
                    ]),
                SelectFilter::make('is_sku_valid')
                    ->label('Status SKU')
                    ->options([
                        1 => 'Valid',
                        0 => 'Tidak Valid',
                    ]),
            ])
            ->headerActions([
                Action::make('setArea')
                    ->label(function () {
                        $currentArea = \App\Models\SoHead::where('user_id', Auth::id())
                            ->where('upload_status', 'pending')
                            ->whereNotNull('rec_areacode')
                            ->value('rec_areacode');

                        return $currentArea
                            ? "Area: {$currentArea}"
                            : 'Set Area';
                    })
                    ->icon('heroicon-o-map-pin')
                    ->color(fn() => \App\Models\SoHead::where('user_id', Auth::id())
                        ->where('upload_status', 'pending')
                        ->whereNotNull('rec_areacode')
                        ->exists() ? 'success' : 'gray')
                    ->form([
                        \Filament\Forms\Components\Select::make('rec_areacode')
                            ->label('Pilih Area Gudang')
                            ->options(function () {
                                $allowedAreas = array_keys(config('warehouse.area_rack_prefix', []));
                                try {
                                    return \App\Models\SqlServer\MsCabang::query()
                                        ->select('cab_code', 'cab_desc')
                                        ->whereIn('cab_code', $allowedAreas)
                                        ->orderBy('cab_desc')
                                        ->get()
                                        ->mapWithKeys(fn($item) => [
                                            $item->cab_code => $item->cab_code . ' - ' . $item->cab_desc
                                        ])
                                        ->toArray();
                                } catch (\Throwable $e) {
                                    return config('warehouse.area_options', []);
                                }
                            })
                            ->required()
                            ->native(false)
                            ->searchable()
                            ->helperText('Area akan diterapkan ke semua SO pending'),
                    ])
                    ->action(function (array $data, \Livewire\Component $livewire) {
                        $userId = Auth::id();
                        $areaCode = $data['rec_areacode'];

                        // Get cabang description
                        $comCode = null;
                        try {
                            $cabang = \App\Models\SqlServer\MsCabang::where('cab_code', $areaCode)->first();
                            if ($cabang) {
                                $comCode = $cabang->cab_desc;
                            }
                        } catch (\Throwable $e) {
                            // Ignore
                        }

                        // Update all pending SO
                        $updated = \App\Models\SoHead::where('user_id', $userId)
                            ->where('upload_status', 'pending')
                            ->update([
                                'rec_areacode' => $areaCode,
                                'rec_comcode' => $comCode,
                                'is_sku_valid' => null,
                                'available_stock' => null,
                            ]);

                        Notification::make()
                            ->title("Area berhasil diubah")
                            ->body("{$updated} record SO diupdate ke area {$areaCode}")
                            ->success()
                            ->send();

                        $livewire->dispatch('$refresh');
                    }),

                Action::make('validateRetailer')
                    ->label('Validasi Retailer')
                    ->icon('heroicon-o-shield-check')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Validasi Retailer Code?')
                    ->modalDescription('Proses ini akan mengecek semua retailer_code ke database SQL Server untuk memastikan data valid.')
                    ->modalSubmitActionLabel('Ya, Validasi Sekarang')
                    ->action(function (\Livewire\Component $livewire) {
                        $userId = Auth::id();

                        // Ambil semua SO yang pending milik user ini
                        $pending = \App\Models\SoHead::where('user_id', $userId)
                            ->where('upload_status', 'pending')
                            ->get();

                        if ($pending->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada SO pending')
                                ->warning()
                                ->send();
                            return;
                        }

                        $errors = [
                            'retailer' => [],
                            'business_name' => [],
                        ];

                        // Get unique retailer codes
                        $retailerCodes = $pending->pluck('retailer_code')->unique()->filter();

                        try {
                            $rcmRetailers = \App\Models\SqlServer\Retailer::whereIn('code', $retailerCodes)
                                ->get()
                                ->keyBy('code');
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal connect ke SQL Server')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                            return;
                        }

                        // Update each record
                        foreach ($pending as $so) {
                            $retailer = $rcmRetailers->get($so->retailer_code);

                            $updates = [];
                            $msgAppend = "";

                            // 1. Check Retailer Code
                            if (!$retailer) {
                                $updates['is_retailer_valid'] = false;
                                $updates['is_business_name_valid'] = false;
                                $msgAppend .= " Retailer code {$so->retailer_code} tidak ditemukan.";
                                $errors['retailer'][] = $so->retailer_code;
                            } else {
                                $updates['is_retailer_valid'] = true;

                                // 2. Check Business Name
                                $csvName = strtolower(trim($so->business_name));
                                $rcmName = strtolower(trim($retailer->business_name ?? $retailer->name ?? ''));

                                if ($csvName !== $rcmName) {
                                    $updates['is_business_name_valid'] = false;
                                    $rcmDisplayName = $retailer->business_name ?? $retailer->name ?? '-';
                                    $msgAppend .= " Business Name berbeda (CSV: {$so->business_name} vs RCM: {$rcmDisplayName}).";
                                    $errors['business_name'][] = "{$so->retailer_code}: {$so->business_name} → {$rcmDisplayName}";
                                } else {
                                    $updates['is_business_name_valid'] = true;
                                }
                            }

                            if (!empty($msgAppend)) {
                                $updates['upload_message'] = trim(($so->upload_message ?? '') . $msgAppend);
                            }

                            $so->update($updates);
                        }

                        // Show notifications
                        $hasErrors = false;
                        $currentUser = \Illuminate\Support\Facades\Auth::user();

                        if (!empty($errors['retailer'])) {
                            $hasErrors = true;
                            $uniqueRetailers = array_unique($errors['retailer']);
                            $count = count($uniqueRetailers);
                            $list = implode(', ', array_slice($uniqueRetailers, 0, 5));
                            if ($count > 5)
                                $list .= ", +" . ($count - 5) . " more";

                            Notification::make()
                                ->title("❌ Retailer Tidak Valid ({$count})")
                                ->body("Kode retailer tidak ditemukan di RCM:\n{$list}")
                                ->danger()
                                ->persistent()
                                ->sendToDatabase($currentUser);
                        }

                        if (!empty($errors['business_name'])) {
                            $hasErrors = true;
                            $uniqueErrors = array_unique($errors['business_name']);
                            $count = count($uniqueErrors);
                            $list = implode("\n", array_slice($uniqueErrors, 0, 5));
                            if ($count > 5)
                                $list .= "\n+" . ($count - 5) . " lainnya";

                            Notification::make()
                                ->title("⚠️ Business Name Berbeda ({$count})")
                                ->body("Nama toko di CSV tidak sama dengan RCM:\n{$list}")
                                ->warning()
                                ->persistent()
                                ->sendToDatabase($currentUser);
                        }

                        if (!$hasErrors) {
                            Notification::make()
                                ->title('Validasi Selesai')
                                ->body('Semua Retailer Code dan Business Name Valid!')
                                ->success()
                                ->sendToDatabase($currentUser);
                        }

                        // Also show a toast so user sees immediate feedback
                        Notification::make()
                            ->title($hasErrors ? 'Validasi Selesai dengan Isu' : 'Validasi Sukses')
                            ->body($hasErrors ? 'Cek notifikasi untuk detail kesalahan.' : 'Semua data valid.')
                            ->status($hasErrors ? 'warning' : 'success')
                            ->send();

                    }),

                Action::make('validateSku')
                    ->label('Validasi SKU Stock')
                    ->icon('heroicon-o-cube')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Validasi SKU Stock?')
                    ->modalDescription('Proses ini akan mengecek semua SKU ke database SQL Server untuk memastikan stok tersedia.')
                    ->modalSubmitActionLabel('Ya, Validasi Sekarang')
                    ->action(function (\Livewire\Component $livewire) {
                        $userId = Auth::id();

                        // Ambil semua SO pending milik user ini
                        $pending = \App\Models\SoHead::where('user_id', $userId)
                            ->where('upload_status', 'pending')
                            ->get();

                        if ($pending->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada SO pending')
                                ->warning()
                                ->send();
                            return;
                        }

                        $errors = [];
                        $noAreaErrors = [];

                        // Group SO by area
                        $groupedByArea = $pending->groupBy('rec_areacode');
                        $areaRackMapping = config('warehouse.area_rack_prefix', []);

                        foreach ($groupedByArea as $areaCode => $soRecords) {
                            // Skip jika area kosong
                            if (empty($areaCode)) {
                                foreach ($soRecords as $so) {
                                    $so->update([
                                        'is_sku_valid' => null,
                                        'available_stock' => null,
                                    ]);
                                    $noAreaErrors[] = $so->so_number;
                                }
                                continue;
                            }

                            // Get rack prefixes for this area
                            $rackPrefixes = $areaRackMapping[$areaCode] ?? [];

                            if (empty($rackPrefixes)) {
                                // No mapping found, skip validation
                                foreach ($soRecords as $so) {
                                    $so->update([
                                        'is_sku_valid' => null,
                                        'available_stock' => null,
                                        'upload_message' => trim(($so->upload_message ?? '') . " Area {$areaCode} tidak memiliki mapping rak."),
                                    ]);
                                }
                                continue;
                            }

                            // Get unique SKUs for this area
                            $skuCodes = $soRecords->pluck('principal_stock_keeping_unit')->unique()->filter();

                            if ($skuCodes->isEmpty()) {
                                continue;
                            }

                            try {
                                // Build rack filter condition
                                $rackConditions = collect($rackPrefixes)
                                    ->map(fn($prefix) => "rack.ms_rack_code LIKE '" . str_replace("'", "''", $prefix) . "%'")
                                    ->implode(' OR ');

                                $skuList = $skuCodes->map(fn($v) => "'" . str_replace("'", "''", $v) . "'")->implode(',');

                                // Priority unit_bisnis: Heinz Project first, then fallback to others
                                $unitBisnisPriority = ['Heinz Project', 'Heinz', 'Multi', 'Trading'];
                                
                                $baseQuery = "
                                    SELECT 
                                        sub.ms_product_business_order_code,
                                        SUM(sub.Stock_akhir) as total_stock
                                    FROM (
                                        SELECT
                                            rack.ms_product_business_code,
                                            rack.ms_product_business_order_code,
                                            rack.ms_rack_code,
                                            rack.Stock_akhir,
                                            ROW_NUMBER() OVER (
                                                PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_rack_code
                                                ORDER BY rack.rec_dateupdate DESC
                                            ) AS RN
                                        FROM TGU_tr_inv_main_mutasi_rack rack
                                        INNER JOIN tgu_ms_rack_internal ri 
                                            ON rack.ms_rack_code = ri.rack_internal_code
                                        WHERE rack.ms_rack_code != 'Transit'
                                          AND ({$rackConditions})
                                          AND rack.ms_product_business_order_code IN ({$skuList})
                                          AND rack.rec_areacode = '{$areaCode}'
                                          AND UPPER(rack.unit_bisnis) = :unitBisnis
                                          AND ri.rack_active != 0
                                          AND ri.rack_branch = '{$areaCode}'
                                    ) sub
                                    WHERE sub.RN = 1 AND sub.Stock_akhir > 0
                                    GROUP BY sub.ms_product_business_order_code
                                ";

                                $stockData = collect();
                                $stockDataHeinz = collect();
                                $stockDataHeinzProject = collect();
                                
                                // Query untuk Heinz Project (uppercase untuk UPPER() comparison)
                                $sqlHeinzProject = str_replace(':unitBisnis', "'HEINZ PROJECT'", $baseQuery);
                                $stockDataHeinzProject = collect(\Illuminate\Support\Facades\DB::connection('sqlsrv_tgu')
                                    ->select($sqlHeinzProject))
                                    ->keyBy(fn($item) => strtolower(trim($item->ms_product_business_order_code)));
                                
                                // Query untuk Heinz (uppercase untuk UPPER() comparison)
                                $sqlHeinz = str_replace(':unitBisnis', "'HEINZ'", $baseQuery);
                                $stockDataHeinz = collect(\Illuminate\Support\Facades\DB::connection('sqlsrv_tgu')
                                    ->select($sqlHeinz))
                                    ->keyBy(fn($item) => strtolower(trim($item->ms_product_business_order_code)));

                                // GROUP BY SO NUMBER - untuk menentukan unit bisnis per SO
                                $recordsBySoNumber = $soRecords->groupBy('so_number');
                                
                                foreach ($recordsBySoNumber as $soNumber => $soRows) {
                                    // First pass: collect stock data for all SKUs in this SO
                                    $soHasHeinzProjectStock = false;
                                    $skuStockData = [];
                                    
                                    foreach ($soRows as $so) {
                                        $sku = strtolower(trim($so->principal_stock_keeping_unit ?? ''));
                                        if (empty($sku)) continue;
                                        
                                        $stockHeinzProject = $stockDataHeinzProject->get($sku);
                                        $stockHeinz = $stockDataHeinz->get($sku);
                                        
                                        $heinzProjectValue = $stockHeinzProject ? (int) $stockHeinzProject->total_stock : 0;
                                        $heinzValue = $stockHeinz ? (int) $stockHeinz->total_stock : 0;
                                        
                                        // Cek apakah SKU ini punya stok di Heinz Project
                                        if ($heinzProjectValue > 0) {
                                            $soHasHeinzProjectStock = true;
                                        }
                                        
                                        $skuStockData[$so->id] = [
                                            'heinz_project' => $heinzProjectValue,
                                            'heinz' => $heinzValue,
                                        ];
                                    }
                                    
                                    // Tentukan unit bisnis untuk seluruh SO
                                    // Jika ANY SKU punya stok di Heinz Project → semua ikut Heinz Project
                                    $soUnitBisnis = $soHasHeinzProjectStock ? 'Heinz Project' : 'Heinz';
                                    
                                    // Second pass: update each record with the unified unit bisnis
                                    foreach ($soRows as $so) {
                                        $sku = strtolower(trim($so->principal_stock_keeping_unit ?? ''));
                                        
                                        if (empty($sku)) {
                                            $so->update([
                                                'is_sku_valid' => null, 
                                                'available_stock' => null,
                                                'stock_heinz' => null,
                                                'stock_heinz_project' => null,
                                            ]);
                                            continue;
                                        }
                                        
                                        $stockData = $skuStockData[$so->id] ?? ['heinz_project' => 0, 'heinz' => 0];
                                        $heinzProjectValue = $stockData['heinz_project'];
                                        $heinzValue = $stockData['heinz'];
                                        
                                        // Available stock: prioritas unit bisnis SO, tapi fallback jika 0
                                        // Ini agar item tetap bisa dikirim walaupun stok di unit bisnis prioritas = 0
                                        if ($soUnitBisnis === 'Heinz Project') {
                                            // Prioritas Heinz Project, fallback ke Heinz jika 0
                                            $availableStock = $heinzProjectValue > 0 ? $heinzProjectValue : $heinzValue;
                                        } else {
                                            // Prioritas Heinz, fallback ke Heinz Project jika 0
                                            $availableStock = $heinzValue > 0 ? $heinzValue : $heinzProjectValue;
                                        }
                                        
                                        $isValid = ($heinzProjectValue > 0 || $heinzValue > 0);

                                        $updates = [
                                            'is_sku_valid' => $isValid,
                                            'available_stock' => $availableStock,
                                            'stock_heinz' => $heinzValue,
                                            'stock_heinz_project' => $heinzProjectValue,
                                            'preferred_unit_bisnis' => $soUnitBisnis,
                                        ];

                                        if (!$isValid) {
                                            $errors[] = $so->principal_stock_keeping_unit;
                                            $msgAppend = " SKU {$so->principal_stock_keeping_unit} tidak tersedia di stok area {$areaCode}.";
                                            $updates['upload_message'] = trim(($so->upload_message ?? '') . $msgAppend);
                                        }

                                        $so->update($updates);
                                    }
                                }

                            } catch (\Throwable $e) {
                                Notification::make()
                                    ->title('Gagal connect ke SQL Server')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                                return;
                            }
                        } // end foreach area
            
                        // Show notifications
                        $currentUser = \Illuminate\Support\Facades\Auth::user();

                        if (!empty($noAreaErrors)) {
                            $count = count(array_unique($noAreaErrors));
                            Notification::make()
                                ->title("⚠️ SO Tanpa Area ({$count})")
                                ->body('Beberapa SO tidak memiliki area. Pilih area saat import untuk validasi stok.')
                                ->warning()
                                ->persistent()
                                ->sendToDatabase($currentUser);
                        }

                        if (!empty($errors)) {
                            $uniqueErrors = array_unique($errors);
                            $count = count($uniqueErrors);
                            $list = implode(', ', array_slice($uniqueErrors, 0, 5));
                            if ($count > 5)
                                $list .= ", +" . ($count - 5) . " more";

                            Notification::make()
                                ->title("❌ SKU Tidak Valid ({$count})")
                                ->body("SKU tidak ditemukan atau stok habis di gudang:\n{$list}")
                                ->danger()
                                ->persistent()
                                ->sendToDatabase($currentUser);

                            Notification::make()
                                ->title('Validasi SKU Selesai dengan Isu')
                                ->body('Cek notifikasi untuk detail kesalahan.')
                                ->warning()
                                ->send();
                        } else if (empty($noAreaErrors)) {
                            Notification::make()
                                ->title('Validasi SKU Sukses')
                                ->body('Semua SKU memiliki stok tersedia!')
                                ->success()
                                ->sendToDatabase($currentUser);

                            Notification::make()
                                ->title('Validasi SKU Sukses')
                                ->body('Semua SKU valid dan memiliki stok.')
                                ->success()
                                ->send();
                        }
                    }),
                    ImportAction::make()
                        ->label('Import SO')
                        ->icon('heroicon-o-arrow-up-tray')
                        ->color('primary')
                        ->importer(SoHeadImporter::class)
                        ->options([
                            'user_id' => auth()->id(),
                            'import_batch' => now()->format('Ymd-His'),
                        ])
                        ->chunkSize(500)
                        ->maxRows(15000),
                        
                    Action::make('sendAllPending')
                        ->label('Kirim Semua ke RCM')
                        ->icon('heroicon-o-paper-airplane')
                        ->color('warning')
                        ->modalHeading('Kirim Semua SO Pending ke RCM?')
                        ->modalDescription('Semua SO yang sudah divalidasi akan dikirim ke database RCM dengan area yang dipilih.')
                        ->form([
                            \Filament\Forms\Components\Select::make('rec_areacode')
                                ->label('Pilih Area Tujuan RCM')
                                ->options(function () {
                                    $allowedAreas = array_keys(config('warehouse.area_rack_prefix', []));
                                    try {
                                        return \App\Models\SqlServer\MsCabang::query()
                                            ->select('cab_code', 'cab_desc')
                                            ->whereIn('cab_code', $allowedAreas)
                                            ->orderBy('cab_desc')
                                            ->get()
                                            ->mapWithKeys(fn($item) => [
                                                $item->cab_code => $item->cab_code . ' - ' . $item->cab_desc
                                            ])
                                            ->toArray();
                                    } catch (\Throwable $e) {
                                        return config('warehouse.area_options', []);
                                    }
                                })
                                ->required()
                                ->native(false)
                                ->searchable()
                                ->helperText('Area yang akan digunakan untuk semua SO yang dikirim'),
                        ])
                        ->action(function (array $data, \Livewire\Component $livewire) {
                            $forcedAreaCode = $data['rec_areacode'] ?? null;
                            $userId = Auth::id();
                            $pendingSO = \App\Models\SoHead::where('user_id', $userId)
                                ->where('upload_status', 'pending')
                                ->whereNotNull('rec_areacode')
                                ->where('is_sku_valid', true)
                                ->get();
                            
                            if ($pendingSO->isEmpty()) {
                                Notification::make()
                                    ->title('Tidak ada SO valid untuk dikirim')
                                    ->body('Pastikan SO sudah divalidasi.')
                                    ->warning()
                                    ->send();
                                return;
                            }
                            
                            /** @var \App\Services\SoSyncService $service */
                            $service = app(\App\Services\SoSyncService::class);
                            $result = $service->syncMultiple($pendingSO->pluck('id')->toArray(), $forcedAreaCode);
                            
                            Notification::make()
                                ->title('Kirim Semua Selesai')
                                ->body("Berhasil: {$result['success']}, Gagal: {$result['failed']}")
                                ->success()
                                ->send();
                        }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('sendOne')
                    ->label('Kirim ke RCM')
                    ->icon('heroicon-m-arrow-up-tray')
                    ->color('success')
                    ->visible(fn (\App\Models\SoHead $record) => $record->upload_status !== 'sent')
                    ->form([
                        \Filament\Forms\Components\Select::make('rec_areacode')
                            ->label('Pilih Area Tujuan RCM')
                            ->options(function () {
                                $allowedAreas = array_keys(config('warehouse.area_rack_prefix', []));
                                try {
                                    return \App\Models\SqlServer\MsCabang::query()
                                        ->select('cab_code', 'cab_desc')
                                        ->whereIn('cab_code', $allowedAreas)
                                        ->orderBy('cab_desc')
                                        ->get()
                                        ->mapWithKeys(fn($item) => [
                                            $item->cab_code => $item->cab_code . ' - ' . $item->cab_desc
                                        ])
                                        ->toArray();
                                } catch (\Throwable $e) {
                                    return config('warehouse.area_options', []);
                                }
                            })
                            ->required()
                            ->native(false)
                            ->searchable()
                            ->helperText('Area yang akan digunakan untuk pengiriman ke RCM'),
                    ])
                    ->action(function (\App\Models\SoHead $record, array $data, \Livewire\Component $livewire) {
                        $forcedAreaCode = $data['rec_areacode'] ?? null;
                        
                        // Notifikasi mulai proses
                        Notification::make()
                            ->title('🔄 Memproses...')
                            ->body("Mengirim SO {$record->so_number} ke RCM...")
                            ->info()
                            ->send();
                        
                        /** @var \App\Services\SoSyncService $service */
                        $service = app(\App\Services\SoSyncService::class);
                        $result = $service->syncToRcm($record, false, $forcedAreaCode);
                        
                        if ($result['success']) {
                            Notification::make()
                                ->title('✅ Berhasil Dikirim ke RCM')
                                ->body("SO: {$record->so_number}\nOrder Code: {$result['order_code_h']}\nArea: {$forcedAreaCode}")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('❌ Gagal Mengirim ke RCM')
                                ->body("SO: {$record->so_number}\nError: {$result['error']}")
                                ->danger()
                                ->persistent()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    \Filament\Actions\BulkAction::make('set_heinz_project')
                        ->label('Gunakan Heinz Project')
                        ->icon('heroicon-o-building-office')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Set Unit Bisnis ke Heinz Project')
                        ->modalDescription('SO yang dipilih akan menggunakan stok dari unit bisnis Heinz Project.')
                        ->action(function (\Illuminate\Support\Collection $records) {
                            $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => 'Heinz Project']));
                            \Filament\Notifications\Notification::make()
                                ->title('✅ Unit Bisnis Diubah')
                                ->body(count($records) . ' SO telah diset ke Heinz Project')
                                ->success()
                                ->send();
                        }),
                    
                    \Filament\Actions\BulkAction::make('set_heinz')
                        ->label('Gunakan Heinz')
                        ->icon('heroicon-o-building-storefront')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Set Unit Bisnis ke Heinz')
                        ->modalDescription('SO yang dipilih akan menggunakan stok dari unit bisnis Heinz.')
                        ->action(function (\Illuminate\Support\Collection $records) {
                            $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => 'Heinz']));
                            \Filament\Notifications\Notification::make()
                                ->title('✅ Unit Bisnis Diubah')
                                ->body(count($records) . ' SO telah diset ke Heinz')
                                ->success()
                                ->send();
                        }),
                    
                    \Filament\Actions\BulkAction::make('reset_unit_bisnis')
                        ->label('Reset ke Default')
                        ->icon('heroicon-o-arrow-path')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading('Reset Unit Bisnis')
                        ->modalDescription('Unit bisnis akan di-reset ke default (null).')
                        ->action(function (\Illuminate\Support\Collection $records) {
                            $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => null]));
                            \Filament\Notifications\Notification::make()
                                ->title('🔄 Unit Bisnis Direset')
                                ->body(count($records) . ' SO telah dikembalikan ke default')
                                ->info()
                                ->send();
                        }),
                    
                    \Filament\Actions\BulkAction::make('sendSelected')
                        ->label('Kirim yang dipilih ke RCM')
                        ->icon('heroicon-m-arrow-up-tray')
                        ->color('success')
                        ->modalHeading('Kirim SO yang Dipilih ke RCM?')
                        ->modalDescription('SO yang dipilih dan sudah divalidasi akan dikirim ke database RCM dengan area yang dipilih.')
                        ->form([
                            \Filament\Forms\Components\Select::make('rec_areacode')
                                ->label('Pilih Area Tujuan RCM')
                                ->options(function () {
                                    $allowedAreas = array_keys(config('warehouse.area_rack_prefix', []));
                                    try {
                                        return \App\Models\SqlServer\MsCabang::query()
                                            ->select('cab_code', 'cab_desc')
                                            ->whereIn('cab_code', $allowedAreas)
                                            ->orderBy('cab_desc')
                                            ->get()
                                            ->mapWithKeys(fn($item) => [
                                                $item->cab_code => $item->cab_code . ' - ' . $item->cab_desc
                                            ])
                                            ->toArray();
                                    } catch (\Throwable $e) {
                                        return config('warehouse.area_options', []);
                                    }
                                })
                                ->required()
                                ->native(false)
                                ->searchable()
                                ->helperText('Area yang akan digunakan untuk SO yang dipilih'),
                        ])
                        ->action(function (\Illuminate\Support\Collection $records, array $data) {
                            $forcedAreaCode = $data['rec_areacode'] ?? null;
                            
                            // Filter only valid records
                            $validRecords = $records->filter(function ($record) {
                                return $record->is_sku_valid && $record->upload_status !== 'sent';
                            });
                            
                            if ($validRecords->isEmpty()) {
                                \Filament\Notifications\Notification::make()
                                    ->title('⚠️ Tidak ada SO valid')
                                    ->body('Pastikan SO sudah divalidasi dan belum dikirim.')
                                    ->warning()
                                    ->send();
                                return;
                            }
                            
                            // Notifikasi mulai proses
                            \Filament\Notifications\Notification::make()
                                ->title('🔄 Memproses...')
                                ->body("Mengirim {$validRecords->count()} record ke RCM...")
                                ->info()
                                ->send();
                            
                            /** @var \App\Services\SoSyncService $service */
                            $service = app(\App\Services\SoSyncService::class);
                            $result = $service->syncMultiple($validRecords->pluck('id')->toArray(), $forcedAreaCode);
                            
                            // Notifikasi hasil detail
                            $successCount = $result['success'] ?? 0;
                            $failedCount = $result['failed'] ?? 0;
                            $headsCreated = $result['heads_created'] ?? 0;
                            $detailsCreated = $result['details_created'] ?? 0;
                            $productsCreated = $result['products_created'] ?? 0;
                            
                            if ($failedCount > 0 && !empty($result['errors'])) {
                                $errorList = collect($result['errors'])->take(3)->map(fn($e) => "• {$e['so_number']}: {$e['error']}")->implode("\n");
                                \Filament\Notifications\Notification::make()
                                    ->title('❌ Beberapa SO Gagal')
                                    ->body("Gagal: {$failedCount}\n\n{$errorList}")
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            }
                            
                            if ($successCount > 0) {
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Kirim ke RCM Berhasil')
                                    ->body("HEAD: {$headsCreated} | DETAIL: {$detailsCreated} | PRODUCT: {$productsCreated}\n\nTotal Records Sukses: {$successCount}")
                                    ->success()
                                    ->send();
                            }
                        }),
                    
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
