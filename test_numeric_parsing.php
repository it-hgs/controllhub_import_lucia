<?php

/**
 * Test parsing numeric values dari format Indonesia/Eropa
 */

// Test cases
$testCases = [
    '9900,016003' => 9900.016003,      // Koma sebagai desimal
    '138000,0001' => 138000.0001,       // Koma sebagai desimal
    '167848,8' => 167848.8,             // Koma sebagai desimal
    '8918,93' => 8918.93,               // Koma sebagai desimal
    '981,08267' => 981.08267,           // Koma sebagai desimal
    '0' => 0,
    '' => null,
    '74250.12002' => 74250.12002,       // Titik sebagai desimal (format US)
    '1.234.567,89' => 1234567.89,       // Format dengan ribuan
    '1,234,567.89' => 1234567.89,       // Format US dengan ribuan
];

function parseNumericValue(?string $state, bool $asInteger = false): float|int|null
{
    if (empty($state) || $state === '') {
        return null;
    }

    $value = trim($state);
    
    // Jika tidak ada titik tapi ada koma, anggap koma sebagai desimal (format Indonesia/Eropa)
    if (strpos($value, '.') === false && strpos($value, ',') !== false) {
        // Ganti koma dengan titik
        $value = str_replace(',', '.', $value);
    } 
    // Jika ada keduanya, mungkin format 1.234.567,89 → hilangkan titik, ganti koma
    elseif (strpos($value, '.') !== false && strpos($value, ',') !== false) {
        // Cek posisi terakhir: jika koma di akhir = desimal separator
        $lastComma = strrpos($value, ',');
        $lastDot = strrpos($value, '.');
        
        if ($lastComma > $lastDot) {
            // Format: 1.234.567,89 (koma = desimal)
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } else {
            // Format: 1,234,567.89 (titik = desimal)
            $value = str_replace(',', '', $value);
        }
    }
    
    $numericValue = (float) $value;
    
    return $asInteger ? (int) $numericValue : $numericValue;
}

echo "=== TEST PARSING NUMERIC VALUES ===\n\n";
echo sprintf("%-20s | %-20s | %-20s | %s\n", 'Input', 'Expected', 'Result', 'Status');
echo str_repeat('-', 80) . "\n";

foreach ($testCases as $input => $expected) {
    $result = parseNumericValue($input === '' ? null : $input);
    $status = $result === $expected ? '✓ PASS' : '✗ FAIL';
    
    echo sprintf("%-20s | %-20s | %-20s | %s\n", 
        $input === '' ? '(empty)' : $input,
        $expected === null ? 'null' : $expected,
        $result === null ? 'null' : $result,
        $status
    );
}

echo "\n=== SELESAI ===\n";
