---
description: "Use when working with customer import, retailer sync, toko registration, or CustomerImport model. Covers new customer/retailer registration flow."
applyTo: ["**/Customer*", "**/Retailer*"]
---

# Workflow: Customer Import & Sync

## Flow
```
CSV → CustomerImportImporter → customer_imports → Validasi → Sync RCM
```

## Steps

| Step | Action | Result |
|------|--------|--------|
| 1 | Import CSV | `customer_imports` + `upload_status='pending'` |
| 2 | Validate | `is_valid` + `validation_message` |
| 3 | Sync to RCM | INSERT `tgu_ms_retailer` + `upload_status='sent'` |

## Validation

| Check | Error |
|-------|-------|
| `!Retailer::where('code', $code)->exists()` | "Retailer sudah ada" |
| `!empty($retailer_name)` | "Nama tidak boleh kosong" |
| `in_array($sales_attribute, ['Cash','Credit'])` | "Attribute tidak valid" |

## Key Files

- `app/Filament/Imports/CustomerImportImporter.php`
- `app/Services/CustomerImportService.php`
- `app/Services/CustomerSyncService.php`
- `app/Models/CustomerImport.php`
- `app/Models/SqlServer/Retailer.php`

## Sales Attribute

| Type | Terms | Credit Limit |
|------|-------|--------------|
| Cash | 0 | ❌ |
| Credit | >0 | ✅ |

## Code Example

```php
// Sync to RCM
$service = app(CustomerSyncService::class);
$result = $service->syncToRcm($customerImport);
```
