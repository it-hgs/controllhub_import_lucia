<?php

namespace App\Services;

use App\Models\SoHead;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SoInvoiceService
{
    /**
     * Process SO dan kirim ke jalur invoice (so_invoice_h/d)
     * 
     * @param string $soNumber
     * @return array
     */
    public function processSoToInvoice(string $soNumber): array
    {
        try {
            DB::beginTransaction();

            // 1. Ambil data SO dari so_heads (accept 'pending' or 'sent' status)
            $soItems = SoHead::where('so_number', $soNumber)
                ->whereIn('upload_status', ['pending', 'sent'])
                ->get();

            if ($soItems->isEmpty()) {
                throw new \Exception("SO {$soNumber} tidak ditemukan atau sudah diproses");
            }

            // 2. Group data untuk header
            $firstRow = $soItems->first();
            $headerData = $this->prepareHeaderData($firstRow, $soItems);

            // 3. Generate order_code_h
            $orderCodeH = $this->generateOrderCodeH($firstRow);
            $headerData['order_code_h'] = $orderCodeH;

            // 3a. Generate invoice_number (format: INV-{areacode}-{YYMMDD}-{Number})
            $invoiceNumber = $this->generateInvoiceNumberForNewOrder($firstRow);
            $headerData['invoice_number'] = $invoiceNumber;
            $headerData['invoice_date'] = now();
            $headerData['invoice_status'] = 'GENERATED';
            $headerData['invoice_generated_at'] = now();

            // 4. Insert ke so_invoice_h
            $invoiceHeaderId = DB::table('so_invoice_h')->insertGetId($headerData);

            // 5. Insert detail (per SKU) ke so_invoice_d
            $lineNumber = 1;
            foreach ($soItems as $item) {
                $orderCodeD = $orderCodeH . '-' . str_pad($lineNumber, 3, '0', STR_PAD_LEFT);
                
                $detailData = $this->prepareDetailData($item, $invoiceHeaderId, $orderCodeH, $orderCodeD, $lineNumber);
                DB::table('so_invoice_d')->insert($detailData);
                
                $lineNumber++;
            }

            // 6. Update so_heads status
            SoHead::where('so_number', $soNumber)
                ->update([
                    'upload_status' => 'sent_to_invoice',
                    'uploaded_at' => now(),
                    'upload_message' => "Sent to invoice path: {$orderCodeH}",
                ]);

            DB::commit();

            return [
                'success' => true,
                'message' => "SO {$soNumber} berhasil diproses ke jalur invoice",
                'order_code_h' => $orderCodeH,
                'invoice_header_id' => $invoiceHeaderId,
                'total_items' => $soItems->count(),
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("SoInvoiceService Error: {$e->getMessage()}", [
                'so_number' => $soNumber,
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Prepare data untuk so_invoice_h (header)
     */
    protected function prepareHeaderData($firstRow, $soItems): array
    {
        // Calculate totals dari semua items
        $totalQuantity = $soItems->sum('order_quantity');
        $totalAmount = $soItems->sum('order_amt');
        $taxAmount = $soItems->sum('tax_amt') ?: ($totalAmount * 0.11); // Gunakan tax dari import, fallback PPN 11%
        $grandTotal = $totalAmount + $taxAmount;

        return [
            'so_number' => $firstRow->so_number,
            'retailer_code' => $firstRow->retailer_code,
            'business_name' => $firstRow->business_name,
            'so_date' => $firstRow->so_date,
            
            // Sales & Area
            'sr_code' => $firstRow->sr_code,
            'sr_name' => $firstRow->sr_name,
            'route' => $firstRow->route,
            'name' => $firstRow->name,
            'rec_areacode' => $firstRow->rec_areacode,
            'branch' => null, // Bisa diisi jika ada mapping area → branch
            
            // Categories
            'cat1' => $firstRow->cat1,
            'cat2' => $firstRow->cat2,
            'category' => $firstRow->category,
            'so_status' => $firstRow->so_status,
            
            // Payment & Unit Bisnis (0=Cash, 12=Credit terms)
            'payment_method' => $firstRow->payment_method ?? 0,
            'preferred_unit_bisnis' => $firstRow->preferred_unit_bisnis ?? 'Heinz',
            
            // Totals
            'total_items' => $soItems->count(),
            'total_quantity' => $totalQuantity,
            'total_amount' => $totalAmount,
            'tax_amount' => $taxAmount,
            'grand_total' => $grandTotal,
            
            // Status - Default values
            'approval_status' => 'PENDING',
            'invoice_status' => 'NOT_GENERATED',
            'sync_status' => 'NOT_SYNCED',
            'sync_attempts' => 0,
            
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Prepare data untuk so_invoice_d (detail per SKU)
     */
    protected function prepareDetailData($item, $invoiceHeaderId, $orderCodeH, $orderCodeD, $lineNumber): array
    {
        $quantity = $item->order_quantity ?? 0;
        $unitPrice = $quantity > 0 ? ($item->order_amt / $quantity) : 0;
        $lineSubtotal = $unitPrice * $quantity;
        $discount = $item->invoice_discount ?? 0;
        $lineTotal = $lineSubtotal - $discount;

        return [
            'so_invoice_h_id' => $invoiceHeaderId,
            'so_number' => $item->so_number,
            'order_code_h' => $orderCodeH,
            'order_code_d' => $orderCodeD,
            'line_number' => $lineNumber,
            
            // Product (gunakan data ASLI dari CSV, tidak ada perubahan)
            'sku' => $item->principal_stock_keeping_unit,
            'principal_stock_keeping_unit' => $item->principal_stock_keeping_unit,
            'product_business_group' => $item->product_business_group,
            'description' => $item->description,
            
            // ALL Quantity & Amount fields from SO Head (untuk export)
            'order_quantity' => $item->order_quantity,
            'order_amt' => $item->order_amt,
            'confirmed_quantity' => $item->confirmed_quantity,
            'confirmed_amt' => $item->confirmed_amt,
            'picked_quantity' => $item->picked_quantity,
            'picked_amt' => $item->picked_amt,
            'packed_quantity' => $item->packed_quantity,
            'packed_amt' => $item->packed_amt,
            'delivered_quantity' => $item->delivered_quantity,
            'invoice_amt' => $item->invoice_amt,
            'sales_before_tax_amt' => $item->sales_before_tax_amt,
            'tax_amt' => $item->tax_amt,
            'invoice_discount' => $item->invoice_discount,
            'category' => $item->category,
            
            // Calculated Pricing (untuk display/RCM)
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'line_subtotal' => $lineSubtotal,
            'discount' => $discount,
            'line_total' => $lineTotal,
            
            // Stock & Unit Bisnis
            'unit_bisnis' => $item->preferred_unit_bisnis ?? 'Heinz',
            'available_stock' => $item->available_stock,
            
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Generate order_code_h seperti: TGU0011-TOr-202512-0062
     * Format: {area}-TOr-{YYYYMM}-{sequence}
     */
    protected function generateOrderCodeH($firstRow): string
    {
        $areaCode = $firstRow->rec_areacode ?? 'TGU0011';
        $yearMonth = now()->format('Ym'); // 202602
        
        // Get sequence number untuk bulan ini
        $lastOrder = DB::table('so_invoice_h')
            ->where('order_code_h', 'like', "{$areaCode}-TOr-{$yearMonth}-%")
            ->orderBy('order_code_h', 'desc')
            ->value('order_code_h');
        
        if ($lastOrder) {
            // Extract sequence dari last order: TGU0011-TOr-202602-0062 → 0062
            $parts = explode('-', $lastOrder);
            $lastSequence = (int) end($parts);
            $sequence = $lastSequence + 1;
        } else {
            $sequence = 1;
        }
        
        // Format: TGU0011-TOr-202602-0001
        return sprintf('%s-TOr-%s-%04d', $areaCode, $yearMonth, $sequence);
    }

    /**
     * Generate invoice_number dengan format: INV-{areacode}-{YYMMDD}-{Number}
     * Contoh: INV-TGU0011-260203-0001
     */
    protected function generateInvoiceNumberForNewOrder($firstRow): string
    {
        $areaCode = $firstRow->rec_areacode ?? 'TGU0011';
        $dateCode = now()->format('ymd'); // 260203 (YY-MM-DD)
        
        // Get sequence number untuk hari ini
        $lastInvoice = DB::table('so_invoice_h')
            ->where('invoice_number', 'like', "INV-{$areaCode}-{$dateCode}-%")
            ->orderBy('invoice_number', 'desc')
            ->value('invoice_number');
        
        if ($lastInvoice) {
            // Extract sequence dari last invoice: INV-TGU0011-260203-0001 → 0001
            $parts = explode('-', $lastInvoice);
            $lastSequence = (int) end($parts);
            $sequence = $lastSequence + 1;
        } else {
            $sequence = 1;
        }
        
        // Format: INV-TGU0011-260203-0001
        return sprintf('INV-%s-%s-%04d', $areaCode, $dateCode, $sequence);
    }

    /**
     * Batch process multiple SO
     * 
     * @param array $soNumbers
     * @return array
     */
    public function batchProcessToInvoice(array $soNumbers): array
    {
        $results = [
            'success' => [],
            'failed' => [],
        ];

        foreach ($soNumbers as $soNumber) {
            $result = $this->processSoToInvoice($soNumber);
            
            if ($result['success']) {
                $results['success'][] = [
                    'so_number' => $soNumber,
                    'order_code_h' => $result['order_code_h'],
                ];
            } else {
                $results['failed'][] = [
                    'so_number' => $soNumber,
                    'error' => $result['message'],
                ];
            }
        }

        return $results;
    }

    /**
     * Get invoice data by so_number
     */
    public function getInvoiceBySoNumber(string $soNumber): ?array
    {
        $header = DB::table('so_invoice_h')
            ->where('so_number', $soNumber)
            ->first();

        if (!$header) {
            return null;
        }

        $details = DB::table('so_invoice_d')
            ->where('so_invoice_h_id', $header->id)
            ->orderBy('line_number')
            ->get();

        return [
            'header' => $header,
            'details' => $details,
        ];
    }

    /**
     * Get invoice data by order_code_h
     */
    public function getInvoiceByOrderCode(string $orderCodeH): ?array
    {
        $header = DB::table('so_invoice_h')
            ->where('order_code_h', $orderCodeH)
            ->first();

        if (!$header) {
            return null;
        }

        $details = DB::table('so_invoice_d')
            ->where('order_code_h', $orderCodeH)
            ->orderBy('line_number')
            ->get();

        return [
            'header' => $header,
            'details' => $details,
        ];
    }

    /**
     * Update approval status
     */
    public function updateApprovalStatus(string $orderCodeH, string $status, ?int $approvedBy = null, ?string $notes = null): bool
    {
        $updateData = [
            'approval_status' => $status,
            'updated_at' => now(),
        ];

        if ($status === 'APPROVED' && $approvedBy) {
            $updateData['approved_by'] = $approvedBy;
            $updateData['approved_at'] = now();
            $updateData['approval_notes'] = $notes;
        }

        return DB::table('so_invoice_h')
            ->where('order_code_h', $orderCodeH)
            ->update($updateData) > 0;
    }

    /**
     * Generate invoice number and update status
     */
    public function generateInvoiceNumber(string $orderCodeH): array
    {
        try {
            // Generate invoice number format: INV-{area}-{YYYYMMDD}-{seq}
            $header = DB::table('so_invoice_h')
                ->where('order_code_h', $orderCodeH)
                ->first();

            if (!$header) {
                throw new \Exception("Order {$orderCodeH} tidak ditemukan");
            }

            if ($header->invoice_status === 'GENERATED') {
                return [
                    'success' => true,
                    'message' => 'Invoice sudah di-generate',
                    'invoice_number' => $header->invoice_number,
                ];
            }

            // Extract area dari order_code_h
            $parts = explode('-', $orderCodeH);
            $area = $parts[0];
            $date = now()->format('Ymd');
            
            // Get last invoice number untuk hari ini
            $lastInvoice = DB::table('so_invoice_h')
                ->where('invoice_number', 'like', "INV-{$area}-{$date}-%")
                ->orderBy('invoice_number', 'desc')
                ->value('invoice_number');
            
            if ($lastInvoice) {
                $lastSeq = (int) substr($lastInvoice, -4);
                $seq = $lastSeq + 1;
            } else {
                $seq = 1;
            }
            
            $invoiceNumber = sprintf('INV-%s-%s-%04d', $area, $date, $seq);
            
            // Update invoice info
            DB::table('so_invoice_h')
                ->where('order_code_h', $orderCodeH)
                ->update([
                    'invoice_status' => 'GENERATED',
                    'invoice_number' => $invoiceNumber,
                    'invoice_date' => now(),
                    'invoice_generated_at' => now(),
                    'updated_at' => now(),
                ]);

            return [
                'success' => true,
                'message' => 'Invoice berhasil di-generate',
                'invoice_number' => $invoiceNumber,
            ];

        } catch (\Exception $e) {
            Log::error("Generate Invoice Error: {$e->getMessage()}", [
                'order_code_h' => $orderCodeH,
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
