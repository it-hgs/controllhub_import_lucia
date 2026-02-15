<?php

namespace App\Services;

use App\Models\VendorSalesOrderH;
use App\Models\VendorSalesOrderD;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VendorSalesOrderImporterService
{
    protected function detectDelimiter(string $line): string
    {
        $delimiters = [';', ',', "\t", '|'];
        $counts = [];

        foreach ($delimiters as $delimiter) {
            $counts[$delimiter] = substr_count($line, $delimiter);
        }

        if ($counts[';'] > 0) {
            return ';';
        }

        arsort($counts);
        $detected = array_key_first($counts);

        return $counts[$detected] > 0 ? $detected : ',';
    }

    protected function parseNumericValue(?string $value): float
    {
        if ($value === null || trim($value) === '' || trim($value) === '-') {
            return 0.0;
        }

        $value = trim($value);

        if ($value === '-' || preg_match('/^-\s*$/', $value)) {
            return 0.0;
        }

        if (preg_match('/^\d{1,3}(\.\d{3})*(,\d+)?$/', $value)) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } elseif (preg_match('/^\d{1,3}(,\d{3})*(\.\d+)?$/', $value)) {
            $value = str_replace(',', '', $value);
        }

        return (float) $value;
    }

    protected function parseDate(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        $formats = [
            'd/m/Y H.i',
            'd/m/Y H:i',
            'd/m/Y',
            'Y-m-d H:i:s',
            'Y-m-d',
            'd-m-Y',
        ];

        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date !== false) {
                return $date->format('Y-m-d');
            }
        }

        $timestamp = strtotime($value);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }

        return null;
    }

    protected function parseDateTime(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        $formats = [
            'd/m/Y H.i',
            'd/m/Y H:i',
            'd/m/Y',
            'Y-m-d H:i:s',
            'Y-m-d',
            'd-m-Y',
        ];

        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date !== false) {
                return $date->format('Y-m-d H:i:s');
            }
        }

        $timestamp = strtotime($value);
        if ($timestamp !== false) {
            return date('Y-m-d H:i:s', $timestamp);
        }

        return null;
    }

    protected function normalizeHeaders(array $headers): array
    {
        return array_map(function ($h) {
            return strtolower(trim($h));
        }, $headers);
    }

    protected function getMappedValue(array $data, array $candidates): ?string
    {
        foreach ($candidates as $key) {
            $key = strtolower(trim($key));
            if (array_key_exists($key, $data)) {
                return $data[$key];
            }
        }

        return null;
    }

    protected function getHeaderMapping(): array
    {
        return [
            'site_code' => [
                'site_code', 'site', 'sitecode', 'site code', 'kode_site', 'kode site', 'outlet', 'store_code', 'storecode',
            ],
            'sales_order_number' => [
                'sales_order_number', 'so_number', 'order_number', 'so number', 'sales order number', 'no_so', 'nomor_so',
                'so', 'order_no', 'salesordernumber', 'ordernumber', 'po_number', 'ponumber',
            ],
            'type' => ['type', 'tipe', 'order_type', 'jenis', 'kategori', 'ordertype'],
            'auxiliary_number' => [
                'auxiliary_number', 'aux_number', 'auxiliarynumber', 'auxnumber', 'reference', 'ref_no', 'refno', 'reference_number',
            ],
            'company_code' => [
                'company_code', 'companycode', 'company', 'kode_perusahaan', 'corp_code', 'corpcode', 'branch_code', 'branchcode',
            ],
            'customer_purchase_order_number' => [
                'customer_purchase_order_number', 'po_number', 'ponumber', 'customerpurchaseordernumber', 'cust_po', 'custpo',
                'customer_po', 'customerpo', 'po_cust', 'pocust',
            ],
            'van_eod_number' => [
                'van_eod_number', 'vaneodnumber', 'van_eod', 'vaneod', 'eod_number', 'eodnumber', 'van_no', 'vanno',
            ],
            'cashbill_number' => [
                'cashbill_number', 'cashbillnumber', 'cashbill', 'cash_bill', 'bill_number', 'billnumber', 'nota', 'nota_number',
            ],
            'retailer_code' => [
                'retailer_code', 'retailer', 'customer_code', 'retailercode', 'customercode', 'cust_code', 'custcode', 'kode_pelanggan',
                'kode_toko', 'toko', 'outlet_code', 'outletcode',
            ],
            'sales_representative_code' => [
                'sales_representative_code', 'sr_code', 'salesman', 'srcode', 'salesrepresentativecode', 'sales_rep', 'salesrep',
                'salesman_code', 'salesmancode', 'kode_salesman',
            ],
            'order_date' => [
                'date', 'order_date', 'so_date', 'tanggal', 'orderdate', 'sodate', 'tanggal_order', 'tgl_order', 'tglorder',
                'transaction_date', 'transactiondate', 'trans_date',
            ],
            'terms' => [
                'terms', 'payment_terms', 'term', 'paymentterms', 'jatuh_tempo', 'top', 'term_of_payment', 'termofpayment',
                'credit_term', 'creditterm', 'tenor',
            ],
            'remarks' => [
                'remarks', 'remark', 'notes', 'catatan', 'note', 'keterangan', 'description', 'desc', 'memo', 'comment',
            ],
            'billing_retailer_code' => [
                'billing_retailer_code', 'billingretailercode', 'billing_code', 'billingcode', 'bill_to', 'billto', 'bill_retailer',
            ],
            'invoice_discount' => [
                'invoice_discount', 'discount', 'invoicediscount', 'diskon', 'disc', 'potongan', 'header_discount', 'headerdiscount',
            ],
            'line_count' => [
                'line_count', 'total_lines', 'lines', 'linecount', 'totallines', 'jumlah_baris', 'item_count', 'itemcount', 'total_item',
            ],
            'net_value' => [
                'net_value', 'total', 'amount', 'nilai', 'netvalue', 'grand_total', 'grandtotal', 'total_amount', 'totalamount',
                'netto', 'nilai_netto', 'order_total', 'ordertotal',
            ],
            'vendor_status' => [
                'status', 'vendor_status', 'order_status', 'vendorstatus', 'orderstatus', 'so_status', 'sostatus', 'state',
            ],
            'vendor_last_updated_at' => [
                'last_updated_at', 'updated_at', 'last_update', 'lastupdatedat', 'updatedat', 'lastupdate', 'tanggal_update',
                'modified_at', 'modifiedat', 'modified', 'changed_at', 'timestamp',
            ],
        ];
    }

    protected function getDetailMapping(): array
    {
        return [
            'site_code' => [
                'site_code', 'site', 'sitecode', 'site code', 'kode_site', 'kode site', 'outlet', 'store_code',
            ],
            'sales_order_number' => [
                'sales_order_number', 'so_number', 'order_number', 'so number', 'sales order number', 'no_so', 'nomor_so',
                'so', 'order_no', 'salesordernumber', 'ordernumber', 'po_number', 'ponumber',
            ],
            'type' => ['type', 'tipe', 'order_type', 'jenis', 'kategori'],
            'line_number' => [
                'line_number', 'line', 'line_no', 'no', 'lineno', 'line no', 'nomor_baris', 'baris', 'row', 'row_number',
                'item_no', 'itemno', 'seq', 'sequence', 'linenumber',
            ],
            'stock_keeping_unit' => [
                'stock_keeping_unit', 'sku', 'product_code', 'item_code', 'kode_produk', 'kode_barang', 'barang', 'product', 'item',
                'stockkeepingunit', 'productcode', 'itemcode', 'material', 'material_code', 'kode_sku', 'sku_code', 'article',
            ],
            'unit_quantity' => [
                'unit_quantity', 'quantity', 'qty', 'jumlah', 'kuantitas', 'unitquantity', 'order_qty', 'orderqty', 'qtyorder',
                'qty_order', 'unit_qty', 'unitqty', 'amount', 'pcs',
            ],
            'unit' => [
                'unit', 'uom', 'satuan', 'unit_of_measure', 'unitofmeasure', 'measure', 'kemasan', 'packaging', 'pack', 'units',
            ],
            'eaches_quantity' => [
                'eaches_quantity', 'eaches', 'pcs', 'pieces', 'eachesquantity', 'qty_pcs', 'pcs_qty', 'each_qty', 'satuan_kecil',
            ],
            'unit_price' => [
                'unit_price', 'price', 'harga', 'unitprice', 'harga_satuan', 'price_unit', 'priceunit', 'cost', 'harga_unit', 'nilai_satuan',
            ],
            'gross_value' => [
                'gross_value', 'gross', 'subtotal', 'grossvalue', 'bruto', 'nilai_bruto', 'total_gross', 'gross_total',
                'nilai_kotor', 'amount', 'total', 'line_amount', 'lineamount',
            ],
            'discount_percentage' => [
                'discount_percentage', 'discount', 'disc', 'discountpercentage', 'diskon', 'potongan', 'disc_pct', 'discount_pct',
                'discpct', 'persen_diskon', 'diskon_persen',
            ],
            'line_net_value' => [
                'line_net_value', 'net_value', 'line_total', 'total', 'linenetvalue', 'netvalue', 'netto', 'nilai_netto',
                'nilai_bersih', 'net_amount', 'netamount', 'linetotal', 'line_amount', 'subtotal_net', 'net',
            ],
            'vendor_last_updated_at' => [
                'last_updated_at', 'updated_at', 'last_update', 'lastupdatedat', 'updatedat', 'lastupdate', 'tanggal_update',
                'modified_at', 'modifiedat', 'modified', 'changed_at', 'timestamp',
            ],
        ];
    }

    public function importHeaderCsv(string $filePath, ?string $areaCode = null, ?string $unitBisnis = 'Heinz', ?string $filename = null): array
    {
        $imported = 0;
        $updated = 0;
        $errors = [];
        
        // Extract filename from path if not provided
        if (empty($filename)) {
            $filename = basename($filePath);
        }

        try {
            $file = fopen($filePath, 'r');
            if ($file === false) {
                throw new \Exception("Cannot open file: $filePath");
            }

            $firstLine = fgets($file);
            rewind($file);
            $delimiter = $this->detectDelimiter($firstLine);

            $headers = fgetcsv($file, 0, $delimiter);
            if ($headers === false) {
                throw new \Exception("Cannot read CSV headers");
            }

            $headers = $this->normalizeHeaders($headers);
            $mapping = $this->getHeaderMapping();
            $userId = Auth::id();

            $comCode = null;
            if (!empty($areaCode)) {
                try {
                    $cabang = \App\Models\SqlServer\MsCabang::where('cab_code', $areaCode)->first();
                    if ($cabang) {
                        $comCode = $cabang->cab_desc;
                    }
                } catch (\Throwable $e) {
                    $comCode = null;
                }
            }

            DB::beginTransaction();

            $lineNumber = 1;
            while (($row = fgetcsv($file, 0, $delimiter)) !== false) {
                $lineNumber++;

                try {
                    if (count($headers) !== count($row)) {
                        $errors[] = "Line $lineNumber: Column count mismatch";
                        continue;
                    }

                    $raw = array_combine($headers, $row);
                    $data = [];
                    foreach ($raw as $key => $value) {
                        $data[strtolower(trim($key))] = is_string($value) ? trim($value) : $value;
                    }

                    $soNumber = $this->getMappedValue($data, $mapping['sales_order_number']);
                    if (empty($soNumber)) {
                        $errors[] = "Line $lineNumber: sales_order_number kosong";
                        continue;
                    }

                    $record = VendorSalesOrderH::firstOrNew([
                        'user_id' => $userId,
                        'sales_order_number' => $soNumber,
                    ]);

                    $orderDate = $this->parseDate($this->getMappedValue($data, $mapping['order_date']));
                    $lastUpdated = $this->parseDateTime($this->getMappedValue($data, $mapping['vendor_last_updated_at']));

                    $termsValue = $this->getMappedValue($data, $mapping['terms']);
                    $terms = (int) ($termsValue ?? 0);

                    $record->fill([
                        'site_code' => $this->getMappedValue($data, $mapping['site_code']) ?? $record->site_code,
                        'sales_order_number' => $soNumber,
                        'type' => $this->getMappedValue($data, $mapping['type']),
                        'auxiliary_number' => $this->getMappedValue($data, $mapping['auxiliary_number']),
                        'company_code' => $this->getMappedValue($data, $mapping['company_code']),
                        'customer_purchase_order_number' => $this->getMappedValue($data, $mapping['customer_purchase_order_number']),
                        'van_eod_number' => $this->getMappedValue($data, $mapping['van_eod_number']),
                        'cashbill_number' => $this->getMappedValue($data, $mapping['cashbill_number']),
                        'retailer_code' => $this->getMappedValue($data, $mapping['retailer_code']),
                        'sales_representative_code' => $this->getMappedValue($data, $mapping['sales_representative_code']),
                        'order_date' => $orderDate ?? $record->order_date,
                        'terms' => $terms,
                        'remarks' => $this->getMappedValue($data, $mapping['remarks']),
                        'billing_retailer_code' => $this->getMappedValue($data, $mapping['billing_retailer_code']),
                        'invoice_discount' => $this->parseNumericValue($this->getMappedValue($data, $mapping['invoice_discount'])),
                        'line_count' => (int) ($this->getMappedValue($data, $mapping['line_count']) ?? 0),
                        'net_value' => $this->parseNumericValue($this->getMappedValue($data, $mapping['net_value'])),
                        'vendor_status' => $this->getMappedValue($data, $mapping['vendor_status']),
                        'vendor_last_updated_at' => $lastUpdated,
                    ]);

                    if (empty($record->payment_method)) {
                        $record->payment_method = $terms == 0 ? '0' : '1';
                    }

                    if (!empty($areaCode) && empty($record->rec_areacode)) {
                        $record->rec_areacode = $areaCode;
                        $record->rec_comcode = $comCode;
                    }

                    // Set unit bisnis dari parameter atau default Heinz
                    if (empty($record->preferred_unit_bisnis)) {
                        $record->preferred_unit_bisnis = $unitBisnis ?? 'Heinz';
                    }

                    if (empty($record->upload_batch)) {
                        $record->upload_batch = 'BATCH-' . now()->format('YmdHis') . '-' . $userId;
                    }
                    if (empty($record->uploaded_at)) {
                        $record->uploaded_at = now();
                    }
                    
                    // Set import filename if not already set
                    if (empty($record->import_filename) && !empty($filename)) {
                        $record->import_filename = $filename;
                    }

                    $isNew = !$record->exists;
                    $record->save();

                    if ($isNew) {
                        $imported++;
                    } else {
                        $updated++;
                    }
                } catch (\Exception $e) {
                    $errors[] = "Line $lineNumber: " . $e->getMessage();
                    Log::error("Vendor SO Header CSV Import Error", [
                        'line' => $lineNumber,
                        'data' => $row ?? [],
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            fclose($file);
            DB::commit();

            return [
                'success' => true,
                'imported' => $imported,
                'updated' => $updated,
                'errors' => $errors,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Vendor SO Header CSV Import Failed", [
                'file' => $filePath,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'imported' => 0,
                'updated' => 0,
                'errors' => [$e->getMessage()],
            ];
        }
    }

    public function importDetailCsv(string $filePath, ?string $filename = null): array
    {
        $imported = 0;
        $updated = 0;
        $errors = [];
        
        // Extract filename from path if not provided
        if (empty($filename)) {
            $filename = basename($filePath);
        }

        try {
            $file = fopen($filePath, 'r');
            if ($file === false) {
                throw new \Exception("Cannot open file: $filePath");
            }

            $firstLine = fgets($file);
            rewind($file);
            $delimiter = $this->detectDelimiter($firstLine);

            $headers = fgetcsv($file, 0, $delimiter);
            if ($headers === false) {
                throw new \Exception("Cannot read CSV headers");
            }

            $headers = $this->normalizeHeaders($headers);
            $mapping = $this->getDetailMapping();
            $userId = Auth::id();

            DB::beginTransaction();

            $lineNumber = 1;
            while (($row = fgetcsv($file, 0, $delimiter)) !== false) {
                $lineNumber++;

                try {
                    if (count($headers) !== count($row)) {
                        $errors[] = "Line $lineNumber: Column count mismatch";
                        continue;
                    }

                    $raw = array_combine($headers, $row);
                    $data = [];
                    foreach ($raw as $key => $value) {
                        $data[strtolower(trim($key))] = is_string($value) ? trim($value) : $value;
                    }

                    $soNumber = $this->getMappedValue($data, $mapping['sales_order_number']);
                    $lineNoValue = $this->getMappedValue($data, $mapping['line_number']);
                    $lineNo = (int) ($lineNoValue ?? 0);

                    if (empty($soNumber)) {
                        $errors[] = "Line $lineNumber: sales_order_number kosong";
                        continue;
                    }

                    $header = VendorSalesOrderH::where('user_id', $userId)
                        ->where('sales_order_number', $soNumber)
                        ->first();

                    if (!$header) {
                        $errors[] = "Line $lineNumber: header tidak ditemukan untuk SO {$soNumber}";
                        continue;
                    }

                    $record = VendorSalesOrderD::firstOrNew([
                        'vendor_sales_order_h_id' => $header->id,
                        'line_number' => $lineNo,
                    ]);

                    $record->fill([
                        'site_code' => $this->getMappedValue($data, $mapping['site_code']) ?? $record->site_code,
                        'sales_order_number' => $soNumber,
                        'type' => $this->getMappedValue($data, $mapping['type']),
                        'line_number' => $lineNo,
                        'stock_keeping_unit' => $this->getMappedValue($data, $mapping['stock_keeping_unit']),
                        'unit_quantity' => $this->parseNumericValue($this->getMappedValue($data, $mapping['unit_quantity'])),
                        'unit' => $this->getMappedValue($data, $mapping['unit']),
                        'eaches_quantity' => $this->parseNumericValue($this->getMappedValue($data, $mapping['eaches_quantity'])),
                        'unit_price' => $this->parseNumericValue($this->getMappedValue($data, $mapping['unit_price'])),
                        'gross_value' => $this->parseNumericValue($this->getMappedValue($data, $mapping['gross_value'])),
                        'discount_percentage' => $this->parseNumericValue($this->getMappedValue($data, $mapping['discount_percentage'])),
                        'line_net_value' => $this->parseNumericValue($this->getMappedValue($data, $mapping['line_net_value'])),
                        'vendor_last_updated_at' => $this->parseDateTime($this->getMappedValue($data, $mapping['vendor_last_updated_at'])),
                    ]);
                    
                    // Set import filename if not already set
                    if (empty($record->import_filename) && !empty($filename)) {
                        $record->import_filename = $filename;
                    }

                    $isNew = !$record->exists;
                    $record->save();

                    if ($isNew) {
                        $imported++;
                    } else {
                        $updated++;
                    }
                } catch (\Exception $e) {
                    $errors[] = "Line $lineNumber: " . $e->getMessage();
                    Log::error("Vendor SO Detail CSV Import Error", [
                        'line' => $lineNumber,
                        'data' => $row ?? [],
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            fclose($file);
            DB::commit();

            return [
                'success' => true,
                'imported' => $imported,
                'updated' => $updated,
                'errors' => $errors,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Vendor SO Detail CSV Import Failed", [
                'file' => $filePath,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'imported' => 0,
                'updated' => 0,
                'errors' => [$e->getMessage()],
            ];
        }
    }
}
