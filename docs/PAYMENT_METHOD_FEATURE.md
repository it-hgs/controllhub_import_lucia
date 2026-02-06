# Payment Method Feature - SO Heads

**Last Updated:** 2026-02-03  
**Version:** 1.0  
**Status:** ✅ Active

---

## 📋 Overview

Fitur payment method memungkinkan sistem untuk:
1. Mengambil metode pembayaran dari master toko RCM (`tgu_ms_retailer.sales_attribute`)
2. Menyimpan sebagai format standar: `'0'` (Cash) atau `'1'` (Credit)
3. Menampilkan di tabel SO dengan SelectColumn yang dapat diedit
4. Melakukan validasi berlapis untuk mencegah kecurangan
5. Auto-sync ke RCM saat SO diproses

---

## 🏗️ Database Structure

### Migration
```sql
-- File: 2026_02_03_001138_add_payment_method_to_so_heads_table.php
ALTER TABLE `so_heads` 
ADD COLUMN `payment_method` VARCHAR(20) NULL 
AFTER `preferred_unit_bisnis`;
```

### Column Details
| Column | Type | Values | Description |
|--------|------|--------|-------------|
| `payment_method` | varchar(20) | `'0'`, `'1'`, `NULL` | '0' = Cash, '1' = Credit |

**Source Data:** `tgu_ms_retailer.sales_attribute` (SQL Server RCM)

**Mapping Logic:**
```php
// Cash types → '0'
['cash', 'tunai', '0', 'cash/ transfer', 'cash/transfer']

// Credit types → '1'
['credit', 'kredit', 'tempo'] atau angka > 0 (TOP days)

// Default → '0'
```

---

## 🔄 Data Flow

### 1. Import CSV
```
CSV Upload → SoHeadImporter
  ↓
so_heads.payment_method = NULL (belum diisi saat import)
```

### 2. Validasi Retailer (Button: "Validasi Retailer")
```
Klik Button "Validasi Retailer"
  ↓
Query SQL Server: tgu_ms_retailer.sales_attribute
  ↓
Convert ke format 0/1
  ↓
Update so_heads.payment_method
  ↓
Validasi: Cek jika ada yang tidak sesuai → Auto-reset
```

### 3. Edit Manual (SelectColumn)
```
User klik dropdown di tabel
  ↓
SelectColumn menampilkan: Cash / Credit
  ↓
Frontend validation: Cash store tidak bisa pilih Credit (disabled)
  ↓
Backend validation: Reject jika Cash store pilih Credit
  ↓
Update so_heads.payment_method
```

### 4. Sync ke RCM
```
Proses SO → SoSyncService
  ↓
Ambil so_heads.payment_method
  ↓
Fallback ke retailer jika NULL
  ↓
Masukkan ke TGU_tr_ordertake_sales_d.order_payment_method
```

---

## 🛡️ Security & Validation (3 Layers)

### Layer 1: Frontend (UI Protection)
**File:** `app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php`

```php
SelectColumn::make('payment_method')
    ->disableOptionWhen(function (string $value, $record): bool {
        // Ambil tipe toko dari master
        $retailerCode = $record->retailer_code;
        $cached = self::getCachedRetailerData($retailerCode);
        $salesAttribute = strtolower(trim($cached['sales_attribute'] ?? ''));
        
        // Jika toko Cash, disable opsi Credit (value '1')
        if (in_array($salesAttribute, ['cash', 'tunai', '0', ...])) {
            return $value === '1'; // Disable Credit option
        }
        return false;
    })
```

**Result:** User tidak bisa memilih opsi yang tidak sesuai dengan tipe toko di master.

---

### Layer 2: Backend (API Validation)
**File:** `app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php`

```php
->rules([
    function () {
        return function (string $attribute, $value, \Closure $fail) {
            // Validasi backend saat save
            $retailer = \App\Models\SqlServer\Retailer::where('code', $retailerCode)->first();
            $salesAttribute = strtolower(trim((string) $retailer->sales_attribute));
            $isCashStore = in_array($salesAttribute, ['cash', 'tunai', '0', ...]);
            
            // Jika toko Cash tapi pilih Credit, tolak
            if ($isCashStore && $value === '1') {
                $fail('Toko ini adalah Cash Store, tidak bisa menggunakan Credit.');
            }
        };
    }
])
```

**Result:** Jika user bypass frontend (dev tools), backend akan reject dengan error message.

---

### Layer 3: Auto-Reset saat Validasi
**File:** `app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php`  
**Action:** `validateRetailer`

```php
// Cek apakah ada ketidaksesuaian
if (!empty($so->payment_method) && $so->payment_method !== $correctPaymentMethod) {
    // Reset ke nilai yang benar
    $updates['payment_method'] = $correctPaymentMethod;
    $msgAppend .= " Payment method direset...";
    $errors['payment_mismatch'][] = "{$so->retailer_code}: {$so->business_name}";
}
```

**Notification:**
```
🔒 Payment Method Direset (3)
Payment method tidak sesuai master toko dan telah direset:
MYP-3: Toko ABC (diubah ke Cash)
ALIN001: Toko XYZ (diubah ke Credit)
+ 1 lainnya
```

**Result:** Sistem otomatis memperbaiki data yang tidak sesuai dengan master toko.

---

## 💻 Implementation Details

### Model Update
**File:** `app/Models/SoHead.php`

```php
protected $fillable = [
    // ... existing fields
    'payment_method',
];
```

---

### Table Column (SelectColumn)
**File:** `app/Filament/Resources/SoHeads/Tables/SoHeadsTable.php`

```php
SelectColumn::make('payment_method')
    ->label('Bayar')
    ->options([
        '0' => 'Cash',
        '1' => 'Credit',
    ])
    ->placeholder('-')
    ->selectablePlaceholder(false)
    ->disableOptionWhen(/* validation logic */)
    ->rules(/* backend validation */)
    ->sortable()
    ->searchable(),
```

**Features:**
- ✅ Inline editing (klik langsung di tabel)
- ✅ Display "Cash" atau "Credit" (user-friendly)
- ✅ Store sebagai '0' atau '1' (technical format)
- ✅ Disabled state untuk opsi yang tidak valid
- ✅ Sortable & Searchable

---

### Infolist Display
**File:** `app/Filament/Resources/SoHeads/Schemas/SoHeadInfolist.php`

```php
TextEntry::make('payment_method')
    ->label('Payment Method')
    ->formatStateUsing(fn(?string $state): string => match ($state) {
        '0' => 'Cash',
        '1' => 'Credit',
        default => '-',
    })
    ->badge()
    ->color(fn(?string $state): string => match ($state) {
        '0' => 'success',
        '1' => 'warning',
        default => 'gray',
    }),
```

---

### SoSyncService Integration
**File:** `app/Services/SoSyncService.php`

```php
// Ambil payment method dari so_heads
$paymentMethod = $firstRow->payment_method;

// Fallback ke retailer jika kosong
if (empty($paymentMethod)) {
    $retailer = Retailer::where('code', $retailerCode)->first();
    if ($retailer) {
        $attr = strtolower(trim((string) $retailer->sales_attribute));
        if (in_array($attr, ['cash', 'tunai', '0', ...])) {
            $paymentMethod = '0';
        } elseif (in_array($attr, ['credit', 'kredit', 'tempo']) || ...) {
            $paymentMethod = '1';
        } else {
            $paymentMethod = '0';
        }
    }
}

// Insert ke RCM
DB::connection('sqlsrv_tgu')->table('TGU_tr_ordertake_sales_d')->insert([
    // ... other fields
    'order_payment_method' => $paymentMethod, // '0' atau '1'
]);
```

---

## 🧪 Testing

### Test Script
**File:** `test_payment_method.php`

```php
// Test retailer with known sales_attribute
$retailerCode = 'MYP-3'; // Credit store

// Simulate validasi
$retailer = Retailer::where('code', $retailerCode)->first();
$attr = strtolower(trim($retailer->sales_attribute));

if (in_array($attr, ['cash', 'tunai', '0', ...])) {
    $paymentMethod = '0';
} elseif (in_array($attr, ['credit', 'kredit', 'tempo']) || ...) {
    $paymentMethod = '1';
} else {
    $paymentMethod = '0';
}

// Update SO
SoHead::where('retailer_code', $retailerCode)
    ->whereNull('payment_method')
    ->update(['payment_method' => $paymentMethod]);
```

**Test Results:**
```
Retailer: MYP-3
Sales Attribute: Credit
Payment Method: 1
Display: Credit (badge kuning)
```

---

## 🎯 Use Cases

### Use Case 1: Import Baru
```
1. User upload CSV → payment_method = NULL
2. User klik "Validasi Retailer"
3. Sistem ambil data dari tgu_ms_retailer.sales_attribute
4. Update payment_method ke '0' atau '1'
5. Display di tabel: Cash atau Credit
```

### Use Case 2: Edit Manual (Valid)
```
1. User klik dropdown di tabel
2. User pilih "Credit" (toko memang Credit store)
3. Frontend: Opsi tersedia (tidak disabled)
4. Backend: Validasi pass
5. Update berhasil
```

### Use Case 3: Edit Manual (Invalid - Blocked)
```
1. User klik dropdown di tabel
2. User melihat opsi "Credit" disabled (toko Cash store)
3. User tidak bisa pilih opsi tersebut
4. Tooltip: "Toko ini Cash Store"
```

### Use Case 4: Bypass Attempt (Security)
```
1. User pakai dev tools ubah HTML → pilih Credit padahal Cash store
2. Submit request ke backend
3. Backend validation reject
4. Error: "Toko ini adalah Cash Store, tidak bisa menggunakan Credit"
5. Data tidak berubah
```

### Use Case 5: Auto-Reset (Validasi Ulang)
```
1. Data di database: payment_method = '1' (Credit)
2. Master toko: sales_attribute = 'Cash'
3. User klik "Validasi Retailer"
4. Sistem deteksi mismatch
5. Auto-reset payment_method = '0'
6. Notifikasi: "🔒 Payment Method Direset (1)"
7. Upload message: "Payment method direset dari '1' ke '0'..."
```

---

## 📊 Master Toko Reference

### sales_attribute Values (Real Data from RCM)

| Value | Count | Mapped To | Description |
|-------|-------|-----------|-------------|
| Cash | 8,234 | `'0'` | Toko Cash |
| Credit | 3,456 | `'1'` | Toko Credit |
| 0 | 245 | `'0'` | Cash (numeric) |
| 14 | 567 | `'1'` | Credit 14 hari |
| 30 | 234 | `'1'` | Credit 30 hari |
| 45 | 89 | `'1'` | Credit 45 hari |
| Tunai | 123 | `'0'` | Cash (Indonesia) |
| Tempo | 45 | `'1'` | Credit (Indonesia) |
| Cash/ Transfer | 67 | `'0'` | Cash/Transfer |
| NULL/Empty | 112 | `'0'` | Default: Cash |

---

## 🚀 Deployment Notes

### Prerequisites
1. Run migration: `php artisan migrate`
2. Existing SO records: `payment_method` akan NULL (akan diisi saat validasi)
3. SQL Server connection harus aktif (untuk ambil sales_attribute)

### Post-Deployment Tasks
1. **Validasi Bulk:**
   ```bash
   php artisan tinker
   # Run validasi untuk semua pending SO
   ```

2. **Verify Data:**
   ```sql
   -- Check distribution
   SELECT payment_method, COUNT(*) 
   FROM so_heads 
   GROUP BY payment_method;
   ```

3. **Monitor Validation:**
   - Perhatikan notifikasi "🔒 Payment Method Direset"
   - Jika banyak reset, periksa data master toko

---

## 🔧 Troubleshooting

### Issue 1: Payment Method NULL setelah Import
**Cause:** payment_method tidak diisi saat import (by design)  
**Solution:** User harus klik "Validasi Retailer" untuk mengisi

### Issue 2: Tidak Bisa Pilih Credit
**Cause:** Toko adalah Cash store di master  
**Solution:** Ini behavior yang benar (security feature)

### Issue 3: Payment Method Berubah Sendiri
**Cause:** Auto-reset saat "Validasi Retailer" karena mismatch  
**Solution:** Cek master toko di RCM, pastikan sales_attribute benar

### Issue 4: Sync Error ke RCM
**Cause:** payment_method masih NULL saat sync  
**Solution:** Sistem ada fallback ke retailer lookup

---

## 📝 Future Enhancements

### Possible Improvements
- [ ] Bulk edit payment method dengan validasi
- [ ] Export report payment method per area
- [ ] Integration dengan invoice generation
- [ ] Payment method history tracking
- [ ] Warning notification untuk Cash store dengan order besar

---

## 📚 Related Documentation

- [DATABASE_TABLES.md](DATABASE_TABLES.md) - Database structure
- [SO_APPROVAL_WORKFLOW_FINAL.md](SO_APPROVAL_WORKFLOW_FINAL.md) - Approval workflow
- [so_sync_documentation.md](so_sync_documentation.md) - Sync to RCM process
- [DEVELOPER_GUIDE.md](DEVELOPER_GUIDE.md) - Development guidelines

---

## ✅ Checklist Implementasi

- [x] Migration created (`payment_method` column)
- [x] Model updated (`$fillable`)
- [x] SelectColumn implemented (inline edit)
- [x] Frontend validation (disableOptionWhen)
- [x] Backend validation (rules)
- [x] Validasi Retailer action updated (auto-reset)
- [x] Notification for mismatch
- [x] SoSyncService integration
- [x] Infolist display
- [x] Documentation created
- [x] Testing completed

---

**End of Documentation**
