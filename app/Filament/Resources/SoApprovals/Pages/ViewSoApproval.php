<?php

namespace App\Filament\Resources\SoApprovals\Pages;

use App\Filament\Resources\SoApprovals\SoApprovalResource;
use App\Filament\Resources\SoApprovals\Tables\SoApprovalsTable;
use App\Models\SoApproval;
use App\Models\SoHead;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;

class ViewSoApproval extends ViewRecord
{
    protected static string $resource = SoApprovalResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // Approve Action - Single Level dengan validasi AR
            Action::make('approve')
                ->label('Approve')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Approve Sales Order')
                ->modalDescription(function () {
                    $record = $this->getRecord();
                    $arData = SoApprovalsTable::getOutstandingAr($record->retailer_code);
                    
                    if ($arData['has_ar']) {
                        return "⚠️ TIDAK DAPAT APPROVE - Customer memiliki {$arData['invoice_count']} invoice AR/Gantungan senilai Rp " . 
                               number_format($arData['total_ar'], 0, ',', '.') . ". Selesaikan AR terlebih dahulu.";
                    }
                    
                    return 'Apakah Anda yakin ingin approve SO ini?';
                })
                ->form([
                    Textarea::make('note')
                        ->label('Catatan (Opsional)')
                        ->rows(3)
                        ->maxLength(500),
                ])
                ->action(function (array $data) {
                    $record = $this->getRecord();
                    
                    // Validasi AR sebelum approve
                    $arData = SoApprovalsTable::getOutstandingAr($record->retailer_code);
                    
                    if ($arData['has_ar']) {
                        Notification::make()
                            ->title('❌ Tidak Dapat Approve')
                            ->body("Customer memiliki {$arData['invoice_count']} invoice AR/Gantungan senilai Rp " . 
                                   number_format($arData['total_ar'], 0, ',', '.') . ". Selesaikan AR terlebih dahulu.")
                            ->danger()
                            ->persistent()
                            ->send();
                        return;
                    }
                    
                    // Single level approval - langsung approve final
                    $record->approveSingle($data['note'] ?? null);
                    
                    // Update linked SoHead records
                    $this->updateSoHeadStatus($record, 'approved');
                    
                    Notification::make()
                        ->title('SO Approved')
                        ->body("SO {$record->so_code} berhasil di-approve.")
                        ->success()
                        ->send();
                    
                    $this->refreshFormData(['status']);
                })
                ->visible(fn () => $this->getRecord()->isPending()),

            // Reject Action
            Action::make('reject')
                ->label('Reject')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Reject Sales Order')
                ->modalDescription('Apakah Anda yakin ingin reject SO ini? Masukkan alasan penolakan.')
                ->form([
                    Textarea::make('reason')
                        ->label('Alasan Penolakan')
                        ->required()
                        ->rows(3)
                        ->maxLength(500),
                ])
                ->action(function (array $data) {
                    $record = $this->getRecord();
                    
                    // Single level rejection
                    $record->rejectSingle($data['reason']);
                    
                    // Update linked SoHead records
                    $this->updateSoHeadStatus($record, 'rejected', $data['reason']);
                    
                    Notification::make()
                        ->title('SO Rejected')
                        ->body("SO {$record->so_code} ditolak.")
                        ->danger()
                        ->send();
                    
                    $this->refreshFormData(['status']);
                })
                ->visible(fn () => $this->getRecord()->isPending()),

            // EditAction::make(),
        ];
    }

    /**
     * Update SoHead records yang terkait dengan approval ini
     */
    protected function updateSoHeadStatus(SoApproval $approval, string $status, ?string $reason = null): void
    {
        $soHeads = SoHead::where('so_approval_id', $approval->id)->get();
        
        foreach ($soHeads as $soHead) {
            $updateData = [
                'approval_status' => $status === 'approved' ? SoHead::APPROVAL_APPROVED : SoHead::APPROVAL_REJECTED,
                'approved_by' => auth()->check() ? auth()->user()->id : null,
                'approved_at' => now(),
            ];
            
            if ($reason) {
                $updateData['rejection_reason'] = $reason;
            }
            
            $soHead->update($updateData);
        }
    }
}
