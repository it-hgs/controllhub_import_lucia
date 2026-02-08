<?php

namespace App\Filament\Resources\InvoiceStagingHS\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use App\Services\InvoiceRcmSyncService;
use App\Services\InvoiceReconciliationService;
use App\Services\InvoiceSyncService;
use App\Models\InvoiceCompareH;
use Illuminate\Support\Facades\DB;

class InvoiceStagingHSTable
{
    public static function configure(Table $table): Table
    {
        return $table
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
                
                TextColumn::make('compare_status')
                    ->label('Compare')
                    ->badge()
                    ->getStateUsing(function ($record) {
                        $compare = InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->first();
                        
                        if (!$compare) {
                            return 'Not Found';
                        }
                        
                        if (!$compare->is_matched) {
                            return 'Not Matched';
                        }
                        
                        if ($compare->has_discrepancy) {
                            return 'Discrepancy';
                        }
                        
                        return 'Matched';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Matched' => 'success',
                        'Discrepancy' => 'warning',
                        'Not Matched' => 'info',
                        'Not Found' => 'gray',
                        default => 'gray',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        'Matched' => 'heroicon-o-check-circle',
                        'Discrepancy' => 'heroicon-o-exclamation-triangle',
                        'Not Matched' => 'heroicon-o-question-mark-circle',
                        'Not Found' => 'heroicon-o-x-circle',
                        default => 'heroicon-o-x-circle',
                    })
                    ->sortable(),
                
                TextColumn::make('comparison_details')
                    ->label('Differences')
                    ->getStateUsing(function ($record) {
                        $compare = InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->first();
                        
                        if (!$compare || !$compare->has_discrepancy) {
                            return '-';
                        }
                        
                        return $compare->discrepancy_notes;
                    })
                    ->wrap()
                    ->color('warning')
                    ->tooltip(function ($record) {
                        $compare = InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->first();
                        
                        if (!$compare || !$compare->has_discrepancy) {
                            return null;
                        }
                        
                        return $compare->discrepancy_notes;
                    })
                    ->limit(50)
                    ->toggleable(),
                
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
                        if ($record->synced_with_compare) {
                            return 'Synced';
                        }
                        return 'Pending';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Sent' => 'success',
                        'Approved' => 'info',
                        'Synced' => 'warning',
                        'Pending' => 'gray',
                        default => 'gray',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        'Sent' => 'heroicon-o-paper-airplane',
                        'Approved' => 'heroicon-o-lock-closed',
                        'Synced' => 'heroicon-o-arrow-path',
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
                
                TextColumn::make('rec_areacode')
                    ->label('Area')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                TextColumn::make('created_by')
                    ->label('Created By')
                    ->toggleable(isToggledHiddenByDefault: true),
                
                TextColumn::make('created_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
                
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'ready' => 'Ready',
                        'sent' => 'Sent',
                        'error' => 'Error',
                    ])
                    ->multiple(),
                
                SelectFilter::make('payment_method')
                    ->label('Payment Method')
                    ->options([
                        '0' => 'CASH',
                        '1' => 'CREDIT',
                    ]),
                
                SelectFilter::make('compare_status')
                    ->label('Compare Status')
                    ->options([
                        'matched' => 'Matched',
                        'discrepancy' => 'Has Discrepancy',
                        'not_matched' => 'Not Matched Yet',
                        'not_found' => 'Not Found in Compare',
                    ])
                    ->query(function ($query, $state) {
                        if (!$state['value']) {
                            return $query;
                        }
                        
                        return $query->whereHas('vendorSalesOrder', function ($q) use ($state) {
                            $compareTable = (new InvoiceCompareH())->getTable();
                            
                            if ($state['value'] === 'not_found') {
                                $q->whereNotExists(function ($subQuery) use ($compareTable) {
                                    $subQuery->select(DB::raw(1))
                                        ->from($compareTable)
                                        ->whereColumn('vendor_sales_order_h.sales_order_number', '=', $compareTable . '.sales_order_number');
                                });
                            } elseif ($state['value'] === 'not_matched') {
                                $q->whereExists(function ($subQuery) use ($compareTable) {
                                    $subQuery->select(DB::raw(1))
                                        ->from($compareTable)
                                        ->whereColumn('vendor_sales_order_h.sales_order_number', '=', $compareTable . '.sales_order_number')
                                        ->where('is_matched', false);
                                });
                            } elseif ($state['value'] === 'discrepancy') {
                                $q->whereExists(function ($subQuery) use ($compareTable) {
                                    $subQuery->select(DB::raw(1))
                                        ->from($compareTable)
                                        ->whereColumn('vendor_sales_order_h.sales_order_number', '=', $compareTable . '.sales_order_number')
                                        ->where('is_matched', true)
                                        ->where('has_discrepancy', true);
                                });
                            } elseif ($state['value'] === 'matched') {
                                $q->whereExists(function ($subQuery) use ($compareTable) {
                                    $subQuery->select(DB::raw(1))
                                        ->from($compareTable)
                                        ->whereColumn('vendor_sales_order_h.sales_order_number', '=', $compareTable . '.sales_order_number')
                                        ->where('is_matched', true)
                                        ->where('has_discrepancy', false);
                                });
                            }
                        });
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                
                Action::make('view_comparison')
                    ->label('View Comparison')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading('Invoice Comparison')
                    ->modalWidth('5xl')
                    ->visible(function ($record) {
                        return InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->exists();
                    })
                    ->modalContent(function ($record) {
                        $service = new InvoiceReconciliationService();
                        $comparison = $service->getComparisonData($record);
                        
                        if (!$comparison) {
                            return view('filament.components.no-comparison');
                        }
                        
                        return view('filament.components.invoice-comparison', [
                            'staging' => $record,
                            'compare' => $comparison['compare_header'],
                            'stagingDetails' => $record->details,
                            'compareDetails' => $comparison['compare_details'],
                        ]);
                    }),
                
                // NEW: Sync from Compare - Update staging dengan data compare
                Action::make('sync_from_compare')
                    ->label('Sync from Compare')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Sync Data dari Compare')
                    ->modalDescription('Data staging akan di-update dengan data dari Compare. Qty, harga, dan item akan disesuaikan. Lanjutkan?')
                    ->visible(function ($record) {
                        // Only show if has discrepancy and not synced yet
                        $compare = InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->first();
                        return $compare && $compare->has_discrepancy && !$record->synced_with_compare;
                    })
                    ->action(function ($record) {
                        try {
                            $service = new InvoiceSyncService();
                            $result = $service->syncFromCompare($record);
                            
                            $changes = count($result['changes']['header'] ?? []) + count($result['changes']['details'] ?? []);
                            
                            Notification::make()
                                ->success()
                                ->title('Sync Berhasil!')
                                ->body("Data staging berhasil disinkronkan. {$changes} perubahan diterapkan.")
                                ->send();
                                
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title('Sync Gagal!')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),
                
                // NEW: Approve for Sending - Lock data siap kirim
                Action::make('approve_for_sending')
                    ->label('Approve & Lock')
                    ->icon('heroicon-o-lock-closed')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Invoice')
                    ->modalDescription('Invoice akan dikunci dan siap dikirim ke RCM. Data tidak bisa diubah lagi setelah di-approve. Lanjutkan?')
                    ->visible(function ($record) {
                        // Only show if matched, synced (or no discrepancy), and not approved yet
                        $compare = InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->first();
                        if (!$compare || !$compare->is_matched) return false;
                        if ($compare->has_discrepancy && !$record->synced_with_compare) return false;
                        if ($record->approved_for_sending || $record->status === 'sent') return false;
                        return true;
                    })
                    ->action(function ($record) {
                        try {
                            $service = new InvoiceSyncService();
                            $service->approveForSending($record);
                            
                            Notification::make()
                                ->success()
                                ->title('Approved!')
                                ->body("Invoice {$record->invoice_number} berhasil di-approve dan siap dikirim.")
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
                            $service = new InvoiceRcmSyncService();
                            $service->sendToRcm($record);
                            
                            Notification::make()
                                ->success()
                                ->title('Invoice Sent!')
                                ->body("Invoice {$record->invoice_number} berhasil dikirim ke RCM")
                                ->send();
                                
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title('Error!')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),
                
                // EditAction::make()
                //     ->hidden(fn ($record) => $record->status === 'sent' || $record->approved_for_sending),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('sync_selected_from_compare')
                        ->label('Sync Selected from Compare')
                        ->icon('heroicon-o-arrow-path')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(function ($records) {
                            if (!$records) return false;
                            return $records->contains(function ($record) {
                                $compare = InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->first();
                                return $compare && $compare->has_discrepancy && !$record->synced_with_compare;
                            });
                        })
                        ->action(function ($records) {
                            $service = new InvoiceSyncService();
                            $success = 0;
                            $skipped = 0;
                            $failed = 0;

                            foreach ($records as $record) {
                                try {
                                    $compare = InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->first();
                                    if (!$compare || !$compare->has_discrepancy || $record->synced_with_compare) {
                                        $skipped++;
                                        continue;
                                    }
                                    $service->syncFromCompare($record);
                                    $success++;
                                } catch (\Exception $e) {
                                    $failed++;
                                }
                            }

                            Notification::make()
                                ->title('Sync selesai')
                                ->body("Berhasil: {$success}, Lewat: {$skipped}, Gagal: {$failed}")
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('approve_selected_for_sending')
                        ->label('Approve & Lock Selected')
                        ->icon('heroicon-o-lock-closed')
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(function ($records) {
                            if (!$records) return false;
                            return $records->contains(function ($record) {
                                if ($record->approved_for_sending || $record->status === 'sent') return false;
                                $compare = InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->first();
                                if (!$compare || !$compare->is_matched) return false;
                                if ($compare->has_discrepancy && !$record->synced_with_compare) return false;
                                return true;
                            });
                        })
                        ->action(function ($records) {
                            $service = new InvoiceSyncService();
                            $success = 0;
                            $skipped = 0;
                            $failed = 0;

                            foreach ($records as $record) {
                                try {
                                    if ($record->approved_for_sending || $record->status === 'sent') {
                                        $skipped++;
                                        continue;
                                    }
                                    $compare = InvoiceCompareH::where('sales_order_number', $record->sales_order_number)->first();
                                    if (!$compare || !$compare->is_matched) {
                                        $skipped++;
                                        continue;
                                    }
                                    if ($compare->has_discrepancy && !$record->synced_with_compare) {
                                        $skipped++;
                                        continue;
                                    }
                                    $service->approveForSending($record);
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
                        ->visible(function ($records) {
                            if (!$records) return false;
                            return $records->contains(function ($record) {
                                return $record->approved_for_sending && $record->status !== 'sent';
                            });
                        })
                        ->action(function ($records) {
                            $service = new InvoiceRcmSyncService();
                            $ids = $records->pluck('id')->toArray();
                            $result = $service->sendBatchToRcm($ids);
                            
                            if ($result['success'] > 0) {
                                Notification::make()
                                    ->success()
                                    ->title('Batch Sent!')
                                    ->body("{$result['success']} invoice berhasil dikirim ke RCM")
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
                    
                    // DeleteBulkAction::make(),
                    // ForceDeleteBulkAction::make(),
                    // RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
