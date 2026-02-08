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
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve_selected_for_sending')
                        ->label('Approve & Lock Selected')
                        ->icon('heroicon-o-lock-closed')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $success = 0;
                            $skipped = 0;
                            $failed = 0;

                            foreach ($records as $record) {
                                try {
                                    if ($record->approved_for_sending || $record->status === 'sent') {
                                        $skipped++;
                                        continue;
                                    }
                                    $record->update([
                                        'approved_for_sending' => true,
                                        'approved_at' => now(),
                                        'approved_by' => auth()->user()->name ?? 'SYSTEM',
                                    ]);
                                    $success++;
                                } catch (\Exception $e) {
                                    $failed++;
                                }
                            }

                            Notification::make()
                                ->title('Approve selesai')
                                ->body("Berhasil: {$success}, Lewat: {$skipped}, Gagal: {$failed}")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('send_selected_to_rcm')
                        ->label('Send Selected to RCM')
                        ->icon('heroicon-o-paper-airplane')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $service = new InvoiceReadyRcmSyncService();
                            $ids = $records->pluck('id')->toArray();
                            $result = $service->sendBatchToRcm($ids);

                            if ($result['success'] > 0) {
                                Notification::make()
                                    ->success()
                                    ->title('Batch Sent!')
                                    ->body("{$result['success']} SO berhasil dikirim ke RCM")
                                    ->send();
                            }

                            if ($result['failed'] > 0) {
                                Notification::make()
                                    ->warning()
                                    ->title('Partial Success')
                                    ->body("{$result['failed']} invoice gagal: " . implode(', ', $result['errors']))
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
