<?php

namespace App\Services;

use App\Models\InvoiceCompareH;
use App\Models\InvoiceCompareD;
use App\Models\VendorSalesOrderH;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InvoiceCompareImporterService
{
    /**
     * Detect CSV delimiter from first line
     * Supports: semicolon (;), comma (,), tab, pipe (|)
     * Priority: semicolon > comma for safety (karena nilai numerik bisa pakai comma)
     */
    protected function detectDelimiter(string $line): string
    {
        // Priority order: semicolon first (safer for numeric data with comma decimals)
        $delimiters = [';', ',', "\t", '|'];
        $counts = [];
        
        foreach ($delimiters as $delimiter) {
            $counts[$delimiter] = substr_count($line, $delimiter);
        }
        
        // If semicolon exists, prefer it (safer for Indonesian/European format)
        if ($counts[';'] > 0) {
            return ';';
        }
        
        // Otherwise return delimiter with most occurrences
        arsort($counts);
        $detected = array_key_first($counts);
        
        return $counts[$detected] > 0 ? $detected : ',';
    }

    /**
     * Parse numeric value - handle various formats including "-" as 0
     */
    protected function parseNumericValue(?string $value): float
    {
        if ($value === null || trim($value) === '' || trim($value) === '-') {
            return 0.0;
        }
        
        $value = trim($value);
        
        // Remove thousand separators
        if (preg_match('/^\d{1,3}(\.\d{3})*(,\d+)?$/', $value)) {
            // Indonesian: 1.234.567,89
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } elseif (preg_match('/^\d{1,3}(,\d{3})*(\.\d+)?$/', $value)) {
            // US: 1,234,567.89
            $value = str_replace(',', '', $value);
        }
        
        return (float) $value;
    }

    /**
     * Parse date value - handle various formats
     */
    protected function parseDate(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        
        $value = trim($value);
        
        // Try various date formats
        $formats = [
            'd/m/Y H.i',    // 12/12/2025 20.35
            'd/m/Y H:i',    // 12/12/2025 20:35
            'd/m/Y',        // 12/12/2025
            'Y-m-d H:i:s',  // 2025-12-12 20:35:00
            'Y-m-d',        // 2025-12-12
            'd-m-Y',        // 12-12-2025
        ];
        
        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date !== false) {
                return $date->format('Y-m-d');
            }
        }
        
        // Fallback to strtotime
        $timestamp = strtotime($value);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }
        
        return null;
    }

    /**
     * Import Compare CSV Header file
     * 
     * Expected CSV columns:
     * - invoice_number
     * - sales_order_number
     * - retailer_code
     * - retailer_name
     * - distributor_code
     * - bill_to
     * - payer
     * - ship_to
     * - invoice_date
     * - delivery_date (or delivered_date)
     * - sold_to
     * - subtotal
     * - tax
     * - net_value
     * - discount (format: 0+2+0)
     */
    public function importHeaderCsv(string $filePath): array
    {
        $imported = 0;
        $updated = 0;
        $errors = [];

        try {
            $file = fopen($filePath, 'r');
            
            if ($file === false) {
                throw new \Exception("Cannot open file: $filePath");
            }

            // Detect delimiter from first line
            $firstLine = fgets($file);
            rewind($file);
            $delimiter = $this->detectDelimiter($firstLine);

            // Read header row with detected delimiter
            $headers = fgetcsv($file, 0, $delimiter);
            
            if ($headers === false) {
                throw new \Exception("Cannot read CSV headers");
            }

            // Normalize headers (lowercase, trim)
            $headers = array_map(function($h) {
                return strtolower(trim($h));
            }, $headers);

            DB::beginTransaction();

            $lineNumber = 1;
            while (($row = fgetcsv($file, 0, $delimiter)) !== false) {
                $lineNumber++;
                
                try {
                    // Create associative array from headers and row
                    if (count($headers) !== count($row)) {
                        $errors[] = "Line $lineNumber: Column count mismatch";
                        continue;
                    }
                    $data = array_combine($headers, $row);
                    
                    // Normalize date field names
                    if (isset($data['delivered_date']) && !isset($data['delivery_date'])) {
                        $data['delivery_date'] = $data['delivered_date'];
                    }
                    
                    // Map discount column name
                    $discountFormat = $data['discount'] ?? null;
                    
                    // Check if invoice already exists
                    $existing = InvoiceCompareH::where('invoice_number', $data['invoice_number'])->first();
                    
                    $compareData = [
                        'invoice_number' => $data['invoice_number'],
                        'sales_order_number' => $data['sales_order_number'] ?? null,
                        'retailer_code' => $data['retailer_code'] ?? null,
                        'retailer_name' => $data['retailer_name'] ?? $data['retailer_name'] ?? null,
                        'sales_representative_code' => $data['sales_representative_code'] ?? null,
                        'distributor_code' => $data['distributor_code'] ?? null,
                        'bill_to' => $data['bill_to'] ?? $data['billing_retailer_code'] ?? null,
                        'payer' => $data['payer'] ?? null,
                        'ship_to' => $data['ship_to'] ?? null,
                        'invoice_date' => $this->parseDate($data['invoice_date'] ?? null),
                        'delivery_date' => $this->parseDate($data['delivery_date'] ?? $data['delivered_date'] ?? null),
                        'sold_to' => $data['sold_to'] ?? null,
                        'terms' => $data['terms'] ?? null,
                        'subtotal' => $this->parseNumericValue($data['subtotal'] ?? $data['gross_value'] ?? null),
                        'tax' => $this->parseNumericValue($data['tax'] ?? null),
                        'net_value' => $this->parseNumericValue($data['net_value'] ?? null),
                        'discount_format' => $discountFormat ?? $data['invoice_discount'] ?? null,
                        'imported_at' => now(),
                    ];

                    if ($existing) {
                        $existing->update($compareData);
                        $updated++;
                    } else {
                        InvoiceCompareH::create($compareData);
                        $imported++;
                    }

                    // Update retailer_name in vendor_sales_order_h if sales_order_number matches
                    if (!empty($data['sales_order_number']) && !empty($data['retailer_name'])) {
                        VendorSalesOrderH::where('sales_order_number', $data['sales_order_number'])
                            ->update(['retailer_name' => $data['retailer_name']]);
                    }

                } catch (\Exception $e) {
                    $errors[] = "Line $lineNumber: " . $e->getMessage();
                    Log::error("Compare Header CSV Import Error", [
                        'line' => $lineNumber,
                        'data' => $row ?? [],
                        'error' => $e->getMessage()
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
            
            Log::error("Compare Header CSV Import Failed", [
                'file' => $filePath,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'imported' => 0,
                'updated' => 0,
                'errors' => [$e->getMessage()],
            ];
        }
    }

    /**
     * Import Compare CSV Detail file
     * 
     * Expected CSV columns (from actual CSV):
     * - site_code
     * - invoice_number
     * - type
     * - line_number
     * - distributor_stock_keeping_unit
     * - unit_quantity (mapped to quantity)
     * - unit (mapped to unit_of_measure)
     * - eaches_quantity
     * - unit_price
     * - gross_value (mapped to subtotal)
     * - discount_percentage (format: 0+2+0)
     * - net_value
     * - last_updated_at
     */
    public function importDetailCsv(string $filePath): array
    {
        $imported = 0;
        $updated = 0;
        $errors = [];

        try {
            $file = fopen($filePath, 'r');
            
            if ($file === false) {
                throw new \Exception("Cannot open file: $filePath");
            }

            // Detect delimiter from first line
            $firstLine = fgets($file);
            rewind($file);
            $delimiter = $this->detectDelimiter($firstLine);

            // Read header row with detected delimiter
            $headers = fgetcsv($file, 0, $delimiter);
            
            if ($headers === false) {
                throw new \Exception("Cannot read CSV headers");
            }

            // Normalize headers
            $headers = array_map(function($h) {
                return strtolower(trim($h));
            }, $headers);

            DB::beginTransaction();

            $lineNumber = 1;
            while (($row = fgetcsv($file, 0, $delimiter)) !== false) {
                $lineNumber++;
                
                try {
                    // Check column count
                    if (count($headers) !== count($row)) {
                        $errors[] = "Line $lineNumber: Column count mismatch";
                        continue;
                    }
                    $data = array_combine($headers, $row);
                    
                    // Check if detail already exists
                    $existing = InvoiceCompareD::where('invoice_number', $data['invoice_number'])
                        ->where('line_number', $data['line_number'])
                        ->first();
                    
                    $compareData = [
                        'invoice_number' => $data['invoice_number'],
                        'line_number' => intval($data['line_number']),
                        'distributor_stock_keeping_unit' => $data['distributor_stock_keeping_unit'] ?? $data['stock_keeping_unit'] ?? null,
                        'product_description' => $data['product_description'] ?? null,
                        'quantity' => intval($data['unit_quantity'] ?? $data['quantity'] ?? 0),
                        'unit_of_measure' => $data['unit'] ?? $data['unit_of_measure'] ?? null,
                        'unit_price' => $this->parseNumericValue($data['unit_price'] ?? null),
                        'subtotal' => $this->parseNumericValue($data['subtotal'] ?? $data['gross_value'] ?? null),
                        'tax' => $this->parseNumericValue($data['tax'] ?? null),
                        'net_value' => $this->parseNumericValue($data['net_value'] ?? null),
                        'discount_percentage' => $data['discount_percentage'] ?? $data['discount'] ?? null,
                    ];

                    if ($existing) {
                        $existing->update($compareData);
                        $updated++;
                    } else {
                        InvoiceCompareD::create($compareData);
                        $imported++;
                    }

                } catch (\Exception $e) {
                    $errors[] = "Line $lineNumber: " . $e->getMessage();
                    Log::error("Compare Detail CSV Import Error", [
                        'line' => $lineNumber,
                        'data' => $row ?? [],
                        'error' => $e->getMessage()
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
            
            Log::error("Compare Detail CSV Import Failed", [
                'file' => $filePath,
                'error' => $e->getMessage()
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
