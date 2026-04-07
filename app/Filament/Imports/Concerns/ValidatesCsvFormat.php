<?php

namespace App\Filament\Imports\Concerns;

use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;

/**
 * Trait untuk validasi format CSV sebelum import
 * 
 * Gunakan trait ini di Importer untuk memastikan format CSV
 * sesuai dengan yang diharapkan. Jika format berubah,
 * import akan ditolak dengan peringatan.
 * 
 * Usage:
 * ```php
 * class MyImporter extends Importer
 * {
 *     use ValidatesCsvFormat;
 *     
 *     protected static function getCsvFormatKey(): string
 *     {
 *         return 'vendor_sales_order_h';
 *     }
 * }
 * ```
 */
trait ValidatesCsvFormat
{
    /**
     * Get the config key for this importer's CSV format
     * Override this in your importer class
     */
    protected static function getCsvFormatKey(): string
    {
        return '';
    }

    /**
     * Validate CSV headers against expected format
     * 
     * @param array $headers Array of header names from the CSV
     * @return array ['valid' => bool, 'errors' => array, 'warnings' => array]
     */
    public static function validateCsvHeaders(array $headers): array
    {
        $formatKey = static::getCsvFormatKey();
        if (empty($formatKey)) {
            return ['valid' => true, 'errors' => [], 'warnings' => []];
        }

        $config = config("csv_formats.{$formatKey}");
        $validationConfig = config('csv_formats.validation', []);

        if (!$config || !isset($config['required_columns'])) {
            return ['valid' => true, 'errors' => [], 'warnings' => []];
        }

        $errors = [];
        $warnings = [];

        // Normalize headers
        $normalizedHeaders = array_map(function ($h) use ($validationConfig) {
            $h = $validationConfig['trim_headers'] ?? true ? trim($h) : $h;
            $h = $validationConfig['case_insensitive'] ?? true ? strtolower($h) : $h;
            return $h;
        }, $headers);

        // Normalize expected columns
        $expectedColumns = array_map(function ($c) use ($validationConfig) {
            return $validationConfig['case_insensitive'] ?? true ? strtolower($c) : $c;
        }, $config['required_columns']);

        // Check for missing columns
        $missingColumns = array_diff($expectedColumns, $normalizedHeaders);
        if (!empty($missingColumns)) {
            $errors[] = sprintf(
                'Kolom yang hilang: %s',
                implode(', ', $missingColumns)
            );
        }

        // Check for extra columns (warning only)
        $extraColumns = array_diff($normalizedHeaders, $expectedColumns);
        if (!empty($extraColumns) && !($validationConfig['allow_extra_columns'] ?? true)) {
            $warnings[] = sprintf(
                'Kolom tambahan tidak dikenal: %s',
                implode(', ', $extraColumns)
            );
        }

        // Check column order if strict_order is enabled
        if ($config['strict_order'] ?? false) {
            $orderedCheck = true;
            foreach ($expectedColumns as $index => $column) {
                if (!isset($normalizedHeaders[$index]) || $normalizedHeaders[$index] !== $column) {
                    $orderedCheck = false;
                    break;
                }
            }
            if (!$orderedCheck) {
                $warnings[] = 'Urutan kolom tidak sesuai dengan format standar';
            }
        }

        // Log mismatch if configured
        if (($validationConfig['log_mismatches'] ?? true) && !empty($errors)) {
            Log::warning("CSV Format Mismatch for {$formatKey}", [
                'expected' => $expectedColumns,
                'received' => $normalizedHeaders,
                'missing' => $missingColumns,
                'extra' => $extraColumns,
                'config_version' => $config['version'] ?? 'unknown',
            ]);
        }

        $isValid = empty($errors);

        return [
            'valid' => $isValid,
            'errors' => $errors,
            'warnings' => $warnings,
            'format_name' => $config['name'] ?? $formatKey,
            'format_version' => $config['version'] ?? 'unknown',
            'expected_columns' => $config['required_columns'],
            'received_columns' => $headers,
        ];
    }

    /**
     * Get expected headers for documentation/display
     */
    public static function getExpectedHeaders(): array
    {
        $formatKey = static::getCsvFormatKey();
        if (empty($formatKey)) {
            return [];
        }

        $config = config("csv_formats.{$formatKey}");
        return $config['required_columns'] ?? [];
    }

    /**
     * Get format info for display
     */
    public static function getFormatInfo(): array
    {
        $formatKey = static::getCsvFormatKey();
        if (empty($formatKey)) {
            return [];
        }

        $config = config("csv_formats.{$formatKey}", []);
        return [
            'name' => $config['name'] ?? 'Unknown',
            'version' => $config['version'] ?? 'unknown',
            'file_pattern' => $config['file_pattern'] ?? '*',
            'last_verified' => $config['last_verified'] ?? 'unknown',
            'column_count' => count($config['required_columns'] ?? []),
        ];
    }

    /**
     * Create validation error notification
     */
    protected function notifyFormatMismatch(array $validation): void
    {
        $errors = $validation['errors'] ?? [];
        $warnings = $validation['warnings'] ?? [];

        $body = "Format CSV tidak sesuai dengan format standar.\n\n";
        
        if (!empty($errors)) {
            $body .= "**Errors:**\n" . implode("\n", array_map(fn($e) => "- {$e}", $errors));
        }
        
        if (!empty($warnings)) {
            $body .= "\n\n**Warnings:**\n" . implode("\n", array_map(fn($w) => "- {$w}", $warnings));
        }

        $body .= "\n\n**Expected format:** " . ($validation['format_name'] ?? 'Unknown');
        $body .= " (v" . ($validation['format_version'] ?? '?') . ")";

        Notification::make()
            ->title('⚠️ CSV Format Mismatch')
            ->body($body)
            ->danger()
            ->persistent()
            ->send();
    }
}
