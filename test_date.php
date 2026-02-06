<?php

require 'vendor/autoload.php';

use Carbon\Carbon;

$dates = [
    '07/01/2026 20.35',  // last_updated_at format
    '05/01/2026',        // date format
];

echo "=== Testing Date Parsing (Fixed Version) ===\n\n";

foreach ($dates as $d) {
    echo "Input: '$d'\n";
    
    // New parsing logic (DD/MM/YYYY first)
    $result = null;
    $method = '';
    
    // Try DD/MM/YYYY H.i format first
    try {
        $result = Carbon::createFromFormat('d/m/Y H.i', $d)->format('Y-m-d H:i:s');
        $method = 'd/m/Y H.i';
    } catch (Exception $e) {
        // Try DD/MM/YYYY format
        try {
            $result = Carbon::createFromFormat('d/m/Y', $d)->format('Y-m-d H:i:s');
            $method = 'd/m/Y';
        } catch (Exception $e2) {
            // Fallback to Carbon::parse
            try {
                $result = Carbon::parse($d)->format('Y-m-d H:i:s');
                $method = 'Carbon::parse (fallback)';
            } catch (Exception $e3) {
                $result = 'FAILED';
                $method = 'none';
            }
        }
    }
    
    echo "  Method: $method\n";
    echo "  Result: $result\n\n";
}

echo "=== Verify Correct Dates ===\n";
echo "07/01/2026 20.35 should be: 2026-01-07 20:35:00 (7 Januari 2026)\n";
echo "05/01/2026 should be: 2026-01-05 00:00:00 (5 Januari 2026)\n";
