# Dokumentasi Branch Filter untuk Gantungan Invoice

## Overview
Fitur branch filter memungkinkan sistem untuk memfilter data gantungan invoice berdasarkan area/branch toko. Setiap invoice di tabel `tgu_tr_invoice_h_import` memiliki kolom `branch_code` yang menunjukkan branch/area dari invoice tersebut.

## Data Branch

### Branch Codes
- **TGU0001**: 6 toko (area kecil)
- **TGU0002**: 1,899 toko (Jakarta Utara, Pusat, Timur)
- **TGU0003**: 4,939 toko (area terbesar)
- **TGU0006**: 225 toko
- **TGU0008**: 5,690 toko (area besar kedua)
- **TGU0009**: 1 toko (PT. Agriaku Digital Indonesia)
- **TGU0010**: 805 toko (total value Rp 0)
- **TGU0011**: 173 toko
- **TGU0004-BL**: Invoice dari Bukalapak
- **TGU0007-BL**: Invoice dari Bukalapak
- **TGUXXXX**: Default/temporary
- **NONE**: Tidak ada branch

### Statistik Gantungan per Branch (>= 2022)

| Branch | Jumlah Toko | Jumlah Invoice | Total Value (Rp) |
|--------|-------------|----------------|------------------|
| TGU0009 | 1 | 894 | 86,969,817,847 |
| TGU0003 | 1,710 | 2,548 | 41,223,321,583 |
| TGU0008 | 314 | 636 | 28,158,479,138 |
| TGU0002 | 1,195 | 1,391 | 21,641,607,873 |
| TGU0006 | 194 | 222 | 1,443,918,700 |
| TGU0011 | 139 | 157 | 1,356,272,061 |
| **TOTAL** | **4,954** | **7,520** | **181,136,456,756** |

## Implementasi

### 1. ListSoHeads.php
Method `getRetailersWithGantungan()` sekarang menerima parameter `$branchCode` (optional):

```php
protected function getRetailersWithGantungan(?string $branchCode = null): array
{
    $cacheKey = 'retailers_with_gantungan_v5' . ($branchCode ? "_{$branchCode}" : '');
    
    return Cache::remember($cacheKey, 300, function () use ($branchCode) {
        $query = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_h_import as h')
            ->leftJoin('TGU_tr_invoice_d_driver as d', 'h.invoice_number', '=', 'd.inv_invoice_number')
            ->where('h.invoice_date', '>=', '2022-01-01')
            ->whereNull('d.inv_invoice_number');
        
        // Filter berdasarkan branch jika parameter ada
        if ($branchCode) {
            $query->where('h.branch_code', $branchCode);
        }
        
        return $query->select('h.retailer_code')
            ->distinct()
            ->pluck('h.retailer_code')
            ->filter()
            ->toArray();
    });
}
```

**Cara Penggunaan:**
- `getRetailersWithGantungan()` - Semua branch (default)
- `getRetailersWithGantungan('TGU0003')` - Hanya branch TGU0003
- `getRetailersWithGantungan(null)` - Sama dengan default

### 2. SoHeadsTable.php
Method `getRetailerOutstanding()` dan `getCachedArData()` juga menerima parameter `$branchCode`:

```php
// Get outstanding dengan filter branch
$outstanding = SoHeadsTable::getRetailerOutstanding($retailerCode, 'TGU0003');

// Get cached AR data dengan filter branch
$arData = SoHeadsTable::getCachedArData($retailerCode, 'TGU0002');
```

### 3. SoHeadInfolist.php
Method `getGantunganTidakDiDriver()` juga mendukung filter branch:

```php
// Get gantungan dengan filter branch
$data = self::getGantunganTidakDiDriver($record->retailer_code, 'TGU0008');
```

## Cache Strategy

Cache keys sekarang berbeda untuk setiap branch:
- **Tanpa filter**: `retailers_with_gantungan_v5`
- **Dengan filter TGU0003**: `retailers_with_gantungan_v5_TGU0003`
- **AR data tanpa filter**: `so_ar_data_{retailerCode}`
- **AR data branch TGU0002**: `so_ar_data_{retailerCode}_TGU0002`

TTL: 300 detik (5 menit) untuk semua cache

## Backward Compatibility

Semua method tetap backward compatible. Parameter `$branchCode` bersifat optional dengan default `null`:
- Jika tidak diisi atau `null`: Query tanpa filter branch (menampilkan semua)
- Jika diisi: Query hanya untuk branch tertentu

## Testing

Script test tersedia di `test_branch_filter.php` untuk validasi:
```bash
php test_branch_filter.php
```

Test mencakup:
1. Get retailers dengan gantungan per branch
2. Compare outstanding dengan/tanpa filter branch
3. Statistik gantungan per branch

## Use Cases

### 1. Filter SO berdasarkan branch user
```php
// Di ListSoHeads.php
$userBranch = Auth::user()->branch_code; // Jika user punya field branch
$retailers = $this->getRetailersWithGantungan($userBranch);
```

### 2. Report gantungan per branch
```php
$branches = ['TGU0002', 'TGU0003', 'TGU0008'];
foreach ($branches as $branch) {
    $retailers = getRetailersWithGantungan($branch);
    $total = 0;
    foreach ($retailers as $code) {
        $total += SoHeadsTable::getRetailerOutstanding($code, $branch);
    }
    echo "Branch {$branch}: Rp " . number_format($total);
}
```

### 3. Dashboard per area manager
User yang handle branch TGU0003 hanya melihat gantungan di area mereka:
```php
// Tab "Gantungan" dengan filter branch
$userBranch = 'TGU0003';
$retailersWithGantungan = getRetailersWithGantungan($userBranch);
Tab::make('Gantungan')
    ->modifyQueryUsing(fn($q) => $q->whereIn('retailer_code', $retailersWithGantungan))
    ->badge(count($retailersWithGantungan));
```

## Notes

1. **Branch Code Format**: 
   - Standard: `TGU0001` sampai `TGU0011`
   - Bukalapak: `TGU0004-BL`, `TGU0007-BL`
   - Special: `TGUXXXX`, `NONE`, empty string

2. **Mismatched Data**: 
   - Ada mismatch antara `branch_code` di invoice dengan `Branch` di master retailer
   - Invoice Bukalapak menggunakan branch berbeda (TGU0004-BL vs TGU0008 di master)
   - Solusi: Gunakan `branch_code` dari invoice sebagai source of truth

3. **Performance**:
   - Query dengan branch filter lebih cepat (karena mengurangi data yang diproses)
   - Cache terpisah per branch mencegah collision
   - Recommended untuk area dengan data banyak (TGU0003, TGU0008)

## Future Enhancement

1. **User Branch Assignment**: Tambah kolom `branch_code` di tabel users
2. **Branch Selector**: UI untuk switch branch (dropdown/tabs)
3. **Branch Permissions**: Role-based access per branch
4. **Multi-branch Support**: User bisa handle multiple branches
