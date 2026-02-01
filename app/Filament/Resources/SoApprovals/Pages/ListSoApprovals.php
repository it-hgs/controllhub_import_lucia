<?php

namespace App\Filament\Resources\SoApprovals\Pages;

use App\Filament\Resources\SoApprovals\SoApprovalResource;
use App\Models\SoApproval;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;

class ListSoApprovals extends ListRecords
{
    protected static string $resource = SoApprovalResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            // CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')
                ->badge(SoApproval::count())
                ->badgeColor('gray'),
            
            'pending' => Tab::make('Pending')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    SoApproval::STATUS_PENDING,
                    SoApproval::STATUS_LEVEL1_PENDING,
                    SoApproval::STATUS_LEVEL2_PENDING,
                    SoApproval::STATUS_LEVEL3_PENDING,
                    SoApproval::STATUS_LEVEL4_PENDING,
                ]))
                ->badge(SoApproval::whereIn('status', [
                    SoApproval::STATUS_PENDING,
                    SoApproval::STATUS_LEVEL1_PENDING,
                    SoApproval::STATUS_LEVEL2_PENDING,
                    SoApproval::STATUS_LEVEL3_PENDING,
                    SoApproval::STATUS_LEVEL4_PENDING,
                ])->count())
                ->badgeColor('warning')
                ->icon('heroicon-o-clock'),
            
            'urgent' => Tab::make('Urgent')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_urgent', true)->whereIn('status', [
                    SoApproval::STATUS_PENDING,
                    SoApproval::STATUS_LEVEL1_PENDING,
                    SoApproval::STATUS_LEVEL2_PENDING,
                    SoApproval::STATUS_LEVEL3_PENDING,
                    SoApproval::STATUS_LEVEL4_PENDING,
                ]))
                ->badge(SoApproval::where('is_urgent', true)->whereIn('status', [
                    SoApproval::STATUS_PENDING,
                    SoApproval::STATUS_LEVEL1_PENDING,
                    SoApproval::STATUS_LEVEL2_PENDING,
                    SoApproval::STATUS_LEVEL3_PENDING,
                    SoApproval::STATUS_LEVEL4_PENDING,
                ])->count())
                ->badgeColor('danger')
                ->icon('heroicon-o-exclamation-triangle'),
                
            'approved' => Tab::make('Approved')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', SoApproval::STATUS_APPROVED))
                ->badge(SoApproval::where('status', SoApproval::STATUS_APPROVED)->count())
                ->badgeColor('success')
                ->icon('heroicon-o-check-circle'),
                
            'rejected' => Tab::make('Rejected')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', SoApproval::STATUS_REJECTED))
                ->badge(SoApproval::where('status', SoApproval::STATUS_REJECTED)->count())
                ->badgeColor('danger')
                ->icon('heroicon-o-x-circle'),
        ];
    }
}
