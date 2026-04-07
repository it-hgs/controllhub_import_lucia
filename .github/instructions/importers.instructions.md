---
description: "Use when working with CSV/Excel importers, Filament Import classes, or file upload handling. Covers SalesInvoice, VendorSalesOrder, Customer, PJP, SKU importers."
applyTo: "**/Imports/**"
---

# Filament Importer Guidelines

## Available Importers

| Importer | Model |
|----------|-------|
| `SalesInvoiceHeadImporter` | `SalesInvoiceHead` |
| `SalesInvoiceDetailImporter` | `SalesInvoiceDetail` |
| `VendorSalesOrderHImporter` | `VendorSalesOrderH` |
| `VendorSalesOrderDImporter` | `VendorSalesOrderD` |
| `CustomerImportImporter` | `CustomerImport` |
| `PjpAssignmentImporter` | `PjpAssignment` |
| `SkuReplacementImporter` | `SkuReplacement` |

## Key Patterns

### Upsert with Soft Delete Restore
```php
public function resolveRecord(): Model
{
    $record = Model::withTrashed()->firstOrNew([
        'unique_field' => $this->data['unique_field'],
    ]);
    if ($record->trashed()) $record->restore();
    return $record;
}
```

### Area Selection Option
```php
public static function getOptionsFormComponents(): array
{
    return [
        Select::make('rec_areacode')
            ->options(config('warehouse.area_options'))
            ->required(),
    ];
}
```

### Access Options in beforeSave
```php
protected function beforeSave(): void
{
    $this->record->rec_areacode = $this->options['rec_areacode'] ?? null;
}
```

## CSV Requirements

- Delimiter: `,` or `;`
- Header: Line 1
- Encoding: UTF-8
- Use `requiredMapping()` for mandatory, `ignoreBlankState()` for optional
