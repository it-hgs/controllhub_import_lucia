# SKU Duplicate Detection Feature

**Tanggal:** 2026-02-08  
**Versi:** 1.0  
**Author:** Development Team

---

## Overview

Fitur SKU Duplicate Detection mendeteksi dan membantu user memperbaiki situasi di mana satu produk yang sama diorder dengan SKU yang berbeda dalam satu Sales Order.

### Problem Statement

Vendor terkadang mengirim CSV dengan **inconsistent SKU** untuk produk yang sama:
- Produk: "Indomie Goreng" → SKU: ABC123 (qty: 10)
- Produk: "Indomie Goreng" → SKU: XYZ789 (qty: 5)

Ini menyebabkan:
- ❌ Perhitungan stock tidak akurat
- ❌ Kesulitan tracking produk
- ❌ Potensi kesalahan invoice

### Solution

Sistem secara otomatis:
1. ✅ **Deteksi** duplicate SKU berdasarkan nama produk
2. ✅ **Suggest** SKU yang benar (based on highest qty)
3. ✅ **Allow manual correction** via UI
4. ✅ **Re-validate** stock setelah koreksi

---

## Technical Architecture

### Database Schema

#### Tabel: `vendor_sales_order_h`
```sql
has_duplicate_sku_by_name BOOLEAN      -- Flag ada duplicate
duplicate_sku_count INTEGER            -- Jumlah SKU duplicate
duplicate_sku_details JSON             -- Detail duplicate info
```

#### Tabel: `vendor_sales_order_d`
```sql
is_duplicate_sku_by_name BOOLEAN       -- Flag duplicate
suggested_correct_sku VARCHAR(50)      -- SKU yang disarankan
product_name_from_master VARCHAR(255)  -- Nama produk dari master
```

### Detection Logic

**File:** `app/Services/VendorSoValidationService.php`

**Method:** `validateDuplicateSku(VendorSalesOrderH $so)`

**Flow:**
```
1. Get all details for SO
2. For each detail:
   - Lookup ProductBusiness.SKU_description
   - Store in map: SKU → Product Name
3. Group by Product Name:
   - If count(SKUs) > 1 → DUPLICATE
4. Determine suggested SKU:
   - Pick SKU with highest qty
5. Flag details with:
   - is_duplicate_sku_by_name = true
   - suggested_correct_sku = [best_sku]
6. Update header:
   - has_duplicate_sku_by_name = true
   - duplicate_sku_count = [count]
   - duplicate_sku_details = [json]
```

**Example Detection:**
```php
// Input:
$details = [
    ['sku' => 'ABC123', 'qty' => 10],
    ['sku' => 'XYZ789', 'qty' => 5],
];

// ProductBusiness lookup:
ABC123 → "Indomie Goreng"
XYZ789 → "Indomie Goreng"

// Grouped:
"Indomie Goreng" => ['ABC123', 'XYZ789'] // DUPLICATE!

// Suggested:
suggested_correct_sku = 'ABC123' // highest qty (10 > 5)
```

---

## UI Components

### 1. Visual Indicators

#### Table Column (SKU)
**File:** `app/Filament/Resources/SalesOrderHS/Tables/SalesOrderHSTable.php`

```php
TextColumn::make('stock_keeping_unit')
    ->color(function ($record) {
        if ($record->is_duplicate_sku_by_name) return 'warning';
        return null;
    })
    ->badge(fn ($record) => $record->is_duplicate_sku_by_name)
    ->tooltip(function ($record) {
        if ($record->is_duplicate_sku_by_name) {
            return "⚠️ SKU Duplicate!\nProduk: {$record->product_name_from_master}\n
                    SKU yang disarankan: {$record->suggested_correct_sku}\n\n
                    👉 Klik SKU untuk perbaiki";
        }
        return null;
    })
```

**Display:**
- 🔶 Yellow badge on duplicate SKU
- Tooltip shows: product name, suggested SKU
- Clickable to open edit modal

### 2. Tab Filter

**File:** `app/Filament/Resources/SalesOrderHS/Pages/ListSalesOrderHS.php`

```php
'duplicate_sku' => Tab::make('🔶 SKU Duplicate')
    ->modifyQueryUsing(function (Builder $query) use ($userId) {
        return $query->whereIn('vendor_sales_order_h_id', 
            VendorSalesOrderD::query()
                ->whereHas('header', fn ($q) => $q->where('user_id', $userId))
                ->where('is_duplicate_sku_by_name', true)
                ->select('vendor_sales_order_h_id')
        );
    })
    ->badge(VendorSalesOrderH::where('user_id', $userId)
        ->where('has_duplicate_sku_by_name', true)
        ->count())
```

**Display:**
- Tab icon: 🔶
- Badge count: number of SO with duplicates
- Filter: only show SO with duplicate SKUs

### 3. Manual Correction Modal

**Action:** Click on yellow SKU → Opens modal

**Form Fields:**
1. **Info Section** (Placeholder)
   - Shows product name
   - Explains duplicate situation

2. **Current SKU** (TextInput - disabled)
   - Display only, not editable

3. **New SKU** (Select)
   - Options:
     * Suggested SKU (marked "Disarankan")
     * Current SKU (marked "Saat ini")
     * Other SKUs from same product in SO
   - Searchable
   - Can type manual SKU

4. **Note** (Placeholder)
   - Info about re-validation after change

**Action Handler:**
```php
->action(function ($data, $record) {
    $oldSku = $record->stock_keeping_unit;
    $newSku = $data['new_sku'];
    
    // Update SKU
    $record->update(['stock_keeping_unit' => $newSku]);
    
    // Re-validate
    $service = new VendorSoValidationService();
    $service->validateDuplicateSku($header);
    
    // Re-validate stock
    if ($header->rec_areacode) {
        $service->validateSingle($header);
    }
    
    // Log change
    Log::info("Manual SKU correction", [
        'detail_id' => $record->id,
        'old_sku' => $oldSku,
        'new_sku' => $newSku,
        'user_id' => Auth::id(),
    ]);
    
    // Notify user
    Notification::make()
        ->title('SKU Berhasil Diubah')
        ->body("SKU diubah dari {$oldSku} → {$newSku}")
        ->success()
        ->send();
})
```

### 4. Group Header Badge

**Display:**
- SO with duplicates: "🔶 SKU Duplicate: 2 item"
- Shows count of duplicate SKUs in SO
- Visible in collapsed group view

---

## User Workflow

### Step-by-Step Guide:

1. **Import CSV**
   - Upload vendor SO CSV
   - System auto-validates

2. **Validation detects duplicates**
   - System compares SKU_description from master
   - Flags duplicate SKUs
   - Suggests correct SKU (highest qty)

3. **User sees indicators**
   - Tab "🔶 SKU Duplicate" shows count
   - Yellow badge on duplicate SKU cells
   - Tooltip on hover shows details

4. **User corrects duplicate**
   - Click yellow SKU
   - Modal opens with form
   - Select correct SKU from dropdown
   - Or type manual SKU
   - Click Save

5. **System processes correction**
   - Updates SKU in database
   - Re-validates duplicate status
   - Re-validates stock for new SKU
   - Clears duplicate flag if resolved
   - Logs change for audit

6. **Badge updates**
   - If all duplicates fixed: badge disappears
   - Tab count decreases
   - SO can proceed to "Aman Dikirim"

---

## Business Rules

### When is SKU considered duplicate?

✅ **YES - Duplicate:**
- Same `SKU_description` (product name)
- Different `SKU_Business` (SKU code)
- Within same Sales Order

❌ **NO - Not Duplicate:**
- Different product names
- Same SKU code
- Across different Sales Orders

### Does duplicate block workflow?

**NO** - Duplicate detection is **warning only**, not blocking.

- ✅ SO with duplicates can still be in "Aman Dikirim"
- ✅ Can proceed to draft and invoice
- ⚠️ **Recommended:** Fix before sending to avoid errors

### Suggested SKU Logic

System suggests SKU with:
1. **Highest quantity** in the order
2. If tie: **First occurrence** in import

**Rationale:** SKU with higher qty is more likely to be the "main" SKU vendor intended.

---

## Integration Points

### 1. Validation Service
**When:** After CSV import, during validation
**Trigger:** `VendorSoValidationService::validateSingle()`
**Action:** Calls `validateDuplicateSku()` automatically

### 2. Tab Filter
**When:** User clicks tab "SKU Duplicate"
**Query:** Filters SO where `has_duplicate_sku_by_name = true`
**Display:** Shows only problematic SO

### 3. Manual Correction
**When:** User clicks yellow SKU badge
**Action:** Opens modal with form
**Result:** Updates SKU, re-validates, notifies

### 4. Group Header
**When:** SO list displayed with grouping
**Display:** Shows duplicate count in description
**Format:** "🔶 SKU Duplicate: X item"

---

## Testing Scenarios

### Test Case 1: Simple Duplicate
```
Given: SO with 2 SKUs mapping to same product
When: Validation runs
Then: 
  - Both SKUs flagged as duplicate
  - Higher qty SKU suggested
  - Badge shows on both
```

### Test Case 2: Manual Correction
```
Given: Duplicate SKU detected
When: User clicks SKU, selects correct one
Then:
  - SKU updated in database
  - Re-validation runs
  - Duplicate flag cleared if resolved
  - Stock re-validated for new SKU
```

### Test Case 3: Multiple Products Duplicate
```
Given: SO with 3 products, 2 have duplicates
When: Validation runs
Then:
  - Only duplicate products flagged
  - Each product has separate suggestion
  - Tab count shows total duplicate SKUs
```

### Test Case 4: No Duplicates
```
Given: SO with unique SKUs per product
When: Validation runs
Then:
  - No duplicates detected
  - No badges shown
  - Tab count = 0
```

---

## Performance Considerations

### Caching Strategy

**ProductBusiness Lookup:**
```php
$cacheKey = "product_name_sku_" . md5($sku);
$productName = Cache::remember($cacheKey, 300, function () use ($sku) {
    return ProductBusiness::where('SKU_Business', $sku)
        ->first()->SKU_description;
});
```

**TTL:** 5 minutes (300 seconds)  
**Reason:** Master product data rarely changes

### Query Optimization

**Avoid N+1:**
```php
// Bad: N queries
foreach ($details as $detail) {
    $product = ProductBusiness::where('SKU_Business', $detail->sku)->first();
}

// Good: 1 query with caching
$skus = $details->pluck('stock_keeping_unit');
// Cache handles individual lookups
```

### Batch Processing

- Validation runs per SO (not per detail)
- Updates done with `VendorSalesOrderD::where()->update()` for bulk
- JSON stored in header for summary (avoid repeated queries)

---

## Monitoring & Logging

### Log Entries

**Detection:**
```
[INFO] Duplicate SKU detected in SO: SO/STR/20/24238-HH
  Product: Indomie Goreng
  SKUs: ABC123, XYZ789
  Suggested: ABC123
```

**Manual Correction:**
```
[INFO] Manual SKU correction
  detail_id: 12345
  old_sku: XYZ789
  new_sku: ABC123
  product: Indomie Goreng
  user_id: 42
```

### Metrics to Track

- % SO with duplicate SKUs
- Average time to correction
- Most common duplicate products
- User correction accuracy

---

## Troubleshooting

### Issue: Duplicate not detected

**Possible Causes:**
- Product name in master is different
- SKU not in ProductBusiness table
- Cache issue

**Solution:**
```bash
# Clear cache
php artisan cache:clear

# Re-run validation
Click "Validasi" button in UI
```

### Issue: Suggested SKU wrong

**Cause:** Qty-based suggestion might not match vendor intent

**Solution:** User can manually select correct SKU from dropdown

### Issue: Correction doesn't clear badge

**Cause:** Other duplicates still exist for same product

**Solution:** Check if other rows have same product name with different SKUs

---

## Future Enhancements

### Potential Improvements:

1. **Auto-fix option**
   - Bulk action to apply all suggestions
   - With confirmation prompt

2. **SKU mapping rules**
   - Store correction patterns
   - Auto-apply known corrections

3. **Vendor-specific rules**
   - Different validation per vendor
   - Custom SKU mapping tables

4. **History tracking**
   - Show previous corrections
   - Learn from patterns

5. **Analytics dashboard**
   - Duplicate trends
   - Vendor accuracy metrics
   - Most problematic products

---

## Related Documentation

- [USER_MANUAL.md](./USER_MANUAL.md) - Section 7.5 SKU Duplicate Detection
- [VendorSoValidationService.php](../app/Services/VendorSoValidationService.php)
- [SalesOrderHSTable.php](../app/Filament/Resources/SalesOrderHS/Tables/SalesOrderHSTable.php)
- [Migration: add_duplicate_sku_validation](../database/migrations/)

---

**Last Updated:** 2026-02-08  
**Status:** Active  
**Version:** 1.0
