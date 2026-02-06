<?php

namespace App\Filament\Resources\SoInvoices\Tables;

use Filament\Actions\ViewAction;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use App\Services\SoInvoiceRcmSyncService;
use App\Jobs\SyncInvoiceToRcmJob;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\Summarizers\Sum;
use App\Models\SoInvoiceD;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class SoInvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice Number')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold')
                    ->icon('heroicon-o-document-text'),
                    
                TextColumn::make('order_code_h')
                    ->label('Order Code')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                    
                TextColumn::make('so_number')
                    ->label('SO Number')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                    
                TextColumn::make('retailer_code')
                    ->label('Retailer')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => $record->business_name),
                    
                TextColumn::make('rec_areacode')
                    ->label('Area')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                    
                TextColumn::make('invoice_status')
                    ->label('Invoice Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'NOT_GENERATED' => 'gray',
                        'GENERATED' => 'success',
                        'SENT' => 'info',
                        'FAILED' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                    
                TextColumn::make('approval_status')
                    ->label('Approval')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'PENDING' => 'warning',
                        'APPROVED' => 'success',
                        'REJECTED' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                    
                TextColumn::make('sync_status')
                    ->label('Sync Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'NOT_SYNCED' => 'gray',
                        'SYNCED' => 'success',
                        'FAILED' => 'danger',
                        default => 'gray',
                    })
                    ->sortable()
                    ->toggleable(),
                    
                TextColumn::make('grand_total')
                    ->label('Grand Total')
                    ->money('IDR')
                    ->sortable()
                    ->summarize([
                        \Filament\Tables\Columns\Summarizers\Sum::make()
                            ->money('IDR')
                            ->label('Total'),
                    ]),
                    
                TextColumn::make('total_items')
                    ->label('Items')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                    
                TextColumn::make('total_quantity')
                    ->label('Qty')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                    
                TextColumn::make('invoice_date')
                    ->label('Invoice Date')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(),
                    
                TextColumn::make('so_date')
                    ->label('SO Date')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('approver.name')
                    ->label('Approved By')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('approved_at')
                    ->label('Approved At')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('synced_at')
                    ->label('Synced At')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('invoice_status')
                    ->label('Invoice Status')
                    ->options([
                        'NOT_GENERATED' => 'Not Generated',
                        'GENERATED' => 'Generated',
                        'SENT' => 'Sent',
                        'FAILED' => 'Failed',
                    ])
                    ->multiple(),
                    
                SelectFilter::make('approval_status')
                    ->label('Approval Status')
                    ->options([
                        'PENDING' => 'Pending',
                        'APPROVED' => 'Approved',
                        'REJECTED' => 'Rejected',
                    ])
                    ->multiple(),
                    
                SelectFilter::make('sync_status')
                    ->label('Sync Status')
                    ->options([
                        'NOT_SYNCED' => 'Not Synced',
                        'SYNCED' => 'Synced',
                        'FAILED' => 'Failed',
                    ])
                    ->multiple(),
                    
                SelectFilter::make('rec_areacode')
                    ->label('Area')
                    ->relationship('header', 'rec_areacode')
                    ->searchable()
                    ->multiple(),
                    
                Filter::make('created_at')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('created_from')
                            ->label('Created From'),
                        \Filament\Forms\Components\DatePicker::make('created_until')
                            ->label('Created Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->headerActions([
                Action::make('sendAllApproved')
                    ->label('Kirim Semua ke RCM')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Semua Invoice ke RCM')
                    ->modalDescription(function () {
                        $approvedInvoices = \App\Models\SoInvoiceH::where('approval_status', 'APPROVED')
                            ->where('sync_status', 'NOT_SYNCED')
                            ->get();
                        $areaGroups = $approvedInvoices->groupBy('rec_areacode');
                        $areaList = $areaGroups->map(fn($invoices, $area) => "<li><strong>{$area}</strong>: {$invoices->count()} invoice</li>")->join('');
                        
                        return new \Illuminate\Support\HtmlString("
                            <div class='space-y-2'>
                                <p class='text-sm'>Total <strong>{$approvedInvoices->count()} invoice APPROVED</strong> akan dikirim ke RCM:</p>
                                <div class='bg-gray-50 dark:bg-gray-800 p-3 rounded-lg'>
                                    <ul class='space-y-1 text-sm'>{$areaList}</ul>
                                </div>
                                <p class='text-sm text-warning-600 dark:text-warning-400'>⚠️ Pastikan area code sudah sesuai!</p>
                            </div>
                        ");
                    })
                    ->modalSubmitActionLabel('Ya, Kirim Sekarang')
                    ->action(function () {
                        $approvedInvoices = \App\Models\SoInvoiceH::where('approval_status', 'APPROVED')
                            ->where('sync_status', 'NOT_SYNCED')
                            ->get();

                        if ($approvedInvoices->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada invoice untuk dikirim')
                                ->body('Tidak ada invoice yang APPROVED dan belum SYNCED.')
                                ->warning()
                                ->send();
                            return;
                        }

                        // Validasi semua invoice punya area code
                        $invalidInvoices = $approvedInvoices->filter(fn($inv) => empty($inv->rec_areacode));
                        if ($invalidInvoices->isNotEmpty()) {
                            Notification::make()
                                ->danger()
                                ->title('Validasi Gagal')
                                ->body("Ada {$invalidInvoices->count()} invoice tanpa area code!")
                                ->send();
                            return;
                        }

                        $syncService = app(SoInvoiceRcmSyncService::class);
                        $result = $syncService->syncBatch($approvedInvoices);

                        // Build detailed result
                        $successMsg = "{$result['success']} dari {$result['total']} invoice berhasil di-sync";
                        $detailedErrors = [];
                        
                        // Show validation errors if any
                        if ($result['failed'] > 0 && isset($result['results'])) {
                            foreach ($result['results'] as $invoiceResult) {
                                if (!$invoiceResult['success'] && isset($invoiceResult['validation'])) {
                                    $errors = $invoiceResult['validation']['errors'] ?? [];
                                    if (!empty($errors)) {
                                        $invoiceNum = $invoiceResult['invoice_number'] ?? 'Unknown';
                                        $detailedErrors[] = "<strong>{$invoiceNum}:</strong> " . implode(", ", array_slice($errors, 0, 2));
                                    }
                                }
                            }
                        }

                        if ($result['success'] > 0) {
                            Notification::make()
                                ->success()
                                ->title('Kirim Semua Selesai')
                                ->body(new \Illuminate\Support\HtmlString(
                                    $successMsg . ($result['failed'] > 0 ? "<br><br><strong>Gagal: {$result['failed']}</strong><br>" . implode("<br>", array_slice($detailedErrors, 0, 3)) : '')
                                ))
                                ->duration($result['failed'] > 0 ? 10000 : 5000)
                                ->send();
                        } else {
                            Notification::make()
                                ->danger()
                                ->title('Sync Gagal')
                                ->body(new \Illuminate\Support\HtmlString(
                                    "Semua {$result['total']} invoice gagal di-sync.<br><br>" . implode("<br>", array_slice($detailedErrors, 0, 5))
                                ))
                                ->persistent()
                                ->send();
                        }
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                
                // Approve Action
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => $record->approval_status === 'PENDING')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Invoice')
                    ->modalDescription(fn ($record) => new \Illuminate\Support\HtmlString("
                        <div class='space-y-2'>
                            <p class='text-sm'>Approve invoice <strong>{$record->invoice_number}</strong>?</p>
                            <div class='bg-gray-50 dark:bg-gray-800 p-3 rounded-lg space-y-1 text-sm'>
                                <p><strong>Retailer:</strong> {$record->retailer_code} - {$record->retailer_name}</p>
                                <p><strong>Area:</strong> {$record->rec_areacode}</p>
                                <p><strong>Total:</strong> Rp " . number_format($record->grand_total, 0, ',', '.') . "</p>
                            </div>
                        </div>
                    "))
                    ->modalSubmitActionLabel('Ya, Approve')
                    ->action(function ($record) {
                        $record->update([
                            'approval_status' => 'APPROVED',
                            'approved_by' => \Illuminate\Support\Facades\Auth::id(),
                            'approved_at' => now(),
                        ]);
                        
                        Notification::make()
                            ->success()
                            ->title('Invoice Approved')
                            ->body("Invoice {$record->invoice_number} telah diapprove dan siap dikirim ke RCM.")
                            ->send();
                    }),
                
                // Reject Action
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => $record->approval_status === 'PENDING')
                    ->requiresConfirmation()
                    ->modalHeading('Reject Invoice')
                    ->modalDescription(fn ($record) => "Reject invoice {$record->invoice_number}?")
                    ->form([
                        \Filament\Forms\Components\Textarea::make('rejection_reason')
                            ->label('Alasan Reject')
                            ->required()
                            ->rows(3)
                            ->placeholder('Masukkan alasan rejection...'),
                    ])
                    ->modalSubmitActionLabel('Ya, Reject')
                    ->action(function ($record, array $data) {
                        $record->update([
                            'approval_status' => 'REJECTED',
                            'approved_by' => \Illuminate\Support\Facades\Auth::id(),
                            'approved_at' => now(),
                            'rejection_reason' => $data['rejection_reason'],
                        ]);
                        
                        Notification::make()
                            ->warning()
                            ->title('Invoice Rejected')
                            ->body("Invoice {$record->invoice_number} telah direject.")
                            ->send();
                    }),
                
                Action::make('sendOne')
                    ->label('Kirim')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn ($record) => 
                        $record->approval_status === 'APPROVED' && 
                        $record->sync_status !== 'SYNCED'
                    )
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Invoice ke RCM')
                    ->modalDescription(fn ($record) => new \Illuminate\Support\HtmlString("
                        <div class='space-y-2'>
                            <p class='text-sm font-semibold'>Pastikan data berikut sudah benar:</p>
                            <div class='bg-gray-50 dark:bg-gray-800 p-3 rounded-lg space-y-1'>
                                <p><span class='font-medium'>Invoice:</span> {$record->invoice_number}</p>
                                <p><span class='font-medium'>Area:</span> {$record->rec_areacode} - {$record->area_desc}</p>
                                <p><span class='font-medium'>Retailer:</span> {$record->retailer_code} - {$record->retailer_name}</p>
                                <p><span class='font-medium'>Total:</span> Rp " . number_format($record->grand_total, 0, ',', '.') . "</p>
                            </div>
                            <p class='text-sm text-warning-600 dark:text-warning-400 font-medium'>⚠️ Invoice akan dikirim ke RCM area: <strong>{$record->rec_areacode}</strong></p>
                        </div>
                    "))
                    ->modalSubmitActionLabel('Ya, Kirim ke RCM')
                    ->modalCancelActionLabel('Batal')
                    ->action(function ($record) {
                        $syncService = app(SoInvoiceRcmSyncService::class);
                        $result = $syncService->syncInvoice($record);

                        if ($result['success']) {
                            $message = $result['message'];
                            
                            // Show warnings if any
                            if (isset($result['verification']['message'])) {
                                $message .= "\n\n" . $result['verification']['message'];
                            }
                            
                            Notification::make()
                                ->success()
                                ->title('Sync Berhasil')
                                ->body($message)
                                ->duration(8000)
                                ->send();
                        } else {
                            // Detailed validation error
                            $errorBody = $result['message'];
                            
                            // If validation details available
                            if (isset($result['validation'])) {
                                $errors = $result['validation']['errors'] ?? [];
                                $warnings = $result['validation']['warnings'] ?? [];
                                
                                if (!empty($errors) || !empty($warnings)) {
                                    $details = [];
                                    
                                    if (!empty($errors)) {
                                        $details[] = "<strong>Errors:</strong>";
                                        foreach ($errors as $error) {
                                            $details[] = "❌ " . $error;
                                        }
                                    }
                                    
                                    if (!empty($warnings)) {
                                        $details[] = "<strong>Warnings:</strong>";
                                        foreach ($warnings as $warning) {
                                            $details[] = "⚠️ " . $warning;
                                        }
                                    }
                                    
                                    $errorBody = implode("<br>", $details);
                                }
                            }
                            
                            Notification::make()
                                ->danger()
                                ->title('Sync Gagal - Validasi Error')
                                ->body(new \Illuminate\Support\HtmlString($errorBody))
                                ->persistent() // Stay until dismissed
                                ->send();
                        }
                    }),

                Action::make('view_rcm')
                    ->label('Lihat RCM Ref')
                    ->icon('heroicon-o-link')
                    ->color('info')
                    ->visible(fn ($record) => $record->sync_status === 'SYNCED' && !empty($record->external_reference))
                    ->modalHeading('Referensi RCM')
                    ->modalContent(fn ($record) => view('filament.modals.invoice-rcm-reference', [
                        'invoice' => $record,
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    // Export Action - Custom untuk export detail dari header yang di-select
                    BulkAction::make('exportSelected')
                        ->label('Export Terpilih')
                        ->color('primary')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->requiresConfirmation()
                        ->modalHeading('Export SO Invoice')
                        ->modalDescription(fn (Collection $records) => new \Illuminate\Support\HtmlString(
                            "Export <strong>{$records->count()}</strong> invoice terpilih dengan total <strong>" . 
                            SoInvoiceD::whereIn('so_invoice_h_id', $records->pluck('id'))->count() . 
                            "</strong> detail items?<br><br>" .
                            "<small>Format export sama dengan format import SO Head.</small>"
                        ))
                        ->modalSubmitActionLabel('Export ke Excel')
                        ->action(function (Collection $records) {
                            $invoiceIds = $records->pluck('id')->toArray();
                            
                            // Ambil semua detail dari invoice yang di-select
                            $details = SoInvoiceD::with('header')
                                ->whereIn('so_invoice_h_id', $invoiceIds)
                                ->orderBy('so_invoice_h_id')
                                ->orderBy('line_number')
                                ->get();
                            
                            if ($details->isEmpty()) {
                                Notification::make()
                                    ->warning()
                                    ->title('Tidak Ada Data')
                                    ->body('Tidak ada detail item untuk di-export.')
                                    ->send();
                                return;
                            }
                            
                            // Generate filename
                            $filename = 'so_invoice_export_' . now()->format('Y-m-d_His') . '.csv';
                            
                            // Create CSV content
                            $headers = [
                                'so_date', 'so_number', 'retailer_code', 'business_name',
                                'cat1', 'cat2', 'route', 'name', 'sr_code', 'sr_name',
                                'product_business_group', 'principal_stock_keeping_unit', 'description',
                                'order_quantity', 'order_amt', 'confirmed_quantity', 'confirmed_amt',
                                'picked_quantity', 'picked_amt', 'packed_quantity', 'packed_amt',
                                'delivered_quantity', 'invoice_amt', 'sales_before_tax_amt', 'tax_amt',
                                'category', 'invoice_discount', 'so_status'
                            ];
                            
                            $csvData = [];
                            $csvData[] = $headers;
                            
                            foreach ($details as $detail) {
                                $header = $detail->header;
                                $csvData[] = [
                                    $header->so_date ? \Carbon\Carbon::parse($header->so_date)->format('d/m/Y') : '',
                                    $header->so_number ?? '',
                                    $header->retailer_code ?? '',
                                    $header->business_name ?? '',
                                    $header->cat1 ?? '',
                                    $header->cat2 ?? '',
                                    $header->route ?? '',
                                    $header->name ?? '',
                                    $header->sr_code ?? '',
                                    $header->sr_name ?? '',
                                    $detail->product_business_group ?? '',
                                    $detail->principal_stock_keeping_unit ?? $detail->sku ?? '',
                                    $detail->description ?? '',
                                    // Gunakan nilai ASLI dari CSV (NULL jadi kosong, bukan 0)
                                    $detail->order_quantity ?? '',
                                    $detail->order_amt ?? '',
                                    $detail->confirmed_quantity ?? '',
                                    $detail->confirmed_amt ?? '',
                                    $detail->picked_quantity ?? '',
                                    $detail->picked_amt ?? '',
                                    $detail->packed_quantity ?? '',
                                    $detail->packed_amt ?? '',
                                    $detail->delivered_quantity ?? '',
                                    $detail->invoice_amt ?? '',
                                    $detail->sales_before_tax_amt ?? '',
                                    $detail->tax_amt ?? '',
                                    $detail->category ?? $header->category ?? '',
                                    $detail->invoice_discount ?? 0,
                                    $header->so_status ?? '',
                                ];
                            }
                            
                            // Save to storage
                            $csvContent = '';
                            foreach ($csvData as $row) {
                                $csvContent .= implode(',', array_map(function($val) {
                                    // Escape values with commas or quotes
                                    if (str_contains($val, ',') || str_contains($val, '"') || str_contains($val, "\n")) {
                                        return '"' . str_replace('"', '""', $val) . '"';
                                    }
                                    return $val;
                                }, $row)) . "\n";
                            }
                            
                            $path = 'exports/' . $filename;
                            Storage::disk('public')->put($path, $csvContent);
                            
                            Notification::make()
                                ->success()
                                ->title('Export Berhasil')
                                ->body(new \Illuminate\Support\HtmlString(
                                    "Berhasil export {$details->count()} item.<br>" .
                                    "<a href='" . asset('storage/' . $path) . "' target='_blank' class='underline'>Download File</a>"
                                ))
                                ->persistent()
                                ->send();
                        }),
                    
                    DeleteBulkAction::make(),
                    
                    // Bulk Approve
                    BulkAction::make('approveSelected')
                        ->label('Approve Terpilih')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Approve Invoice Terpilih')
                        ->modalDescription(fn (Collection $records) => "Approve {$records->count()} invoice terpilih?")
                        ->modalSubmitActionLabel('Ya, Approve')
                        ->action(function (Collection $records) {
                            $pendingInvoices = $records->filter(fn($r) => $r->approval_status === 'PENDING');
                            
                            if ($pendingInvoices->isEmpty()) {
                                Notification::make()
                                    ->warning()
                                    ->title('Tidak Ada Invoice Pending')
                                    ->body('Semua invoice terpilih sudah diproses.')
                                    ->send();
                                return;
                            }
                            
                            $pendingInvoices->each(function ($invoice) {
                                $invoice->update([
                                    'approval_status' => 'APPROVED',
                                    'approved_by' => \Illuminate\Support\Facades\Auth::id(),
                                    'approved_at' => now(),
                                ]);
                            });
                            
                            Notification::make()
                                ->success()
                                ->title('Approve Berhasil')
                                ->body("{$pendingInvoices->count()} invoice telah diapprove.")
                                ->send();
                        }),
                    
                    // Bulk Reject
                    BulkAction::make('rejectSelected')
                        ->label('Reject Terpilih')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Reject Invoice Terpilih')
                        ->modalDescription(fn (Collection $records) => "Reject {$records->count()} invoice terpilih?")
                        ->form([
                            \Filament\Forms\Components\Textarea::make('rejection_reason')
                                ->label('Alasan Reject')
                                ->required()
                                ->rows(3)
                                ->placeholder('Masukkan alasan rejection...'),
                        ])
                        ->modalSubmitActionLabel('Ya, Reject')
                        ->action(function (Collection $records, array $data) {
                            $pendingInvoices = $records->filter(fn($r) => $r->approval_status === 'PENDING');
                            
                            if ($pendingInvoices->isEmpty()) {
                                Notification::make()
                                    ->warning()
                                    ->title('Tidak Ada Invoice Pending')
                                    ->body('Semua invoice terpilih sudah diproses.')
                                    ->send();
                                return;
                            }
                            
                            $pendingInvoices->each(function ($invoice) use ($data) {
                                $invoice->update([
                                    'approval_status' => 'REJECTED',
                                    'approved_by' => \Illuminate\Support\Facades\Auth::id(),
                                    'approved_at' => now(),
                                    'rejection_reason' => $data['rejection_reason'],
                                ]);
                            });
                            
                            Notification::make()
                                ->warning()
                                ->title('Reject Berhasil')
                                ->body("{$pendingInvoices->count()} invoice telah direject.")
                                ->send();
                        }),
                    
                    BulkAction::make('sendSelected')
                        ->label('Kirim Terpilih ke RCM')
                        ->icon('heroicon-o-paper-airplane')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Kirim Invoice Terpilih ke RCM')
                        ->modalDescription(function (Collection $records) {
                            $approvedOnly = $records->filter(fn($r) => $r->approval_status === 'APPROVED');
                            $areaGroups = $approvedOnly->groupBy('rec_areacode');
                            $areaList = $areaGroups->map(fn($invoices, $area) => "<li><strong>{$area}</strong>: {$invoices->count()} invoice</li>")->join('');
                            
                            return new \Illuminate\Support\HtmlString("
                                <div class='space-y-2'>
                                    <p class='text-sm'>Total <strong>{$approvedOnly->count()} invoice APPROVED</strong> akan dikirim ke area:</p>
                                    <div class='bg-gray-50 dark:bg-gray-800 p-3 rounded-lg'>
                                        <ul class='space-y-1 text-sm'>{$areaList}</ul>
                                    </div>
                                    <p class='text-sm text-warning-600 dark:text-warning-400'>⚠️ Pastikan area code sudah sesuai!</p>
                                </div>
                            ");
                        })
                        ->modalSubmitActionLabel('Ya, Kirim Sekarang')
                        ->action(function (Collection $records) {
                            // Filter hanya invoice yang APPROVED
                            $approvedInvoices = $records->filter(fn($r) => 
                                $r->approval_status === 'APPROVED' && 
                                $r->sync_status !== 'SYNCED'
                            );
                            
                            if ($approvedInvoices->isEmpty()) {
                                Notification::make()
                                    ->warning()
                                    ->title('Tidak Ada Invoice Approved')
                                    ->body('Tidak ada invoice yang APPROVED dan belum SYNCED untuk dikirim.')
                                    ->send();
                                return;
                            }
                            
                            // Validasi semua invoice punya area code
                            $invalidInvoices = $approvedInvoices->filter(fn($inv) => empty($inv->rec_areacode));
                            if ($invalidInvoices->isNotEmpty()) {
                                Notification::make()
                                    ->danger()
                                    ->title('Validasi Gagal')
                                    ->body("Ada {$invalidInvoices->count()} invoice tanpa area code!")
                                    ->send();
                                return;
                            }
                            
                            $syncService = app(SoInvoiceRcmSyncService::class);
                            $result = $syncService->syncBatch($approvedInvoices);

                            // Build detailed result message
                            $successMsg = "{$result['success']} dari {$result['total']} invoice berhasil di-sync";
                            $detailedErrors = [];
                            
                            // Show validation errors if any
                            if ($result['failed'] > 0 && isset($result['results'])) {
                                foreach ($result['results'] as $invoiceResult) {
                                    if (!$invoiceResult['success'] && isset($invoiceResult['validation'])) {
                                        $errors = $invoiceResult['validation']['errors'] ?? [];
                                        if (!empty($errors)) {
                                            $invoiceNum = $invoiceResult['invoice_number'] ?? 'Unknown';
                                            $detailedErrors[] = "<strong>{$invoiceNum}:</strong> " . implode(", ", array_slice($errors, 0, 2));
                                        }
                                    }
                                }
                            }

                            if ($result['success'] > 0) {
                                Notification::make()
                                    ->success()
                                    ->title('Kirim Terpilih Selesai')
                                    ->body(new \Illuminate\Support\HtmlString(
                                        $successMsg . ($result['failed'] > 0 ? "<br><br><strong>Gagal: {$result['failed']}</strong><br>" . implode("<br>", array_slice($detailedErrors, 0, 3)) : '')
                                    ))
                                    ->duration($result['failed'] > 0 ? 10000 : 5000)
                                    ->send();
                            } else {
                                Notification::make()
                                    ->danger()
                                    ->title('Sync Gagal')
                                    ->body(new \Illuminate\Support\HtmlString(
                                        "Semua {$result['total']} invoice gagal di-sync.<br><br>" . implode("<br>", array_slice($detailedErrors, 0, 5))
                                    ))
                                    ->persistent()
                                    ->send();
                            }
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->striped()
            ->persistFiltersInSession()
            ->persistSortInSession()
            ->persistColumnSearchesInSession();
    }
}