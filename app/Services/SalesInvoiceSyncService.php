<?php

namespace App\Services;

use App\Models\SalesInvoiceHead;
use App\Models\SqlServer\SqlServerSalesInvoiceHead;
use App\Models\SqlServer\SqlServerSalesInvoiceDetail;
use App\Models\SqlServer\Retailer;
use App\Models\SqlServer\MsCabang;
use App\Models\SqlServer\MsGudang;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class SalesInvoiceSyncService
{
    /**
     * Kirim 1 invoice head + semua detailnya ke SQL Server.
     */
    public function sendOne(SalesInvoiceHead $head, ?string $forcedSiteCode = null, ?string $forcedClient = null, bool $skipValidation = false): array
    {
        $head->load('details');

        try {
            // 0. Validation (Auto-Check)
            if (! $skipValidation) {
                $validationErrors = $this->validateAndFlag(collect([$head]));
                
                // Flatten errors to check if any exist
                $hasErrors = false;
                $errorMsg = [];
                foreach ($validationErrors as $type => $items) {
                    if (!empty($items)) {
                        $hasErrors = true;
                        $errorMsg[] = ucfirst($type) . ": " . implode(', ', $items);
                    }
                }

                if ($hasErrors) {
                    throw new \Exception("Validasi Gagal: " . implode(' | ', $errorMsg));
                }
            }

            // 0. Pre-check Validation (Double Check Flags)
            if ($head->is_retailer_valid !== true) {
                throw new \Exception("Data toko tidak valid atau belum dicek. Silakan jalankan 'Check Data Toko' terlebih dahulu.");
            }

            if ($head->is_terms_valid !== true) {
                throw new \Exception("Terms tidak valid atau belum dicek. Silakan jalankan 'Check Terms' terlebih dahulu.");
            }

            if ($head->is_invoice_unique !== true) {
                throw new \Exception("Invoice terdeteksi duplikat atau belum dicek. Silakan jalankan 'Check Invoice di RCM' terlebih dahulu.");
            }

            // 0. Generate / Get InvImpCode
            $invImpCode = $this->generateOrGetInvImpCode($head->invoice_number);

            // 0.1 Get Branch Info
            // Use forcedSiteCode if provided, otherwise fallback to invoice's site_code
            $siteCodeToUse = $forcedSiteCode ?? $head->site_code;
            
            // Asumsi: site_code di invoice cocok dengan cab_code di ms_cabang
            $cabang = MsCabang::where('cab_code', $siteCodeToUse)->first();
            
            $recComcode = $cabang ? $cabang->cab_desc : 'TGU'; // Default fallback if needed
            $recAreacode = $cabang ? $cabang->cab_code : 'HO'; // Default fallback if needed

            // 0.2 Get Gudang Info for Client & Client Status
            // Asumsi: gdg_code di MsGudang cocok dengan site_code (atau rec_areacode jika site_code beda)
            // Kita pakai siteCodeToUse karena itu yang merepresentasikan lokasi fisik/logis
            $gudang = MsGudang::where('Gudang_code', $siteCodeToUse)->first();
            
            $client = $gudang ? $gudang->client : null;
            $clientStatus = $gudang ? str_pad((string)$gudang->rec_status, 2, '0', STR_PAD_LEFT) : null;

            // Override if forcedClient is provided
            if ($forcedClient) {
                $client = $forcedClient;
                // Try to find status for this client if possible
                $gudangForClient = MsGudang::where('Gudang_code', $forcedClient)->first();
                if ($gudangForClient) {
                    $clientStatus = str_pad((string)$gudangForClient->rec_status, 2, '0', STR_PAD_LEFT);
                }
            }

            // TRANSAKSI di SQL Server
            DB::connection('sqlsrv_tgu')->transaction(function () use ($head, $invImpCode, $recComcode, $recAreacode, $client, $clientStatus) {

                // 1. Strict Insert HEAD di SQL Server
                // Cek lagi apakah sudah ada (Double protection inside transaction)
                $exists = SqlServerSalesInvoiceHead::where('invoice_number', $head->invoice_number)->exists();
                if ($exists) {
                     throw new \Exception("Invoice {$head->invoice_number} sudah ada di SQL Server. Update tidak diizinkan.");
                }

                SqlServerSalesInvoiceHead::create([
                    'invoice_number' => $head->invoice_number,
                    
                    // Audit Fields (Defaulted)
                    'rec_usercreated'            => Auth::check() ? Auth::user()->name : 'SYSTEM',
                    'rec_userupdate'             => Auth::check() ? Auth::user()->name : 'SYSTEM',
                    'rec_datecreated'            => now(),
                    'rec_dateupdate'             => now(),
                    'rec_status'                 => '1', // 1 active , 0 inactive

                    'rec_comcode'                => $recComcode, 
                    'rec_areacode'               => $recAreacode,
                    'invimp_code'                => $invImpCode,

                    'site_code'                  => $head->site_code,
                    'sales_order_number'         => $head->sales_order_number,
                    'type'                       => $head->type,
                    'van_eod_number'             => $head->van_eod_number,
                    'cashbill_number'            => $head->cashbill_number,
                    'retailer_code'              => $head->retailer_code,
                    'retailer_name'              => $head->retailer_name,
                    'sales_representative_code'  => $head->sales_representative_code,
                    'invoice_date'               => $head->invoice_date,
                    'sales_order_date'           => $head->sales_order_date,
                    'delivered_date'             => $head->delivered_date,
                    'proof_of_delivery_date'     => $head->proof_of_delivery_date,
                    'terms'                      => $head->terms,
                    'remarks'                    => $head->remarks,
                    'billing_retailer_code'      => $head->billing_retailer_code,
                    'billing_retailer_name'      => $head->billing_retailer_name,
                    'invoice_discount'           => $head->invoice_discount,
                    'invoice_discrepancy'        => $head->invoice_discrepancy,
                    'promotional_discount'       => $head->promotional_discount,
                    'line_count'                 => $head->line_count,
                    'net_value'                  => $head->net_value,
                    'remarks2'                   => $head->remarks2,
                    'customer_purchase_order_number' => $head->customer_purchase_order_number,
                    'last_updated_at'            => $head->last_updated_at,

                    // New Fields (Null/Default)
                    'branch_code'                => $recAreacode,
                    'status'                     => 'NONE',
                    'movloc_code'                => 'NONE',
                    'inv_code_lucia'             => null,
                    'status_operasi'             => null,
                    'value_payment_lucia'        => null,
                    'date'                       => null,
                    'double'                     => null,
                    'no_plan'                    => null,
                    'client'                     => $client,
                    'client_status'              => $clientStatus,
                    'Dispatch_to'                => 'NONE',
                    'Kulier'                     => 'NONE',
                    'value_print'                => null,
                    'impval_code'                => null,
                    'impval_code_status'         => null,
                    'generator_code_print'       => null,
                    'date_generator_code_print'  => null,
                    'status_invoice_jasa'        => null,
                ]);

                // 2. Hapus detail lama di SQL Server untuk invoice ini
                // DISABLED BY USER REQUEST: Permission issue
                // SqlServerSalesInvoiceDetail::where('invoice_number', $head->invoice_number)->delete();

                // 3. Insert ulang semua detail dari staging
                foreach ($head->details as $detail) {
                    SqlServerSalesInvoiceDetail::create([
                        // Key Fields (Defaulted)
                        'rec_comcode'                   => $recComcode,
                        'rec_areacode'                  => $recAreacode,
                        'invimp_code'                   => $invImpCode,
                        'invimp_no'                     => $detail->line_number, // Assuming line_number maps to invimp_no

                        'invoice_number'                => $detail->invoice_number,
                        'site_code'                     => $detail->site_code,
                        'type'                          => $detail->type,
                        'line_number'                   => $detail->line_number,
                        'distributor_stock_keeping_unit'=> $detail->distributor_stock_keeping_unit,
                        'unit_quantity'                 => (int) $detail->unit_quantity,
                        'unit'                          => $detail->unit,
                        'eaches_quantity'               => (int) $detail->eaches_quantity,
                        'unit_price'                    => $detail->unit_price,
                        'gross_value'                   => $detail->gross_value,
                        'discount_percentage'           => $this->parseDiscountPercentage($detail->discount_percentage),
                        'net_value'                     => $detail->net_value,
                        'last_updated_at'               => $detail->last_updated_at,

                        // New Fields (Null/Default)
                        'no_plan'                       => null,
                        'margin'                        => null,
                        'harga_beli'                    => null,
                        'harga_beli_pricelist'          => null,
                        'cogs'                          => null,
                        'cogs_harga_terakhir_pcs'       => null,
                        'cogs_harga_terakhir_ctn'       => null,
                        'cogs_by_price_list_pcs'        => null,
                        'cogs_by_price_list_ctn'        => null,
                        'cogs_invoice'                  => null,
                        'cogs_harga_terakhir_pcs_invoice'=> null,
                        'cogs_harga_terakhir_ctn_invoice'=> null,
                        'cogs_by_price_list_pcs_invoice'=> null,
                        'cogs_by_price_list_ctn_invoice'=> null,
                    ]);
                }
            });

            // Kalau sukses kirim ke SQL Server → update status
            $head->update([
                'upload_status'  => 'sent',
                'uploaded_at'    => now(),
                'upload_message' => null,
            ]);

            // $head->delete(); // DISABLED: Keep record in DB per user request

            return [
                'success' => true,
                'message' => "Invoice {$head->invoice_number} berhasil dikirim.",
            ];
        } catch (Throwable $e) {
            // Simpan pesan error di staging
            $head->update([
                'upload_status'  => 'failed',
                'upload_message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => "Gagal mengirim invoice {$head->invoice_number}: {$e->getMessage()}",
            ];
        }
    }

    /**
     * Kirim banyak invoice (dipakai untuk bulk & kirim semua pending).
     */
    public function sendMany(Collection $heads, ?string $forcedSiteCode = null, ?string $forcedClient = null): array
    {
        $results = [
            'total'   => $heads->count(),
            'success' => 0,
            'failed'  => 0,
            'messages'=> [],
        ];

        // 1. Validate All First
        $this->validateAndFlag($heads);

        foreach ($heads as $head) {
            // 2. Check flags after validation
            // If invalid, skip sending and record error
            if (!$head->is_retailer_valid || !$head->is_terms_valid || !$head->is_invoice_unique) {
                $results['failed']++;
                $results['messages'][] = "Invoice {$head->invoice_number} dilewati (Validasi Gagal).";
                continue;
            }

            // 3. Send (Skip internal validation inside sendOne to avoid redundant check)
            $result = $this->sendOne($head, $forcedSiteCode, $forcedClient, true);

            $results['messages'][] = $result['message'];

            if ($result['success']) {
                $results['success']++;
            } else {
                $results['failed']++;
            }
        }

        return $results;
    }

    /**
     * Kirim semua head yang masih pending & belum di-soft-delete.
     */
    public function sendAllPending(): array
    {
        $heads = SalesInvoiceHead::query()
            ->where('upload_status', 'pending')
            ->whereNull('deleted_at')
            ->get();

        return $this->sendMany($heads);
    }

    /**
     * Validasi logic sebelum kirim.
     * Mengembalikan array errors. Jika kosong berarti valid.
     */
    public function validateAndFlag(Collection $heads): array
    {
        $errors = [
            'integrity' => [],
            'retailer' => [],
            'terms' => [],
            'duplicate' => [],
        ];

        if ($heads->isEmpty()) {
            return $errors;
        }

        // 1. Integrity Check (Has Details?)
        // Pre-load details check
        $ids = $heads->pluck('id');
        $headsWithNoDetails = SalesInvoiceHead::whereIn('id', $ids)->doesntHave('details')->pluck('id', 'invoice_number');
        
        foreach ($headsWithNoDetails as $invNum => $id) {
            $errors['integrity'][] = $invNum;
        }

        // 2 & 3. Check Retailer & Terms
        $retailerCodes = $heads->pluck('retailer_code')->unique()->filter();
        
        // Optimasi: Ambil semua retailer sekaligus
        try {
            $rcmRetailers = Retailer::whereIn('code', $retailerCodes)->get()->keyBy('code');
        } catch (\Throwable $e) {
            // Jika gagal konek RCM, kita anggap error global
            // Tapi untuk method ini kita return error retailer generic semuaya
            foreach ($heads as $head) {
                 $errors['retailer'][] = $head->retailer_code . " (DB Check Failed)";
            }
            return $errors;
        }

        foreach ($heads as $head) {
            // Skip jika sudah gagal integrity
            if (isset($headsWithNoDetails[$head->invoice_number])) continue;

            $retailer = $rcmRetailers->get($head->retailer_code);
            
            // Check Retailer
            if (! $retailer) {
                $head->update([
                    'is_retailer_valid' => false,
                    'is_terms_valid' => false
                ]);
                $errors['retailer'][] = $head->retailer_code;
                continue;
            } else {
                $head->update(['is_retailer_valid' => true]);
            }

            // Check Terms
            $attr = strtolower(trim((string) $retailer->sales_attribute));
            $isValidTerms = false;
            
            if (in_array($attr, ['cash', 'tunai', '0'])) {
                $isValidTerms = ($head->terms == 0);
            } elseif (in_array($attr, ['credit', 'kredit', 'tempo']) || in_array($attr, array_map('strval', range(1, 12)))) {
                // Modified Logic: Credit Allows Cash (0) or Credit (>0)
                $isValidTerms = true;
            } else {
                $isValidTerms = false;
            }

            $head->update(['is_terms_valid' => $isValidTerms]);
            
            if (! $isValidTerms) {
                $errors['terms'][] = "{$head->invoice_number} ({$head->terms})";
            }
        }

        // 4. Check Invoice Exists in RCM
        $invoiceNumbers = $heads->pluck('invoice_number')->unique()->filter();
        
        // Reset unique flag first
        SalesInvoiceHead::whereIn('id', $ids)->update(['is_invoice_unique' => true]);

        try {
            $existingInRcm = SqlServerSalesInvoiceHead::whereIn('invoice_number', $invoiceNumbers)
                ->pluck('invoice_number')
                ->toArray();
            
            if (! empty($existingInRcm)) {
                SalesInvoiceHead::whereIn('invoice_number', $existingInRcm)
                    ->whereIn('id', $ids) // Ensure we only update what we are checking
                    ->update(['is_invoice_unique' => false]);
                    
                $errors['duplicate'] = $existingInRcm;
            }
        } catch (\Throwable $e) {
            // Ignore DB check fail? Or Flag all?
            // Safer to flag error
            $errors['duplicate'][] = "DB Check Failed";
        }

        return $errors;
    }

    private function generateOrGetInvImpCode(string $invoiceNumber): string
    {
        // 1. Check if invoice already exists in SQL Server
        $existing = SqlServerSalesInvoiceHead::where('invoice_number', $invoiceNumber)->first();
        if ($existing && $existing->invimp_code) {
            return $existing->invimp_code;
        }

        // 2. Generate New Code
        $prefix = 'INV-' . date('Ym') . '-'; // INV-202512-
        
        // Get latest code matching prefix
        $latest = SqlServerSalesInvoiceHead::where('invimp_code', 'like', $prefix . '%')
            ->orderBy('invimp_code', 'desc')
            ->first();

        if ($latest) {
            // Extract sequence number
            $lastSequence = (int) substr($latest->invimp_code, strlen($prefix));
            $newSequence = $lastSequence + 1;
        } else {
            $newSequence = 1;
        }

        return $prefix . str_pad($newSequence, 5, '0', STR_PAD_LEFT);
    }

    private function parseDiscountPercentage(?string $state): float
    {
        if ($state === null || trim($state) === '') {
            return 0;
        }

        $state = trim($state);

        // Kalau ada tanda "+", misal: "0+2+0.5"
        if (str_contains($state, '+')) {
            $parts = preg_split('/\s*\+\s*/', $state);
            $sum = 0;

            foreach ($parts as $part) {
                if ($part === null || trim($part) === '') {
                    continue;
                }
                // ganti koma ke titik kalau ada
                $sum += (float) str_replace(',', '.', $part);
            }

            return $sum;
        }

        // Hanya satu angka
        return (float) str_replace(',', '.', $state);
    }
}
