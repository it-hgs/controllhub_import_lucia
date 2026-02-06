<?php

namespace App\Filament\Imports\Concerns;

/**
 * Trait untuk menangani CSV header yang memiliki spasi
 * Secara otomatis trim whitespace dari nama kolom CSV
 */
trait TrimsColumnNames
{
    /**
     * Get column names with trimmed whitespace
     * Override this in the importer to customize column name processing
     */
    public static function getColumnGuessesWithTrimmedVariants(array $guesses): array
    {
        $result = [];
        foreach ($guesses as $guess) {
            $result[] = $guess;
            $result[] = ' ' . $guess;
            $result[] = $guess . ' ';
            $result[] = ' ' . $guess . ' ';
        }
        return array_unique($result);
    }

    /**
     * Normalize data keys by trimming whitespace
     */
    protected function normalizeDataKeys(array $data): array
    {
        $normalized = [];
        foreach ($data as $key => $value) {
            $normalizedKey = trim((string) $key);
            $normalized[$normalizedKey] = $value;
        }
        return $normalized;
    }
}
