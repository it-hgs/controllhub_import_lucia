<?php

namespace App\Filament\Resources\SalesOrderDS\Tables;

use App\Filament\Imports\VendorSalesOrderDImporter;
use App\Models\VendorSalesOrderD;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ImportAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class SalesOrderDSTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('5s')
            ->defaultPaginationPageOption(100)
            ->paginated([10, 25, 50, 100])
            ->modifyQueryUsing(fn ($query) => $query
                ->whereHas('header', fn ($q) => $q->where('user_id', Auth::id())
                    ->where('invoice_status', 'PENDING')
                    ->whereDoesntHave('invoiceStaging'))
                ->with('header')
                ->orderBy('id', 'desc'))
            ->columns([
                TextColumn::make('sales_order_number')
                    ->label('SO Number')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('line_number')
                    ->label('Line')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('stock_keeping_unit')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->color(fn ($record) => $record->is_sku_valid === false ? 'danger' : null)
                    ->tooltip(fn ($record) => $record->is_sku_valid === false ? 'SKU tidak valid' : null),

                TextColumn::make('unit_quantity')
                    ->label('Qty')
                    ->numeric(0)
                    ->sortable()
                    ->summarize(Sum::make()->numeric(0)),

                TextColumn::make('unit')
                    ->label('Unit')
                    ->badge(),

                TextColumn::make('unit_price')
                    ->label('Harga')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('gross_value')
                    ->label('Gross')
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('ppn_value')
                    ->label('PPN (11%)')
                    ->state(function ($record) {
                        $breakdown = $record->calculateDiscountBreakdown();
                        return $breakdown['ppn_value'];
                    })
                    ->money('IDR')
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('subtotal_after_discount')
                    ->label('Subtotal (stlh disc)')
                    ->state(function ($record) {
                        $breakdown = $record->calculateDiscountBreakdown();
                        return $breakdown['subtotal_after_discount'];
                    })
                    ->money('IDR')
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('discount_value')
                    ->label('Diskon')
                    ->badge()
                    ->state(function ($record) {
                        $breakdown = $record->calculateDiscountBreakdown();
                        return $breakdown['discount_value'];
                    })
                    ->money('IDR')
                    ->color('warning')
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('discount_percentage')
                    ->label('Diskon %')
                    ->badge()
                    ->state(function ($record) {
                        $breakdown = $record->calculateDiscountBreakdown();
                        return $breakdown['discount_percentage'];
                    })
                    ->numeric(2)
                    ->sortable()
                    ->suffix('%')
                    ->color('warning')
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('line_net_value')
                    ->label('Net Value')
                    ->money('IDR')
                    ->sortable()
                    ->summarize(Sum::make()->money('IDR')),

                IconColumn::make('is_sku_valid')
                    ->label('Valid')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                TextColumn::make('header.invoice_status')
                    ->label('Invoice')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'PENDING' => 'gray',
                        'GENERATED' => 'success',
                        'FAILED' => 'danger',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('is_sku_valid')
                    ->label('Status SKU')
                    ->options([
                        1 => 'Valid',
                        0 => 'Tidak Valid',
                    ]),

                SelectFilter::make('site_code')
                    ->label('Site')
                    ->options(fn () => VendorSalesOrderD::query()
                        ->whereHas('header', fn ($q) => $q->where('user_id', Auth::id()))
                        ->select('site_code')
                        ->distinct()
                        ->pluck('site_code', 'site_code')
                        ->toArray()),
            ])
            ->headerActions([
                ImportAction::make('importDetail')
                    ->label('Import Detail CSV')
                    ->importer(VendorSalesOrderDImporter::class)
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->before(function (ImportAction $action, $data) {
                        $file = $data['file'] ?? null;
                        
                        if ($file && method_exists($file, 'getRealPath')) {
                            $filePath = $file->getRealPath();
                            
                            if (file_exists($filePath)) {
                                // Read first line (header)
                                $handle = fopen($filePath, 'r');
                                $headerLine = fgets($handle);
                                fclose($handle);
                                
                                if ($headerLine) {
                                    // 1. Check trailing commas
                                    $trimmed = rtrim($headerLine);
                                    $trailingCommas = strlen($headerLine) - strlen(rtrim($headerLine, ",\n\r"));
                                    
                                    if ($trailingCommas > 1) {
                                        Notification::make()
                                            ->title('❌ Format CSV Tidak Valid')
                                            ->body("File CSV memiliki {$trailingCommas} kolom kosong di akhir header. Maksimal 1 kolom kosong diperbolehkan.\n\nSolusi:\n1. Buka CSV di text editor (Notepad++)\n2. Hapus koma ekstra di akhir baris header\n3. Atau gunakan script clean-csv.php untuk membersihkan file")
                                            ->danger()
                                            ->persistent()
                                            ->duration(15000)
                                            ->send();
                                        
                                        $action->halt();
                                        return;
                                    }
                                    
                                    // 2. Validate header format against expected columns
                                    $headers = str_getcsv(trim($headerLine));
                                    $validation = VendorSalesOrderDImporter::validateCsvHeaders($headers);
                                    
                                    if (!$validation['valid']) {
                                        $formatInfo = VendorSalesOrderDImporter::getFormatInfo();
                                        $errorDetails = implode("\n", $validation['errors']);
                                        $expectedCols = implode(', ', array_slice($validation['expected_columns'], 0, 5)) . '...';
                                        $receivedCols = implode(', ', array_slice($validation['received_columns'], 0, 5)) . '...';
                                        
                                        Notification::make()
                                            ->title('⚠️ Format CSV Berubah - Import Dibatalkan')
                                            ->body("Format CSV tidak sesuai dengan format standar.\n\n**Error:** {$errorDetails}\n\n**Expected:** {$expectedCols}\n**Received:** {$receivedCols}\n\n**Format:** {$formatInfo['name']} v{$formatInfo['version']}\n**Last verified:** {$formatInfo['last_verified']}\n\nHubungi developer jika format vendor berubah.")
                                            ->danger()
                                            ->persistent()
                                            ->duration(20000)
                                            ->send();
                                        
                                        $action->halt();
                                        return;
                                    }
                                    
                                    // 3. Show warnings if any
                                    if (!empty($validation['warnings'])) {
                                        Notification::make()
                                            ->title('⚠️ Format Warning')
                                            ->body(implode("\n", $validation['warnings']))
                                            ->warning()
                                            ->duration(10000)
                                            ->send();
                                    }
                                }
                            }
                        }
                    }),

                Action::make('calculateDiscount')
                    ->label('Hitung Diskon & PPN')
                    ->icon('heroicon-o-calculator')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Hitung Diskon & PPN?')
                    ->modalDescription('Formula: Gross = unit_price × qty → Subtotal = line_net_value ÷ 1.11 → Diskon = Gross - Subtotal → Diskon% = (Diskon ÷ Gross) × 100. Diskon dipotong SEBELUM PPN 11%.')
                    ->action(function () {
                        $userId = Auth::id();
                        $details = VendorSalesOrderD::whereHas('header', fn ($q) => $q->where('user_id', $userId))->get();

                        if ($details->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada data detail')
                                ->warning()
                                ->send();
                            return;
                        }

                        $count = 0;
                        foreach ($details as $detail) {
                            $detail->updateCalculatedDiscount();
                            $count++;
                        }

                        Notification::make()
                            ->title("✅ {$count} detail berhasil dihitung")
                            ->body('Discount percentage telah diupdate.')
                            ->success()
                            ->duration(5000)
                            ->send();
                    }),

                Action::make('deleteAll')
                    ->label('Hapus Semua')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Hapus Semua Detail?')
                    ->modalDescription('Ini akan menghapus semua detail items milik Anda.')
                    ->action(function () {
                        $userId = Auth::id();
                        $count = VendorSalesOrderD::whereHas('header', fn ($q) => $q->where('user_id', $userId))->count();
                        
                        VendorSalesOrderD::whereHas('header', fn ($q) => $q->where('user_id', $userId))->delete();

                        Notification::make()
                            ->title("{$count} detail dihapus")
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
