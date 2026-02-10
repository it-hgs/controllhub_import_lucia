# SKU Replacement (Deprecated SKU) Feature Documentation

## Overview

Fitur SKU Replacement digunakan untuk mengelola SKU yang sudah tidak aktif, digantikan, atau dihentikan. Sistem akan memberikan warning saat validasi Vendor SO jika ada SKU deprecated dan memberikan saran SKU pengganti (jika tersedia).

## Database Structure

### Table: `sku_replacements`

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| old_sku | varchar(50) | SKU lama yang sudah tidak aktif |
| old_sku_description | varchar(255) | Deskripsi SKU lama |
| new_sku | varchar(50) | SKU pengganti (nullable) |
| new_sku_description | varchar(255) | Deskripsi SKU pengganti |
| business | varchar(50) | Unit bisnis (Heinz, Gain Yum) |
| status | enum | Status: inactive, replaced, discontinued |
| reason | varchar(255) | Alasan perubahan |
| notes | text | Catatan tambahan |
| is_active | boolean | Flag aktif |
| created_by | bigint | User yang membuat |
| updated_by | bigint | User yang mengupdate |

**Unique Constraint**: (old_sku, business) - Setiap SKU hanya bisa satu entry per business.

### Status Values

- `inactive` - SKU tidak aktif (tidak dijual lagi)
- `replaced` - SKU digantikan oleh SKU baru
- `discontinued` - SKU dihentikan produksinya

## Model: SkuReplacement

Location: `app/Models/SkuReplacement.php`

### Static Methods

```php
// Check if SKU is deprecated
SkuReplacement::isDeprecated($sku, $business) // returns bool

// Get replacement info for a SKU
SkuReplacement::getReplacementInfo($sku, $business) // returns SkuReplacement or null

// Get all deprecated SKU codes for a business
SkuReplacement::getDeprecatedSkuList($business) // returns Collection of SKU codes
```

### Scopes

```php
->active()        // Filter is_active = true
->forBusiness($business)  // Filter by business
```

## Filament Resource

Location: `app/Filament/Resources/SkuReplacements/`

### Files
- `SkuReplacementResource.php` - Main resource
- `Schemas/SkuReplacementForm.php` - Form schema
- `Tables/SkuReplacementsTable.php` - Table configuration

### Features
- Navigation: **Master Data** > **SKU Replacement**
- Badge menampilkan jumlah SKU aktif
- Filter by status, business, active status
- Search by old_sku, new_sku, description
- Color-coded status badges

## Validation Integration

### VendorSoValidationService

Location: `app/Services/VendorSoValidationService.php`

Method `validateDeprecatedSku()` dipanggil sebagai bagian dari `validateSingle()`:

```
1. validateRetailer()
2. validateGantungan()
3. validateStock()
4. validateDuplicateSku()
5. validateDeprecatedSku() ← NEW
```

### Vendor SO Header Updates

| Column | Type | Description |
|--------|------|-------------|
| has_deprecated_sku | boolean | Flag ada deprecated SKU |
| deprecated_sku_count | integer | Jumlah SKU deprecated |
| deprecated_sku_details | json | Detail info deprecated SKUs |

### Vendor SO Detail Updates

| Column | Type | Description |
|--------|------|-------------|
| is_deprecated_sku | boolean | Flag SKU deprecated |
| replacement_sku | varchar(50) | SKU pengganti |
| deprecated_sku_message | text | Pesan untuk user |

## UI Display

### Vendor SO Table (SalesOrderHSTable)

1. **Group Header**: Menampilkan jumlah SKU deprecated
   - `🟠 2 SKU sudah tidak aktif`

2. **SKU Column**: 
   - Warna warning (orange) untuk deprecated SKU
   - Badge indicator
   - Tooltip dengan pesan dan SKU pengganti

3. **Filters**:
   - `SKU Deprecated` - filter by `is_deprecated_sku`

4. **Reject SKU**:
   - Opsi rejection type: `deprecated_sku` - SKU Deprecated (sudah tidak aktif)

## Usage Flow

1. **Admin** menambahkan SKU deprecated di menu **Master Data > SKU Replacement**
   - Input SKU lama (100262)
   - Input SKU baru/pengganti (101003) - opsional
   - Pilih business (Heinz/Gain Yum)
   - Pilih status (inactive/replaced/discontinued)

2. **User** upload Vendor SO CSV

3. **Sistem** melakukan validasi termasuk cek deprecated SKU

4. **User** melihat warning di tabel:
   - Badge orange pada SKU
   - Tooltip dengan saran pengganti
   - Info di group header SO

5. **User** bisa:
   - Edit SKU langsung ke replacement
   - Reject SKU dengan tipe "deprecated_sku"
   - Tetap proses (warning only, tidak blocking)

## Notes

- Deprecated SKU validation adalah **WARNING**, bukan blocking error
- SO dengan deprecated SKU tetap bisa di-generate menjadi Invoice
- Fitur ini untuk membantu user aware bahwa SKU sudah outdated
