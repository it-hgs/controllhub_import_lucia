<?php

namespace App\Services;

use App\Models\InvoiceReadyH;
use App\Models\InvoiceStagingH;
use Illuminate\Support\Facades\DB;
use Exception;

class InvoiceReadyRcmSyncService extends InvoiceRcmSyncService
{
    /**
     * Send invoice ready to RCM (generate invimp_code from SQL Server on send)
     */
    public function sendToRcm(InvoiceStagingH $staging): bool
    {
        if ($staging instanceof InvoiceReadyH) {
            if (empty($staging->invoice_number) || $staging->invoice_number === 'NONE') {
                $staging->invoice_number = $staging->vendor_so_code;
                $staging->save();
            }

            // Generate invimp_code on send, based on SQL Server last code (per area+date)
            if (empty($staging->invimp_code)) {
                $staging->invimp_code = $this->generateInvImpCodeByAreaDate(
                    $staging->rec_areacode,
                    $staging->invoice_date ?? now()
                );
                $staging->save();
            }
        }

        return parent::sendToRcm($staging);
    }

    /**
     * Send invoice ready to RCM (generate invimp_code from SQL Server on send)
     */
    public function sendReadyToRcm(InvoiceReadyH $ready): bool
    {
        if (empty($ready->invimp_code)) {
            $ready->invimp_code = $this->generateInvImpCodeByAreaDate(
                $ready->rec_areacode,
                $ready->invoice_date ?? now()
            );
            $ready->save();
        }
        return parent::sendToRcm($ready);
    }

    /**
     * Generate invimp_code format: INV-{area_code}-{YYMMDD}-{00001}
     * Sequence diambil dari SQL Server (tgu_tr_invoice_h_import)
     */
    protected function generateInvImpCodeByAreaDate(string $areaCode, $date): string
    {
        $date = $date instanceof \Carbon\CarbonInterface ? $date : now();
        $prefix = 'INV-' . $areaCode . '-' . $date->format('ymd') . '-';

        $latest = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_h_import')
            ->where('invimp_code', 'like', $prefix . '%')
            ->orderBy('invimp_code', 'desc')
            ->first();

        if ($latest && preg_match('/^INV-[^-]+-\d{6}-(\d{5})$/', $latest->invimp_code, $matches)) {
            $sequence = intval($matches[1]) + 1;
        } else {
            $sequence = 1;
        }

        return sprintf('%s%05d', $prefix, $sequence);
    }

    /**
     * Insert details to tgu_tr_invoice_d_import
     * Source of truth: invoice_ready_d
     */
    protected function insertDetails(InvoiceStagingH $staging): void
    {
        // Use staging site_code directly for ready flow
        $siteCode = $staging->site_code;

        $details = $staging->details()->orderBy('invimp_no')->get();
        $lineNumber = 1;

        foreach ($details as $detail) {
            $data = [
                // RCM Metadata
                'rec_comcode' => $staging->rec_comcode,
                'rec_areacode' => $staging->rec_areacode,
                'type' => $staging->type ?? 'DOME_INVOICE',

                // Identification
                'invimp_code' => $staging->invimp_code,
                'invimp_no' => $detail->invimp_no ?? $lineNumber,
                'invoice_number' => $staging->invoice_number,
                'site_code' => $siteCode,
                'line_number' => $detail->line_number ?? $lineNumber,

                // Product
                'distributor_stock_keeping_unit' => $detail->distributor_stock_keeping_unit,
                'unit_quantity' => $detail->unit_quantity ?? 0,
                'eaches_quantity' => $detail->eaches_quantity ?? '0',
                'unit' => $detail->unit ?? 'PCS',

                // Pricing
                'unit_price' => $detail->unit_price ?? 0,
                'gross_value' => $detail->gross_value ?? 0,
                'discount_percentage' => $detail->discount_percentage ?? 0,
                'net_value' => $detail->net_value ?? 0,

                // Timestamp
                'last_updated_at' => now(),
            ];

            DB::connection('sqlsrv_tgu')->table('tgu_tr_invoice_d_import')->insert($data);
            $lineNumber++;
        }
    }
    /**
     * Send batch of ready invoices to RCM
     */
    public function sendBatchToRcm(array $readyIds): array
    {
        $success = 0;
        $failed = 0;
        $errors = [];

        foreach ($readyIds as $id) {
            $ready = InvoiceReadyH::find($id);

            if (!$ready) {
                $errors[] = "Invoice ready ID {$id} not found";
                $failed++;
                continue;
            }

            try {
                $this->sendToRcm($ready);
                $success++;
            } catch (Exception $e) {
                $errors[] = "Invoice {$ready->invoice_number}: {$e->getMessage()}";
                $failed++;
            }
        }

        return [
            'success' => $success,
            'failed' => $failed,
            'errors' => $errors,
        ];
    }
}
