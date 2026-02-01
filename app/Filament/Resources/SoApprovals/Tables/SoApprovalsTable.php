<?php

namespace App\Filament\Resources\SoApprovals\Tables;

use App\Models\SoApproval;
use App\Models\SoHead;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SoApprovalsTable
{
    /**
     * Check if retailer has outstanding AR (gantungan/hutang)
     * If yes, cannot approve
     */
    public static function getOutstandingAr(string $retailerCode): array
    {
        try {
            $ar = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_d')
                ->where('inv_retailer_code', $retailerCode)
                ->where('inv_statuspay', '01') // Belum lunas
                ->selectRaw('COUNT(*) as invoice_count, SUM(inv_value - ISNULL(inv_valuepay, 0)) as total_ar')
                ->first();
            
            return [
                'has_ar' => ((float) ($ar->total_ar ?? 0)) > 0,
                'invoice_count' => (int) ($ar->invoice_count ?? 0),
                'total_ar' => (float) ($ar->total_ar ?? 0),
            ];
        } catch (\Throwable $e) {
            // If SQL Server error, allow approval but log warning
            return [
                'has_ar' => false,
                'invoice_count' => 0,
                'total_ar' => 0,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('approval_code')
                    ->label('Approval Code')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('so_code')
                    ->label('SO Code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('retailer_name')
                    ->label('Retailer')
                    ->searchable()
                    ->limit(30),
                TextColumn::make('so_date')
                    ->label('SO Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('so_value')
                    ->label('SO Value')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('over_limit_percent')
                    ->label('Over %')
                    ->suffix('%')
                    ->color(fn ($state) => $state > 50 ? 'danger' : ($state > 25 ? 'warning' : 'success'))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        SoApproval::STATUS_APPROVED => 'success',
                        SoApproval::STATUS_REJECTED => 'danger',
                        SoApproval::STATUS_CANCELLED => 'gray',
                        SoApproval::STATUS_PENDING => 'warning',
                        default => 'warning',
                    }),
                IconColumn::make('is_urgent')
                    ->label('Urgent')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('danger'),
                TextColumn::make('area_code')
                    ->label('Area')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('branch_code')
                    ->label('Branch')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('finalApprover.name')
                    ->label('Approved By')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('requested_at')
                    ->label('Requested')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('requested_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        SoApproval::STATUS_PENDING => 'Pending',
                        SoApproval::STATUS_APPROVED => 'Approved',
                        SoApproval::STATUS_REJECTED => 'Rejected',
                        SoApproval::STATUS_CANCELLED => 'Cancelled',
                    ]),
                SelectFilter::make('is_urgent')
                    ->label('Urgent')
                    ->options([
                        1 => 'Urgent Only',
                        0 => 'Non-Urgent Only',
                    ]),
                SelectFilter::make('salesman')
                    ->label('Salesman')
                    ->options(function () {
                        // Get unique salesmen from so_heads linked to approvals
                        return SoHead::query()
                            ->whereNotNull('sr_code')
                            ->where('sr_code', '!=', '')
                            ->select('sr_code', 'sr_name')
                            ->distinct()
                            ->orderBy('sr_name')
                            ->limit(100)
                            ->get()
                            ->mapWithKeys(fn ($item) => [
                                $item->sr_code => "{$item->sr_code} - {$item->sr_name}"
                            ])
                            ->toArray();
                    })
                    ->query(function ($query, array $data) {
                        if (!empty($data['value'])) {
                            // Filter approvals by so_code that match so_heads with this salesman
                            $soNumbers = SoHead::where('sr_code', $data['value'])
                                ->pluck('so_number')
                                ->unique();
                            $query->whereIn('so_code', $soNumbers);
                        }
                    })
                    ->searchable()
                    ->preload(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    // EditAction::make(),
                    
                    // Individual Approve Action - dengan validasi AR
                    Action::make('approve')
                        ->label('Approve')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Approve SO')
                        ->modalDescription(function (SoApproval $record) {
                            // Check AR before showing modal
                            $arData = self::getOutstandingAr($record->retailer_code);
                            
                            if ($arData['has_ar']) {
                                return "⚠️ TIDAK DAPAT APPROVE!\n\n" .
                                       "Customer {$record->retailer_name} memiliki AR/Gantungan:\n" .
                                       "• Jumlah Invoice: {$arData['invoice_count']}\n" .
                                       "• Total AR: Rp " . number_format($arData['total_ar'], 0, ',', '.') . "\n\n" .
                                       "Silakan lunasi AR terlebih dahulu atau reject SO ini.";
                            }
                            
                            return "Apakah Anda yakin ingin approve SO {$record->approval_code}?";
                        })
                        ->form([
                            Textarea::make('note')
                                ->label('Catatan (Opsional)')
                                ->rows(2)
                                ->maxLength(500),
                        ])
                        ->action(function (SoApproval $record, array $data): void {
                            // Double-check AR before approving
                            $arData = self::getOutstandingAr($record->retailer_code);
                            
                            if ($arData['has_ar']) {
                                Notification::make()
                                    ->title('❌ Tidak Dapat Approve')
                                    ->body("Customer {$record->retailer_name} memiliki AR sebesar Rp " . 
                                           number_format($arData['total_ar'], 0, ',', '.') . 
                                           " ({$arData['invoice_count']} invoice). Lunasi AR terlebih dahulu.")
                                    ->danger()
                                    ->persistent()
                                    ->send();
                                return;
                            }
                            
                            $record->approveSingle($data['note'] ?? null);
                            self::updateSoHeadStatus($record, 'approved');
                            
                            Notification::make()
                                ->title('SO Approved')
                                ->body("SO {$record->approval_code} berhasil di-approve.")
                                ->success()
                                ->send();
                        })
                        ->visible(fn (SoApproval $record) => $record->isPending()),
                    
                    // Individual Reject Action
                    Action::make('reject')
                        ->label('Reject')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Reject SO')
                        ->modalDescription(fn (SoApproval $record) => "Apakah Anda yakin ingin reject SO {$record->approval_code}?")
                        ->form([
                            Textarea::make('reason')
                                ->label('Alasan Penolakan')
                                ->required()
                                ->rows(2)
                                ->maxLength(500),
                        ])
                        ->action(function (SoApproval $record, array $data): void {
                            $record->rejectSingle($data['reason']);
                            self::updateSoHeadStatus($record, 'rejected', $data['reason']);
                            
                            Notification::make()
                                ->title('SO Rejected')
                                ->body("SO {$record->approval_code} ditolak.")
                                ->warning()
                                ->send();
                        })
                        ->visible(fn (SoApproval $record) => $record->isPending()),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // Bulk Approve - Single Level dengan validasi AR
                    BulkAction::make('bulkApprove')
                        ->label('Approve Selected')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Bulk Approve SO')
                        ->modalDescription('SO dengan AR/Gantungan akan dilewati. Apakah Anda yakin ingin approve SO yang dipilih?')
                        ->form([
                            Textarea::make('note')
                                ->label('Catatan (Opsional)')
                                ->rows(2)
                                ->maxLength(500),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $approved = 0;
                            $skipped = 0;
                            $skippedRetailers = [];
                            
                            foreach ($records as $record) {
                                if ($record->isPending()) {
                                    // Check AR before approving
                                    $arData = self::getOutstandingAr($record->retailer_code);
                                    
                                    if ($arData['has_ar']) {
                                        $skipped++;
                                        $skippedRetailers[] = "{$record->retailer_name} (Rp " . number_format($arData['total_ar'], 0, ',', '.') . ")";
                                        continue;
                                    }
                                    
                                    // Single level approval
                                    $record->approveSingle($data['note'] ?? null);
                                    self::updateSoHeadStatus($record, 'approved');
                                    $approved++;
                                }
                            }
                            
                            if ($skipped > 0) {
                                $skippedList = implode("\n• ", array_slice($skippedRetailers, 0, 5));
                                Notification::make()
                                    ->title("⚠️ {$skipped} SO Dilewati karena AR")
                                    ->body("Customer dengan AR/Gantungan:\n• {$skippedList}")
                                    ->warning()
                                    ->persistent()
                                    ->send();
                            }
                            
                            if ($approved > 0) {
                                Notification::make()
                                    ->title('Bulk Approve Completed')
                                    ->body("{$approved} SO berhasil di-approve.")
                                    ->success()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),

                    // Bulk Reject - Single Level
                    BulkAction::make('bulkReject')
                        ->label('Reject Selected')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Bulk Reject SO')
                        ->modalDescription('Apakah Anda yakin ingin reject semua SO yang dipilih?')
                        ->form([
                            Textarea::make('reason')
                                ->label('Alasan Penolakan')
                                ->required()
                                ->rows(2)
                                ->maxLength(500),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $rejected = 0;
                            foreach ($records as $record) {
                                if ($record->isPending()) {
                                    // Single level rejection
                                    $record->rejectSingle($data['reason']);
                                    self::updateSoHeadStatus($record, 'rejected', $data['reason']);
                                    $rejected++;
                                }
                            }
                            
                            Notification::make()
                                ->title('Bulk Reject Completed')
                                ->body("{$rejected} SO ditolak.")
                                ->warning()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),

                    // DeleteBulkAction::make(),
                    // ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Update SoHead records yang terkait dengan approval
     */
    protected static function updateSoHeadStatus(SoApproval $approval, string $status, ?string $reason = null): void
    {
        $soHeads = SoHead::where('so_approval_id', $approval->id)->get();
        
        foreach ($soHeads as $soHead) {
            $updateData = [
                'approval_status' => $status === 'approved' ? SoHead::APPROVAL_APPROVED : SoHead::APPROVAL_REJECTED,
                'approved_by' => \Illuminate\Support\Facades\Auth::id(),
                'approved_at' => now(),
            ];
            
            if ($reason) {
                $updateData['rejection_reason'] = $reason;
            }
            
            $soHead->update($updateData);
        }
    }
}
