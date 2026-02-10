<?php

namespace App\Filament\Resources\InvoiceReadyHS\Tables;

use App\Models\InvoiceReadyH;
use App\Services\InvoiceReadyRcmSyncService;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class InvoiceReadyHSTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(fn () => InvoiceReadyH::query())
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice Number')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),

                TextColumn::make('vendor_so_code')
                    ->label('Vendor SO')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => $record->vendor_so_number),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'ready' => 'warning',
                        'sent' => 'success',
                        'error' => 'danger',
                    })
                    ->sortable(),

                TextColumn::make('retailer_code')
                    ->label('Retailer')
                    ->searchable()
                    ->description(fn ($record) => $record->business_name)
                    ->wrap(),

                TextColumn::make('invoice_date')
                    ->label('Invoice Date')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('gross_value')
                    ->label('Gross')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('discount_value')
                    ->label('Discount')
                    ->money('IDR')
                    ->sortable()
                    ->color('warning'),

                TextColumn::make('net_value')
                    ->label('Net Value')
                    ->money('IDR')
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('line_count')
                    ->label('Items')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('approval_status')
                    ->label('Approval')
                    ->badge()
                    ->getStateUsing(function ($record) {
                        if ($record->status === 'sent') {
                            return 'Sent';
                        }
                        if ($record->approved_for_sending) {
                            return 'Approved';
                        }
                        return 'Pending';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Sent' => 'success',
                        'Approved' => 'info',
                        'Pending' => 'gray',
                        default => 'gray',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        'Sent' => 'heroicon-o-paper-airplane',
                        'Approved' => 'heroicon-o-lock-closed',
                        'Pending' => 'heroicon-o-clock',
                        default => 'heroicon-o-clock',
                    }),

                TextColumn::make('payment_method')
                    ->label('Payment')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        '0' => 'CASH',
                        '1' => 'CREDIT',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        '0' => 'success',
                        '1' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('sent_at')
                    ->label('Sent At')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->placeholder('Not sent')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'ready' => 'Ready',
                        'sent' => 'Sent',
                        'error' => 'Error',
                    ])
                    ->multiple(),
            ])
            ->recordActions([
                ViewAction::make(),

                Action::make('approve_for_sending')
                    ->label('Approve & Lock')
                    ->icon('heroicon-o-lock-closed')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => !$record->approved_for_sending && $record->status !== 'sent')
                    ->action(function ($record) {
                        try {
                            $record->update([
                                'approved_for_sending' => true,
                                'approved_at' => now(),
                                'approved_by' => auth()->user()->name ?? 'SYSTEM',
                            ]);

                            Notification::make()
                                ->success()
                                ->title('Approved!')
                                ->body("Invoice {$record->vendor_so_code} berhasil di-approve dan siap dikirim.")
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title('Approve Gagal!')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),

                Action::make('send_to_rcm')
                    ->label('Send to RCM')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Kirim ke RCM')
                    ->modalDescription('Invoice akan dikirim ke SQL Server RCM (h_import, d_import, draft_main). Lanjutkan?')
                    ->hidden(fn ($record) => $record->status === 'sent' || !$record->approved_for_sending)
                    ->action(function ($record) {
                        try {
                            $service = new InvoiceReadyRcmSyncService();
                            $service->sendToRcm($record);

                            Notification::make()
                                ->success()
                                ->title('Invoice Sent!')
                                ->body("Invoice {$record->vendor_so_code} berhasil dikirim ke RCM")
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title('Error!')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),
            ])
            ->headerActions([
                // Lock All - tanpa perlu select
                Action::make('lock_all')
                    ->label('🔒 Lock All Pending')
                    ->icon('heroicon-o-lock-closed')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Lock Semua Invoice Pending')
                    ->modalDescription('Semua invoice yang belum di-lock akan di-approve dan dikunci. Lanjutkan?')
                    ->action(function () {
                        $pending = InvoiceReadyH::where('approved_for_sending', false)
                            ->where('status', '!=', 'sent')
                            ->get();

                        if ($pending->isEmpty()) {
                            Notification::make()
                                ->info()
                                ->title('Tidak ada invoice pending')
                                ->body('Semua invoice sudah di-lock atau sudah terkirim.')
                                ->send();
                            return;
                        }

                        $success = 0;
                        $failed = 0;
                        $userName = auth()->user()->name ?? 'SYSTEM';

                        foreach ($pending as $record) {
                            try {
                                $record->update([
                                    'approved_for_sending' => true,
                                    'approved_at' => now(),
                                    'approved_by' => $userName,
                                ]);
                                $success++;
                            } catch (\Exception $e) {
                                $failed++;
                            }
                        }

                        Notification::make()
                            ->success()
                            ->title('Lock All Selesai')
                            ->body("Berhasil lock: {$success} invoice" . ($failed > 0 ? ", Gagal: {$failed}" : ""))
                            ->send();
                    }),

                // Send All Locked - tanpa perlu select
                Action::make('send_all_locked')
                    ->label('🚀 Send All Locked')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Semua Invoice yang Sudah Di-Lock')
                    ->modalDescription('Semua invoice yang sudah di-approve/lock akan dikirim ke RCM. Lanjutkan?')
                    ->action(function () {
                        $locked = InvoiceReadyH::where('approved_for_sending', true)
                            ->where('status', '!=', 'sent')
                            ->get();

                        if ($locked->isEmpty()) {
                            Notification::make()
                                ->info()
                                ->title('Tidak ada invoice siap kirim')
                                ->body('Lock invoice terlebih dahulu sebelum mengirim.')
                                ->send();
                            return;
                        }

                        $service = new InvoiceReadyRcmSyncService();
                        $ids = $locked->pluck('id')->toArray();
                        $result = $service->sendBatchToRcm($ids);

                        if ($result['success'] > 0) {
                            Notification::make()
                                ->success()
                                ->title('Send All Selesai!')
                                ->body("{$result['success']} invoice berhasil dikirim ke RCM")
                                ->send();
                        }

                        if ($result['failed'] > 0) {
                            Notification::make()
                                ->warning()
                                ->title('Sebagian Gagal')
                                ->body("{$result['failed']} invoice gagal: " . implode(', ', array_slice($result['errors'], 0, 3)))
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // Step 1: Lock Selected
                    BulkAction::make('lock_selected')
                        ->label('Step 1: Lock Selected')
                        ->icon('heroicon-o-lock-closed')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Lock Invoice Terpilih')
                        ->modalDescription('Invoice yang dipilih akan di-approve dan dikunci. Setelah di-lock, bisa dilanjutkan ke Step 2: Send.')
                        ->action(function ($records) {
                            $success = 0;
                            $skipped = 0;
                            $failed = 0;
                            $userName = auth()->user()->name ?? 'SYSTEM';

                            foreach ($records as $record) {
                                try {
                                    if ($record->approved_for_sending || $record->status === 'sent') {
                                        $skipped++;
                                        continue;
                                    }
                                    $record->update([
                                        'approved_for_sending' => true,
                                        'approved_at' => now(),
                                        'approved_by' => $userName,
                                    ]);
                                    $success++;
                                } catch (\Exception $e) {
                                    $failed++;
                                }
                            }

                            Notification::make()
                                ->success()
                                ->title('Step 1: Lock Selesai')
                                ->body("✅ Locked: {$success}, ⏭️ Skipped: {$skipped}, ❌ Failed: {$failed}\n\nLanjutkan ke Step 2: Send Selected to RCM")
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    // Step 2: Send Selected (hanya yang sudah locked)
                    BulkAction::make('send_selected_to_rcm')
                        ->label('Step 2: Send Selected to RCM')
                        ->icon('heroicon-o-paper-airplane')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Kirim Invoice Terpilih ke RCM')
                        ->modalDescription('Hanya invoice yang sudah di-lock yang akan dikirim. Invoice yang belum di-lock akan di-skip.')
                        ->action(function ($records) {
                            // Filter hanya yang sudah locked
                            $lockedRecords = $records->filter(fn ($r) => $r->approved_for_sending && $r->status !== 'sent');
                            $skippedCount = $records->count() - $lockedRecords->count();

                            if ($lockedRecords->isEmpty()) {
                                Notification::make()
                                    ->warning()
                                    ->title('Tidak ada invoice siap kirim')
                                    ->body('Semua invoice yang dipilih belum di-lock. Jalankan Step 1: Lock Selected terlebih dahulu.')
                                    ->send();
                                return;
                            }

                            $service = new InvoiceReadyRcmSyncService();
                            $ids = $lockedRecords->pluck('id')->toArray();
                            $result = $service->sendBatchToRcm($ids);

                            $message = "✅ Sent: {$result['success']}";
                            if ($skippedCount > 0) {
                                $message .= ", ⏭️ Skipped (not locked): {$skippedCount}";
                            }
                            if ($result['failed'] > 0) {
                                $message .= ", ❌ Failed: {$result['failed']}";
                            }

                            Notification::make()
                                ->success()
                                ->title('Step 2: Send Selesai!')
                                ->body($message)
                                ->send();

                            if ($result['failed'] > 0) {
                                Notification::make()
                                    ->warning()
                                    ->title('Detail Error')
                                    ->body(implode(', ', array_slice($result['errors'], 0, 5)))
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
