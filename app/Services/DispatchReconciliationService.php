<?php

namespace App\Services;

use App\Models\SqlServer\DispatchMain;
use App\Models\SqlServer\DispatchH;
use App\Models\SqlServer\InvoiceDriverH;
use App\Models\SqlServer\InvoiceDriverD;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * Service untuk Dispatch Reconciliation
 * 
 * Cross-check antara 3 pos serah terima:
 * 1. Dispatching - Status pengiriman
 * 2. Kasir - Status pembayaran
 * 3. Gudang - Status retur barang
 */
class DispatchReconciliationService
{
    /**
     * Status constants
     */
    const STATUS_COMPLETE = 'complete';
    const STATUS_PENDING = 'pending';
    const STATUS_MISMATCH = 'mismatch';
    const STATUS_NA = 'n/a';

    /**
     * Get summary statistics for reconciliation dashboard
     */
    public function getReconciliationSummary(?Carbon $dateFrom = null, ?Carbon $dateTo = null): array
    {
        $dateFrom = $dateFrom ?? Carbon::now()->subDays(7);
        $dateTo = $dateTo ?? Carbon::now();

        // Get all dispatches in date range
        $dispatches = DispatchMain::where('rec_status', '1')
            ->whereBetween('Dptch_date', [$dateFrom, $dateTo])
            ->get();

        $total = $dispatches->count();
        $complete = 0;
        $pending = 0;
        $mismatch = 0;

        foreach ($dispatches as $dispatch) {
            $status = $this->calculateReconciliationStatus($dispatch->Dpcth_code_h);
            
            if ($status['overall'] === self::STATUS_COMPLETE) {
                $complete++;
            } elseif ($status['overall'] === self::STATUS_MISMATCH) {
                $mismatch++;
            } else {
                $pending++;
            }
        }

        return [
            'total' => $total,
            'complete' => $complete,
            'pending' => $pending,
            'mismatch' => $mismatch,
            'complete_rate' => $total > 0 ? round(($complete / $total) * 100, 1) : 0,
            'pending_rate' => $total > 0 ? round(($pending / $total) * 100, 1) : 0,
            'mismatch_rate' => $total > 0 ? round(($mismatch / $total) * 100, 1) : 0,
            'date_from' => $dateFrom->format('d M Y'),
            'date_to' => $dateTo->format('d M Y'),
        ];
    }

    /**
     * Calculate reconciliation status for a dispatch
     */
    public function calculateReconciliationStatus(string $dispatchCode): array
    {
        // Get dispatch main data
        $dispatch = DispatchMain::where('Dpcth_code_h', $dispatchCode)->first();
        
        if (!$dispatch) {
            return [
                'overall' => self::STATUS_NA,
                'dispatching' => self::STATUS_NA,
                'kasir' => self::STATUS_NA,
                'gudang' => self::STATUS_NA,
            ];
        }

        // 1. Dispatching Status
        $dispatchingStatus = $this->getDispatchingStatus($dispatch);

        // 2. Kasir Status
        $kasirStatus = $this->getKasirStatus($dispatchCode);

        // 3. Gudang Status
        $gudangStatus = $this->getGudangStatus($dispatchCode, $dispatch);

        // Calculate overall status
        $overall = $this->calculateOverallStatus($dispatchingStatus, $kasirStatus, $gudangStatus);

        return [
            'overall' => $overall,
            'dispatching' => $dispatchingStatus,
            'kasir' => $kasirStatus,
            'gudang' => $gudangStatus,
            'dispatch_code' => $dispatchCode,
            'dispatch_date' => $dispatch->Dptch_date,
            'driver' => $dispatch->Dpcth_Drv_code,
            'total_invoice' => $dispatch->Dpch_dispach_inv_total ?? 0,
            'delivered' => $dispatch->Dpch_dispach_inv_cash ?? 0,
            'cancel' => $dispatch->Dpch_dispach_inv_cancel ?? 0,
            'reschedule' => $dispatch->Dpch_dispach_inv_reschedule ?? 0,
        ];
    }

    /**
     * Get dispatching status (serah terima dispatching)
     */
    protected function getDispatchingStatus(DispatchMain $dispatch): array
    {
        $status = strtolower($dispatch->Dpch_status ?? '');
        
        if ($status === 'close') {
            return [
                'status' => self::STATUS_COMPLETE,
                'label' => 'Complete',
                'icon' => '✅',
                'color' => 'success',
            ];
        }

        return [
            'status' => self::STATUS_PENDING,
            'label' => 'Pending',
            'icon' => '⏳',
            'color' => 'warning',
        ];
    }

    /**
     * Get kasir status (serah terima kasir)
     */
    protected function getKasirStatus(string $dispatchCode): array
    {
        // Get driver handover header
        $header = InvoiceDriverH::where('inv_Dpcthcodeh', $dispatchCode)->first();

        if (!$header) {
            return [
                'status' => self::STATUS_PENDING,
                'label' => 'No Data',
                'icon' => '⏳',
                'color' => 'gray',
                'total_bayar' => 0,
                'total_sisa' => 0,
            ];
        }

        $payStatus = $header->inv_statuspay ?? '0';
        
        if ($payStatus === '02') {
            return [
                'status' => self::STATUS_COMPLETE,
                'label' => 'Lunas',
                'icon' => '✅',
                'color' => 'success',
                'total_bayar' => $header->inv_totalbayar ?? 0,
                'total_sisa' => 0,
            ];
        }

        if ($payStatus === '01') {
            return [
                'status' => self::STATUS_PENDING,
                'label' => 'Partial',
                'icon' => '🟡',
                'color' => 'warning',
                'total_bayar' => $header->inv_totalbayar ?? 0,
                'total_sisa' => $header->inv_totalsisa ?? 0,
            ];
        }

        return [
            'status' => self::STATUS_PENDING,
            'label' => 'Belum Bayar',
            'icon' => '⏳',
            'color' => 'danger',
            'total_bayar' => 0,
            'total_sisa' => $header->inv_total ?? 0,
        ];
    }

    /**
     * Get gudang status (serah terima gudang - retur barang)
     */
    protected function getGudangStatus(string $dispatchCode, DispatchMain $dispatch): array
    {
        $cancelCount = $dispatch->Dpch_dispach_inv_cancel ?? 0;
        $rescheduleCount = $dispatch->Dpch_dispach_inv_reschedule ?? 0;
        
        // If no cancel/reschedule, gudang is N/A
        if ($cancelCount == 0 && $rescheduleCount == 0) {
            return [
                'status' => self::STATUS_NA,
                'label' => 'Tidak Ada Retur',
                'icon' => '✅',
                'color' => 'success',
                'retur_count' => 0,
                'retur_value' => 0,
            ];
        }

        // Check if retur items exist in driver detail
        $returItems = InvoiceDriverD::where('inv_Dpcthcodeh', $dispatchCode)
            ->where(function($query) {
                $query->where('inv_status_pengiriman', 'LIKE', '%Cancel%')
                      ->orWhere('inv_status_pengiriman', 'LIKE', '%Reschedule%')
                      ->orWhere('inv_status_pengiriman', 'LIKE', '%Retur%');
            })
            ->get();

        $expectedRetur = $cancelCount + $rescheduleCount;
        $actualRetur = $returItems->count();

        if ($actualRetur >= $expectedRetur && $actualRetur > 0) {
            return [
                'status' => self::STATUS_COMPLETE,
                'label' => 'Complete',
                'icon' => '✅',
                'color' => 'success',
                'retur_count' => $actualRetur,
                'retur_value' => $returItems->sum('inv_value'),
            ];
        }

        if ($actualRetur > 0 && $actualRetur < $expectedRetur) {
            return [
                'status' => self::STATUS_MISMATCH,
                'label' => 'Selisih',
                'icon' => '⚠️',
                'color' => 'danger',
                'expected' => $expectedRetur,
                'actual' => $actualRetur,
                'retur_count' => $actualRetur,
                'retur_value' => $returItems->sum('inv_value'),
            ];
        }

        return [
            'status' => self::STATUS_PENDING,
            'label' => 'Pending Retur',
            'icon' => '⏳',
            'color' => 'warning',
            'expected' => $expectedRetur,
            'actual' => 0,
            'retur_count' => 0,
            'retur_value' => 0,
        ];
    }

    /**
     * Calculate overall reconciliation status
     */
    protected function calculateOverallStatus(array $dispatching, array $kasir, array $gudang): string
    {
        // Check for mismatch first
        if ($dispatching['status'] === self::STATUS_MISMATCH || 
            $kasir['status'] === self::STATUS_MISMATCH || 
            $gudang['status'] === self::STATUS_MISMATCH) {
            return self::STATUS_MISMATCH;
        }

        // Check if all complete (gudang can be N/A if no retur needed)
        $dispatchingComplete = $dispatching['status'] === self::STATUS_COMPLETE;
        $kasirComplete = $kasir['status'] === self::STATUS_COMPLETE;
        $gudangComplete = $gudang['status'] === self::STATUS_COMPLETE || $gudang['status'] === self::STATUS_NA;

        if ($dispatchingComplete && $kasirComplete && $gudangComplete) {
            return self::STATUS_COMPLETE;
        }

        return self::STATUS_PENDING;
    }

    /**
     * Get pending handovers (dispatches not yet complete at all 3 posts)
     */
    public function getPendingHandovers(?Carbon $dateFrom = null, ?Carbon $dateTo = null, int $limit = 50): Collection
    {
        $dateFrom = $dateFrom ?? Carbon::now()->subDays(30);
        $dateTo = $dateTo ?? Carbon::now();

        $dispatches = DispatchMain::where('rec_status', '1')
            ->whereBetween('Dptch_date', [$dateFrom, $dateTo])
            ->orderBy('Dptch_date', 'desc')
            ->limit($limit * 2) // Get more to filter
            ->get();

        $pending = collect();

        foreach ($dispatches as $dispatch) {
            $status = $this->calculateReconciliationStatus($dispatch->Dpcth_code_h);
            
            if ($status['overall'] !== self::STATUS_COMPLETE) {
                $pending->push([
                    'dispatch_code' => $dispatch->Dpcth_code_h,
                    'date' => $dispatch->Dptch_date,
                    'driver' => $dispatch->Dpcth_Drv_code,
                    'vehicle' => $dispatch->Dpcth_Vhcl_code,
                    'area' => $dispatch->rec_areacode,
                    'total_invoice' => $dispatch->Dpch_dispach_inv_total,
                    'dispatching' => $status['dispatching'],
                    'kasir' => $status['kasir'],
                    'gudang' => $status['gudang'],
                    'overall' => $status['overall'],
                ]);

                if ($pending->count() >= $limit) {
                    break;
                }
            }
        }

        return $pending;
    }

    /**
     * Get mismatched invoices (value differences)
     */
    public function getMismatchInvoices(string $dispatchCode): Collection
    {
        // Get invoices from driver detail
        $invoices = InvoiceDriverD::where('inv_Dpcthcodeh', $dispatchCode)
            ->whereNotNull('inv_invoice_number')
            ->get();

        $mismatches = collect();

        foreach ($invoices as $invoice) {
            $invoiceNumber = $invoice->inv_invoice_number;
            $dispatchValue = $invoice->inv_value ?? 0;

            // Get kasir payment total for this invoice
            $kasirValue = $this->getKasirPaymentTotal($invoiceNumber);

            // Calculate difference
            $selisih = $dispatchValue - $kasirValue;

            // Only add if there's a mismatch (allow small tolerance for rounding)
            if (abs($selisih) > 100) { // 100 Rupiah tolerance
                $mismatches->push([
                    'invoice_number' => $invoiceNumber,
                    'retailer' => $invoice->inv_retailer_code,
                    'dispatch_value' => $dispatchValue,
                    'kasir_value' => $kasirValue,
                    'selisih' => $selisih,
                    'delivery_status' => $invoice->inv_status_pengiriman,
                    'type' => $selisih > 0 ? 'Kurang Bayar' : 'Lebih Bayar',
                ]);
            }
        }

        return $mismatches->sortByDesc(fn($item) => abs($item['selisih']));
    }

    /**
     * Get total kasir payment for an invoice
     */
    protected function getKasirPaymentTotal(string $invoiceNumber): float
    {
        $tables = [
            'tr_acc_transaksi_kasir_branch_closing_d_invoice_in_driver_cash',
            'tr_acc_transaksi_kasir_branch_closing_d_invoice_in_driver_giro',
            'tr_acc_transaksi_kasir_branch_closing_d_invoice_in_driver_TF',
            'tr_acc_transaksi_kasir_branch_closing_d_invoice_in_driver_credit',
            'tr_acc_transaksi_kasir_branch_closing_d_invoice_in_driver_dompet',
        ];

        $total = 0;

        foreach ($tables as $table) {
            try {
                $sum = DB::connection('sqlsrv_tgu')
                    ->table($table)
                    ->where('kasirbranchclosing_invinvoicenumber', $invoiceNumber)
                    ->sum('kasirbranchclosing_value');
                
                $total += $sum ?? 0;
            } catch (\Exception $e) {
                // Table might not exist or connection issue
                continue;
            }
        }

        return $total;
    }

    /**
     * Get dispatch reconciliation detail with timeline
     */
    public function getDispatchReconciliationDetail(string $dispatchCode): array
    {
        $status = $this->calculateReconciliationStatus($dispatchCode);
        $mismatches = $this->getMismatchInvoices($dispatchCode);

        // Get timeline events
        $timeline = $this->buildTimeline($dispatchCode);

        return [
            'status' => $status,
            'mismatches' => $mismatches,
            'timeline' => $timeline,
            'has_mismatch' => $mismatches->count() > 0,
            'mismatch_count' => $mismatches->count(),
            'mismatch_total' => $mismatches->sum('selisih'),
        ];
    }

    /**
     * Build timeline for a dispatch
     */
    protected function buildTimeline(string $dispatchCode): array
    {
        $dispatch = DispatchMain::where('Dpcth_code_h', $dispatchCode)->first();
        $header = InvoiceDriverH::where('inv_Dpcthcodeh', $dispatchCode)->first();

        $timeline = [];

        // Dispatch created
        if ($dispatch) {
            $timeline[] = [
                'event' => 'Dispatch Created',
                'icon' => '📦',
                'timestamp' => $dispatch->rec_datecreated,
                'description' => "Dispatch {$dispatchCode} dibuat",
                'status' => 'complete',
            ];

            // Dispatch date
            if ($dispatch->Dptch_date) {
                $timeline[] = [
                    'event' => 'Dispatch Date',
                    'icon' => '🚚',
                    'timestamp' => $dispatch->Dptch_date,
                    'description' => "{$dispatch->Dpch_dispach_inv_total} invoice berangkat dengan {$dispatch->Dpcth_Drv_code}",
                    'status' => 'complete',
                ];
            }

            // Dispatch closed
            if (strtolower($dispatch->Dpch_status) === 'close') {
                $timeline[] = [
                    'event' => 'Dispatching Closed',
                    'icon' => '✅',
                    'timestamp' => $dispatch->rec_dateupdate,
                    'description' => "Dispatching selesai: {$dispatch->Dpch_dispach_inv_cash} delivered, {$dispatch->Dpch_dispach_inv_cancel} cancel",
                    'status' => 'complete',
                ];
            }
        }

        // Kasir handover
        if ($header) {
            $kasirStatus = $header->inv_statuspay === '02' ? 'complete' : 'pending';
            $timeline[] = [
                'event' => 'Kasir Handover',
                'icon' => '💰',
                'timestamp' => $header->rec_datecreated,
                'description' => "Total bayar: Rp " . number_format($header->inv_totalbayar ?? 0, 0, ',', '.'),
                'status' => $kasirStatus,
            ];
        }

        // Sort by timestamp
        usort($timeline, fn($a, $b) => strtotime($a['timestamp'] ?? '1970-01-01') - strtotime($b['timestamp'] ?? '1970-01-01'));

        return $timeline;
    }

    /**
     * Get daily reconciliation trend
     */
    public function getReconciliationTrend(int $days = 7): array
    {
        $trend = [];
        
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            
            $dispatches = DispatchMain::where('rec_status', '1')
                ->whereDate('Dptch_date', $date)
                ->get();

            $complete = 0;
            $pending = 0;
            $mismatch = 0;

            foreach ($dispatches as $dispatch) {
                $status = $this->calculateReconciliationStatus($dispatch->Dpcth_code_h);
                
                if ($status['overall'] === self::STATUS_COMPLETE) {
                    $complete++;
                } elseif ($status['overall'] === self::STATUS_MISMATCH) {
                    $mismatch++;
                } else {
                    $pending++;
                }
            }

            $trend[] = [
                'date' => $date->format('d M'),
                'complete' => $complete,
                'pending' => $pending,
                'mismatch' => $mismatch,
                'total' => $complete + $pending + $mismatch,
            ];
        }

        return $trend;
    }
}
