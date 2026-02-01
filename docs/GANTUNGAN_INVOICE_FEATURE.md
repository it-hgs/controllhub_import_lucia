# Fitur Invoice Gantungan di SoHeadInfolist

## 📋 Deskripsi
Fitur baru untuk menampilkan invoice "gantungan" pada detail toko di halaman Sales Order. Invoice gantungan adalah invoice yang ada di tabel `tgu_tr_invoice_h_import` tetapi **TIDAK ADA** di tabel `TGU_tr_invoice_d_driver`.

## 🎯 Tujuan
Mendeteksi invoice yang kemungkinan mengalami masalah sinkronisasi data antara tabel import dan tabel driver.

## 🔍 Cara Kerja

### 1. Query Gantungan
Query mengecek invoice dengan kriteria:
- Ada di tabel `tgu_tr_invoice_h_import`
- **TIDAK** ada di tabel `TGU_tr_invoice_d_driver` (berdasarkan `invoice_number`)
- Tanggal invoice dari **2022 ke atas** (invoice lama tidak ditampilkan)
- Difilter berdasarkan `retailer_code` toko yang dipilih

### 2. Lokasi Tampilan
Fitur ini muncul di **SoHeadInfolist** pada section:
```
⚠️ Invoice Gantungan (Tidak di Driver)
```

### 3. Informasi yang Ditampilkan
Untuk setiap invoice gantungan, ditampilkan:
- **Invoice Number** (dengan warna merah warning)
- **Invoice Date** (format: dd/mm/yyyy)
- **Sales Order Number**
- **Type** (jenis invoice)
- **Status** (status invoice)
- **Branch Code** (kode cabang)
- **Net Value** (nilai invoice dalam Rupiah)

### 4. Ringkasan
Di bagian atas section ditampilkan:
- Jumlah total invoice gantungan
- Total nilai (amount) dari semua invoice gantungan
- Badge merah jika ada gantungan, hijau jika tidak ada

## 💻 Implementasi Teknis

### File yang Dimodifikasi
- `app/Filament/Resources/SoHeads/Schemas/SoHeadInfolist.php`

### Method yang Ditambahkan
```php
protected static function getGantunganTidakDiDriver(string $retailerCode): array
```

Method ini:
1. Melakukan query ke database SQL Server
2. Cache hasil per retailer untuk menghindari query berulang
3. Return array dengan:
   - `invoices`: Collection invoice gantungan
   - `jumlah`: Total jumlah invoice
   - `total_amount`: Total nilai invoice

### Query SQL
```sql
SELECT 
    h.invoice_number,
    h.invoice_date,
    h.sales_order_number,
    h.type,
    h.net_value,
    h.status,
    h.branch_code,
    h.retailer_code,
    h.retailer_name
FROM tgu_tr_invoice_h_import h
WHERE NOT EXISTS (
    SELECT 1 
    FROM TGU_tr_invoice_d_driver d 
    WHERE d.inv_invoice_number = h.invoice_number
)
AND h.retailer_code = ?
AND h.invoice_date >= '2022-01-01'
ORDER BY h.invoice_date DESC
LIMIT 100
```

## 🎨 Tampilan UI

### Section Header
- **Icon**: ⚠️ (exclamation-triangle)
- **Title**: "Invoice Gantungan (Tidak di Driver)"
- **Description**: Penjelasan singkat tentang invoice gantungan
- **Collapsible**: Ya (collapsed jika tidak ada gantungan)

### Action Button
- **Refresh Data**: Button untuk clear cache dan refresh data gantungan

### Card Invoice
Setiap invoice ditampilkan dalam card dengan:
- Border kiri merah (4px solid #ef4444)
- Background putih dengan border merah muda
- Display informasi dalam grid 2 kolom
- Scroll maksimal 400px jika banyak invoice

### Empty State
Jika tidak ada gantungan, ditampilkan:
```
✅ Tidak ada invoice gantungan untuk retailer ini.
```
Dengan background hijau dan border hijau.

## 📊 Contoh Data

### Contoh Invoice Gantungan:
```
IN/STR/20/073585 (26/03/2022)                    Rp 6.700
SO: SO/STR/20/097871     Type: NONE
Status: NONE             Branch: -
```

### Contoh Ringkasan:
```
⚠️ Ditemukan 7.527 invoice gantungan dengan total nilai Rp 181.140.788.241
```

## 🔄 Cache Strategy
- Cache per retailer code dalam array static
- Cache berlaku selama satu request (lifecycle Filament)
- Button "Refresh Data" untuk clear cache manual

## ⚡ Performance
- Query limit 100 invoice terakhir
- Hanya query untuk retailer yang sedang dilihat
- Cache untuk menghindari query berulang
- Try-catch untuk handle error database

## 🚨 Warning Message
Di bagian atas list invoice, ada peringatan:
```
⚠️ PERHATIAN: Invoice di bawah ini ada di tabel tgu_tr_invoice_h_import 
tapi TIDAK ADA di tabel TGU_tr_invoice_d_driver. 
Ini mungkin menunjukkan masalah sinkronisasi data.
```

## 🛠️ Maintenance

### Troubleshooting
1. **Tidak muncul data**: Periksa koneksi database `sqlsrv_tgu`
2. **Error query**: Check log Laravel di `storage/logs/laravel.log`
3. **Cache stuck**: Klik button "Refresh Data"

### Update Filter Tahun
Untuk mengubah tahun minimum, edit di method `getGantunganTidakDiDriver`:
```php
->where('h.invoice_date', '>=', '2022-01-01') // Ubah tahun di sini
```

### Update Limit Invoice
Untuk mengubah jumlah maksimal invoice yang ditampilkan:
```php
->limit(100) // Ubah limit di sini
```

## 📝 Related Files
- Script analisa: `check_gantungan_invoice.php`
- Table structure check: `check_table_structure.php`
- Dokumentasi: `docs/GANTUNGAN_INVOICE_FEATURE.md`

## 🔗 Related Features
Fitur ini melengkapi section yang sudah ada:
1. **💰 Status Gantungan (AR)** - Menampilkan hutang dari tabel driver
2. **📜 History Pembayaran Lengkap** - Menampilkan riwayat pembayaran
3. **⚠️ Invoice Gantungan (Tidak di Driver)** - [BARU] Menampilkan invoice yang belum masuk driver

---

**Created**: 30 Januari 2026  
**Author**: GitHub Copilot  
**Version**: 1.0
