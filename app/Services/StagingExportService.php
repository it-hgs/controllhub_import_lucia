<?php

namespace App\Services;

use App\Models\InvoiceStagingH;
use App\Models\InvoiceStagingD;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Service untuk export staging ke CSV format vendor
 */
class StagingExportService
{
    /**
     * Get staging data with filters
     */
    public function getStagingData(array $filters = []): Collection
    {
        $query = InvoiceStagingH::with('details');

        // Filter by sent_at date range
        if (!empty($filters['date_from'])) {
            $query->whereDate('sent_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('sent_at', '<=', $filters['date_to']);
        }

        // Filter by status
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('sent_at', 'desc')->get();
    }

    /**
     * Generate Header CSV content
     */
    public function generateHeaderCsv(Collection $stagings): string
    {
        $headers = [
            'site_code',
            'sales_order_number',
            'type',
            'auxiliary_number',
            'company_code',
            'customer_purchase_order_number',
            'van_eod_number',
            'cashbill_number',
            'retailer_code',
            'sales_representative_code',
            'date',
            'terms',
            'remarks',
            'billing_retailer_code',
            'invoice_discount',
            'line_count',
            'net_value',
            'status',
            'last_updated_at',
        ];

        $lines = [];
        $lines[] = implode(',', $headers);

        foreach ($stagings as $staging) {
            $row = [
                $this->formatCsvValue($this->getSiteCodeFromAreaCode($staging->rec_areacode) ?? $staging->site_code),
                $this->formatCsvValue($staging->sales_order_number),
                $this->formatCsvValue($staging->type ?? '1'),
                $this->formatCsvValue($staging->auxiliary_number),
                $this->formatCsvValue($staging->company_code),
                $this->formatCsvValue($staging->customer_purchase_order_number),
                $this->formatCsvValue($staging->van_eod_number),
                $this->formatCsvValue($staging->cashbill_number),
                $this->formatCsvValue($staging->retailer_code),
                $this->formatCsvValue($staging->sales_representative_code),
                $this->formatDate($staging->header_order_date),
                $this->formatCsvValue($staging->terms),
                $this->formatCsvValue($staging->remarks),
                $this->formatCsvValue($staging->billing_retailer_code ?? $staging->retailer_code),
                $this->formatCsvValue($staging->invoice_discount ?? 0),
                $this->formatCsvValue($staging->line_count ?? $staging->details->count()),
                $this->formatNumber($staging->net_value),
                $this->formatCsvValue($staging->vendor_status ?? $staging->status),
                $this->formatDateTime($staging->updated_at),
            ];
            $lines[] = implode(',', $row);
        }

        return implode("\n", $lines);
    }

    /**
     * Generate Detail CSV content
     */
    public function generateDetailCsv(Collection $stagings): string
    {
        $headers = [
            'site_code',
            'sales_order_number',
            'type',
            'line_number',
            'stock_keeping_unit',
            'unit_quantity',
            'unit',
            'eaches_quantity',
            'unit_price',
            'gross_value',
            'discount_percentage',
            'line_net_value',
            'last_updated_at',
        ];

        $lines = [];
        $lines[] = implode(',', $headers);

        foreach ($stagings as $staging) {
            $siteCode = $this->getSiteCodeFromAreaCode($staging->rec_areacode) ?? $staging->site_code;
            
            foreach ($staging->details as $detail) {
                $row = [
                    $this->formatCsvValue($siteCode),
                    $this->formatCsvValue($staging->sales_order_number),
                    $this->formatCsvValue('SD'), // Type for detail
                    $this->formatCsvValue($detail->line_number),
                    $this->formatCsvValue($detail->distributor_stock_keeping_unit),
                    $this->formatCsvValue($detail->unit_quantity ?? 0),
                    $this->formatCsvValue($detail->unit ?? 'PC'),
                    $this->formatCsvValue($detail->eaches_quantity ?? $detail->unit_quantity ?? 0),
                    $this->formatDecimal($detail->unit_price),
                    $this->formatDecimal($detail->gross_value),
                    $this->formatCsvValue($detail->discount_percentage),
                    $this->formatDecimal($detail->net_value),
                    $this->formatDateTime($detail->updated_at),
                ];
                $lines[] = implode(',', $row);
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Map rec_areacode to site_code (vendor format)
     */
    protected function getSiteCodeFromAreaCode(?string $areaCode): ?string
    {
        if (!$areaCode) {
            return null;
        }

        // Mapping dari rec_areacode ke site_code vendor
        $mapping = [
            'TGU0008' => 'SUNTER',
            'TGU0001' => 'KELAPA GADING',
            'TGU0002' => 'CAKUNG',
            'TGU0003' => 'BEKASI',
            'TGU0004' => 'BOGOR',
            'TGU0005' => 'TANGERANG',
            'TGU0006' => 'CIBINONG',
            'TGU0007' => 'CIKARANG',
            // Tambahkan mapping lain sesuai kebutuhan
        ];

        return $mapping[$areaCode] ?? $areaCode;
    }

    /**
     * Format value for CSV (handle commas, quotes)
     */
    protected function formatCsvValue($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $value = (string) $value;
        
        // If contains comma or quote, wrap in quotes
        if (strpos($value, ',') !== false || strpos($value, '"') !== false) {
            $value = '"' . str_replace('"', '""', $value) . '"';
        }

        return $value;
    }

    /**
     * Format date as DD/MM/YYYY
     */
    protected function formatDate($date): string
    {
        if (!$date) {
            return '';
        }
        
        if (is_string($date)) {
            $date = \Carbon\Carbon::parse($date);
        }
        
        return $date->format('d/m/Y');
    }

    /**
     * Format datetime as DD/MM/YYYY HH.mm
     */
    protected function formatDateTime($date): string
    {
        if (!$date) {
            return '';
        }
        
        if (is_string($date)) {
            $date = \Carbon\Carbon::parse($date);
        }
        
        return $date->format('d/m/Y H.i');
    }

    /**
     * Format number without thousands separator
     */
    protected function formatNumber($value): string
    {
        if ($value === null) {
            return '0';
        }
        
        return number_format((float) $value, 0, '.', '');
    }

    /**
     * Format decimal with dot separator (vendor format: x.xxx)
     */
    protected function formatDecimal($value): string
    {
        if ($value === null || $value === '' || $value === '-' || $value === ' -   ') {
            return ' -   ';
        }
        
        $floatValue = (float) str_replace(',', '.', str_replace(' ', '', $value));
        
        if ($floatValue == 0) {
            return ' -   ';
        }
        
        return number_format($floatValue, 3, '.', '');
    }

    /**
     * Get summary stats for filtered data
     */
    public function getSummary(Collection $stagings): array
    {
        $totalItems = 0;
        foreach ($stagings as $staging) {
            $totalItems += $staging->details->count();
        }

        return [
            'total_so' => $stagings->count(),
            'total_items' => $totalItems,
            'total_value' => $stagings->sum('net_value'),
        ];
    }
}
