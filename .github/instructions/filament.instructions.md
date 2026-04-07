---
description: "Use when working with Filament Resources, Pages, Widgets, or Actions. Covers SalesInvoiceHeadResource, Dashboard pages, Analytics widgets."
applyTo: "**/Filament/**"
---

# Filament Guidelines

## Key Resources & Pages

**Resources:** `SalesInvoiceHeadResource`, `VendorSalesOrderHResource`, `CustomerImportResource`, `PjpAssignmentResource`  
**Pages:** `StockDashboard`, `SalesAnalytics`, `VendorAnalyticsDashboard`, `Documentation`

## Action Patterns

### Import Action
```php
ImportAction::make()
    ->importer(SalesInvoiceHeadImporter::class)
    ->options(['user_id' => auth()->id()])
```

### Bulk Sync Action
```php
BulkAction::make('sendSelected')
    ->requiresConfirmation()
    ->action(fn(Collection $records) => app(SalesInvoiceSyncService::class)->sendMany($records))
```

### Form Action
```php
Action::make('sendOne')
    ->form([
        Select::make('rec_areacode')
            ->options(config('warehouse.area_options'))
            ->required(),
    ])
    ->action(fn(array $data, Model $record) => ...)
```

## Widget Patterns

### Stats Widget
```php
protected function getStats(): array
{
    return [
        Stat::make('Pending', SalesInvoiceHead::pending()->count())->icon('heroicon-o-clock'),
        Stat::make('Sent', SalesInvoiceHead::sent()->count())->icon('heroicon-o-check'),
    ];
}
```

## Authorization
Filament Shield:
```php
public static function canViewAny(): bool { return auth()->user()->can('view_sales_invoice_head'); }
```
