---
description: "Use when working with business logic services, sync services, validation services, or RCM integration. Covers SalesInvoiceSyncService, InvoiceRcmSyncService, CustomerSyncService."
applyTo: "**/Services/**"
---

# Services Layer Guidelines

## Service Categories

| Category | Services |
|----------|----------|
| **Sync** | `SalesInvoiceSyncService`, `SoSyncService`, `CustomerSyncService`, `StockSyncService` |
| **Import** | `VendorSalesOrderImporterService`, `CustomerImportService`, `LuciaDraftImportService` |
| **Validation** | `InvoiceSyncValidationService`, `VendorSoValidationService`, `LuciaDraftValidationService` |

## Key Patterns

### Strict Insert-Only
```php
DB::connection('sqlsrv_tgu')->transaction(function () use ($record) {
    // Re-check inside transaction (race condition protection)
    if ($this->existsInRcm($record->invoice_number)) {
        throw new \Exception('Already exists');
    }
    SqlServerModel::create([...]);
});
```

### Validation Pattern
```php
public function validateAndFlag(Collection $records): array
{
    $errors = ['integrity' => [], 'retailer' => [], 'terms' => [], 'unique' => []];
    
    foreach ($records as $record) {
        if (!$record->details()->exists()) $errors['integrity'][] = $record->id;
        if (!Retailer::on('sqlsrv_tgu')->where('code', $record->retailer_code)->exists()) {
            $errors['retailer'][] = $record->id;
        }
        $record->update(['is_retailer_valid' => empty($errors['retailer'])]);
    }
    return $errors;
}
```

## Error Handling

- Log all sync errors with context
- Return structured error arrays `['success' => bool, 'errors' => []]`
- Never throw generic exceptions

## Lucia Draft Services (SQL Server Direct)

### `LuciaDraftImportService`

Import CSV langsung ke SQL Server (`dome_lucia_import_draft_h/d`).

```php
$service = new LuciaDraftImportService();

// Import header + detail
$result = $service->importBoth($headerFile, $detailFile, $areaCode, $sourceFolder);

// Import header only
$result = $service->importHeader($file, $areaCode, $sourceFolder);

// Import detail only
$result = $service->importDetail($file);
```

### `LuciaDraftValidationService`

Validasi SO draft di SQL Server sebelum sync ke RCM.

**Validasi:**
1. **Retailer** - Cek kode toko di `tgu_ms_retailer`
2. **SKU** - Cek SKU di `tgu_ms_product_Business`
3. **Stock** - Cek stok di `temp_stock_sku`
4. **Duplicate SO** - Cek di `TGU_tr_ordertake_sales_h`
5. **Gantungan AR** - Cek invoice belum bayar

```php
$service = new LuciaDraftValidationService();

// Validate single
$result = $service->validateSingle($draft);

// Validate by batch
$result = $service->validateByBatch('LUC-20260407-1');

// Get summary
$summary = $service->getValidationSummary('LUC-20260407-1');
```
