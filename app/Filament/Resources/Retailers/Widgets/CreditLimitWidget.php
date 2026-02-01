<?php

namespace App\Filament\Resources\Retailers\Widgets;

use App\Models\SqlServer\Retailer;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreditLimitWidget extends Widget
{
    protected string $view = 'filament.resources.retailers.widgets.credit-limit-widget';

    public ?Model $record = null;

    protected int|string|array $columnSpan = 'full';

    public function getCreditData(): array
    {
        if (!$this->record) {
            return [];
        }

        // Get credit limits from retailer_company_principal
        $principals = DB::connection('sqlsrv_tgu')
            ->table('retailer_company_principal')
            ->where('retailer_code_com', $this->record->code)
            ->get();

        $data = [];
        
        foreach ($principals as $principal) {
            $principalCode = $principal->{'company_principal_xref-code'} ?? 'Unknown';
            $creditLimit = (float) ($principal->credit_limit ?? 0);
            
            // Get outstanding for this principal
            $outstanding = $this->getOutstandingByPrincipal($principalCode);
            $remaining = $creditLimit - $outstanding;
            $utilization = $creditLimit > 0 ? ($outstanding / $creditLimit) * 100 : 0;

            $data[] = [
                'principal' => strtoupper($principalCode),
                'credit_limit' => $creditLimit,
                'outstanding' => $outstanding,
                'remaining' => $remaining,
                'utilization' => round($utilization, 1),
                'status' => $this->getStatus($utilization, $remaining),
            ];
        }

        // Sort by credit limit descending
        usort($data, fn($a, $b) => $b['credit_limit'] <=> $a['credit_limit']);

        return $data;
    }

    protected function getOutstandingByPrincipal(string $principalCode): float
    {
        // Get outstanding invoices for this customer
        // This is a simplified calculation - adjust based on actual data structure
        $result = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_d')
            ->where('inv_retailer_code', $this->record->code)
            ->where('inv_statuspay', '01') // Unpaid
            ->selectRaw('SUM(ISNULL(inv_value, 0) - ISNULL(inv_valuepay, 0)) as outstanding')
            ->first();

        return (float) ($result->outstanding ?? 0);
    }

    protected function getStatus(float $utilization, float $remaining): array
    {
        if ($remaining < 0) {
            return ['label' => 'Over Limit', 'color' => 'danger', 'icon' => 'heroicon-o-exclamation-triangle'];
        }
        if ($utilization >= 90) {
            return ['label' => 'Critical', 'color' => 'danger', 'icon' => 'heroicon-o-exclamation-circle'];
        }
        if ($utilization >= 75) {
            return ['label' => 'Warning', 'color' => 'warning', 'icon' => 'heroicon-o-clock'];
        }
        if ($utilization >= 50) {
            return ['label' => 'Normal', 'color' => 'info', 'icon' => 'heroicon-o-information-circle'];
        }
        return ['label' => 'Good', 'color' => 'success', 'icon' => 'heroicon-o-check-circle'];
    }

    public function getTotalSummary(): array
    {
        $creditData = $this->getCreditData();
        
        return [
            'total_limit' => array_sum(array_column($creditData, 'credit_limit')),
            'total_outstanding' => array_sum(array_column($creditData, 'outstanding')),
            'total_remaining' => array_sum(array_column($creditData, 'remaining')),
            'avg_utilization' => count($creditData) > 0 
                ? round(array_sum(array_column($creditData, 'utilization')) / count($creditData), 1)
                : 0,
        ];
    }
}

