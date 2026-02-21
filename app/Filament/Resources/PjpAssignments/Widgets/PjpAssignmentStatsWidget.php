<?php

namespace App\Filament\Resources\PjpAssignments\Widgets;

use App\Models\PjpAssignment;
use App\Models\PjpCode;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PjpAssignmentStatsWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $total = PjpAssignment::count();
        $todayCount = PjpAssignment::activeToday()->count();
        $hasChanges = PjpAssignment::where('has_change', true)->count();
        $notSynced = PjpAssignment::where('is_synced', false)->count();
        
        // Get today's active PJP codes
        $todayCodes = PjpCode::getActiveForToday()->pluck('code')->toArray();
        $todayCodesStr = !empty($todayCodes) ? implode(', ', $todayCodes) : '-';
        
        // Calculate percentages
        $changePct = $total > 0 ? round($hasChanges / $total * 100, 1) : 0;
        $syncPct = $total > 0 ? round(($total - $notSynced) / $total * 100, 1) : 0;

        return [
            Stat::make('Total Toko', number_format($total))
                ->description('Total data PJP')
                ->icon('heroicon-o-building-storefront')
                ->color('primary'),
                
            Stat::make('Jadwal Hari Ini', number_format($todayCount))
                ->description("Kode: {$todayCodesStr}")
                ->icon('heroicon-o-calendar')
                ->color('success'),
                
            Stat::make('Ada Perubahan', number_format($hasChanges))
                ->description("{$changePct}% dari total")
                ->icon('heroicon-o-exclamation-triangle')
                ->color($hasChanges > 0 ? 'warning' : 'gray'),
                
            Stat::make('Belum Sync', number_format($notSynced))
                ->description("{$syncPct}% sudah sync")
                ->icon('heroicon-o-cloud-arrow-up')
                ->color($notSynced > 0 ? 'danger' : 'success'),
        ];
    }
}
