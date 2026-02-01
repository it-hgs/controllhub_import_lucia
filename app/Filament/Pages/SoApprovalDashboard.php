<?php

namespace App\Filament\Pages;

use App\Models\SoApproval;
use App\Models\SoHead;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class SoApprovalDashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;
    protected Width|string|null $maxContentWidth = Width::Full;
    protected string $view = 'filament.pages.so-approval-dashboard';

    protected static ?string $navigationLabel = 'Approval Dashboard';

    protected static ?string $title = 'SO Approval Dashboard';

    protected static string|UnitEnum|null $navigationGroup = 'Sales Approval';

    protected static ?int $navigationSort = 0;

    public function getViewData(): array
    {
        return [
            'stats' => $this->getStats(),
            'pendingSummary' => $this->getPendingSummary(),
            'recentApprovals' => $this->getRecentApprovals(),
            'recentRejections' => $this->getRecentRejections(),
            'urgentApprovals' => $this->getUrgentApprovals(),
            'topOverCredit' => $this->getTopOverCredit(),
            'dailyTrend' => $this->getDailyTrend(),
            'salesmanSummary' => $this->getSalesmanSummary(),
        ];
    }

    protected function getStats(): array
    {
        $today = now()->toDateString();

        return [
            'total_pending' => SoApproval::where('status', SoApproval::STATUS_PENDING)->count(),
            'approved_today' => SoApproval::where('status', SoApproval::STATUS_APPROVED)
                ->whereDate('updated_at', $today)
                ->count(),
            'rejected_today' => SoApproval::where('status', SoApproval::STATUS_REJECTED)
                ->whereDate('updated_at', $today)
                ->count(),
            'total_value_pending' => SoApproval::where('status', SoApproval::STATUS_PENDING)
                ->sum('so_value'),
            'urgent_count' => SoApproval::where('status', SoApproval::STATUS_PENDING)
                ->where('is_urgent', true)
                ->count(),
            'avg_approval_time' => $this->calculateAvgApprovalTime(),
            'total_approved' => SoApproval::where('status', SoApproval::STATUS_APPROVED)->count(),
            'total_rejected' => SoApproval::where('status', SoApproval::STATUS_REJECTED)->count(),
        ];
    }

    protected function getPendingSummary(): array
    {
        $pending = SoApproval::where('status', SoApproval::STATUS_PENDING);
        $urgent = (clone $pending)->where('is_urgent', true);
        $normal = (clone $pending)->where(function ($q) {
            $q->where('is_urgent', false)->orWhereNull('is_urgent');
        });

        return [
            [
                'type' => 'normal',
                'name' => 'Normal',
                'description' => 'SO dalam batas kredit',
                'count' => $normal->count(),
                'value' => $normal->sum('so_value'),
                'color' => 'info',
                'icon' => 'clock',
            ],
            [
                'type' => 'urgent',
                'name' => 'Urgent',
                'description' => 'SO melebihi batas kredit',
                'count' => $urgent->count(),
                'value' => $urgent->sum('so_value'),
                'color' => 'danger',
                'icon' => 'exclamation-triangle',
            ],
        ];
    }

    protected function getRecentApprovals(): \Illuminate\Database\Eloquent\Collection
    {
        return SoApproval::where('status', SoApproval::STATUS_APPROVED)
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();
    }

    protected function getRecentRejections(): \Illuminate\Database\Eloquent\Collection
    {
        return SoApproval::where('status', SoApproval::STATUS_REJECTED)
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();
    }

    protected function getUrgentApprovals(): \Illuminate\Database\Eloquent\Collection
    {
        return SoApproval::where('status', SoApproval::STATUS_PENDING)
            ->where('is_urgent', true)
            ->orderBy('created_at', 'asc')
            ->limit(10)
            ->get();
    }

    protected function getTopOverCredit(): \Illuminate\Database\Eloquent\Collection
    {
        return SoApproval::where('status', SoApproval::STATUS_PENDING)
            ->where('over_limit_percent', '>', 0)
            ->orderBy('over_limit_percent', 'desc')
            ->limit(10)
            ->get();
    }

    protected function getDailyTrend(): array
    {
        $days = collect(range(6, 0))->map(function ($day) {
            return now()->subDays($day)->toDateString();
        });

        $approvals = SoApproval::where('status', SoApproval::STATUS_APPROVED)
            ->whereDate('updated_at', '>=', now()->subDays(6))
            ->selectRaw('DATE(updated_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date');

        $rejections = SoApproval::where('status', SoApproval::STATUS_REJECTED)
            ->whereDate('updated_at', '>=', now()->subDays(6))
            ->selectRaw('DATE(updated_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date');

        return $days->map(function ($date) use ($approvals, $rejections) {
            return [
                'date' => $date,
                'label' => \Carbon\Carbon::parse($date)->format('d M'),
                'approved' => $approvals[$date] ?? 0,
                'rejected' => $rejections[$date] ?? 0,
            ];
        })->toArray();
    }

    protected function calculateAvgApprovalTime(): string
    {
        $avgHours = SoApproval::where('status', SoApproval::STATUS_APPROVED)
            ->whereNotNull('requested_at')
            ->whereNotNull('updated_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, requested_at, updated_at)) as avg_hours')
            ->value('avg_hours');

        if (!$avgHours) {
            return '-';
        }

        if ($avgHours < 24) {
            return round($avgHours, 1) . ' jam';
        }

        return round($avgHours / 24, 1) . ' hari';
    }

    protected function getSalesmanSummary(): array
    {
        // Get SO codes grouped by salesman from so_heads
        $salesmanData = SoHead::query()
            ->whereNotNull('sr_code')
            ->where('sr_code', '!=', '')
            ->select('sr_code', 'sr_name', 'so_number')
            ->get()
            ->groupBy('sr_code');

        $summary = [];
        
        foreach ($salesmanData as $srCode => $soHeads) {
            $soNumbers = $soHeads->pluck('so_number')->unique();
            $srName = $soHeads->first()->sr_name ?? 'Unknown';
            
            // Count approvals by status for this salesman's SOs
            $pending = SoApproval::whereIn('so_code', $soNumbers)
                ->where('status', SoApproval::STATUS_PENDING)
                ->count();
            
            $approved = SoApproval::whereIn('so_code', $soNumbers)
                ->where('status', SoApproval::STATUS_APPROVED)
                ->count();
            
            $rejected = SoApproval::whereIn('so_code', $soNumbers)
                ->where('status', SoApproval::STATUS_REJECTED)
                ->count();
            
            $totalValue = SoApproval::whereIn('so_code', $soNumbers)
                ->where('status', SoApproval::STATUS_PENDING)
                ->sum('so_value');
            
            // Only include if has any activity
            if ($pending > 0 || $approved > 0 || $rejected > 0) {
                $summary[] = [
                    'sr_code' => $srCode,
                    'sr_name' => $srName,
                    'pending' => $pending,
                    'approved' => $approved,
                    'rejected' => $rejected,
                    'total' => $pending + $approved + $rejected,
                    'pending_value' => $totalValue,
                    'approval_rate' => ($approved + $rejected) > 0 
                        ? round(($approved / ($approved + $rejected)) * 100, 1) 
                        : 0,
                ];
            }
        }
        
        // Sort by pending count descending
        usort($summary, fn($a, $b) => $b['pending'] <=> $a['pending']);
        
        return array_slice($summary, 0, 10); // Top 10 salesmen
    }
}
