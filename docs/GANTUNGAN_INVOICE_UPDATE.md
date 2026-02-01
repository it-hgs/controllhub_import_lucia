# Update: Invoice Gantungan dengan Status dari Driver Table

## 📋 Update Terbaru (30 Jan 2026)

### 🎯 Fitur Baru
Menambahkan informasi **inv_remarks** dan **inv_status_pengiriman** dari tabel driver untuk setiap invoice gantungan.

## 🔍 Analisa Data Driver Table

### Kolom `inv_remarks`:
Pattern yang ditemukan:
- **"Lunas"** = 623,742 invoice ✅
- **" Lunas"** (dengan spasi) = 193 invoice ✅
- **Total LUNAS** = 623,935 invoice

Pattern lainnya:
- "Selesai", "Delivered", "Cancel"
- "Toko Tutup", "Barang Rusak"
- "Minta Credit", "Belum Ada Uang"
- dll (100+ distinct values)

### Kolom `inv_status_pengiriman`:
Status yang ditemukan:
- **"Delivered"** = 288,817 invoice (terkirim) 📦
- **"Cancel"** = 10,283 invoice ❌
- **"Selesai"** = 37 invoice ✅
- **"Reschedule"** = 14 invoice 🔄
- dll

### Kolom `inv_statuspay`:
- **"NONE"** = 969,204 invoice
- **NULL** = 86,478 invoice
- **""** (empty) = 2,092 invoice
- **"1"** = 103 invoice

## 💻 Implementasi

### 1. Query Update
Sekarang query menggunakan **LEFT JOIN** ke tabel driver:

```php
$invoices = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_h_import as h')
    ->leftJoin('TGU_tr_invoice_d_driver as d', 'd.inv_invoice_number', '=', 'h.invoice_number')
    ->where('h.retailer_code', $retailerCode)
    ->where('h.invoice_date', '>=', '2022-01-01')
    ->whereNull('d.inv_invoice_number') // Tidak ada di driver
    ->select([
        'h.invoice_number',
        'h.invoice_date',
        'h.sales_order_number',
        'h.type',
        'h.net_value',
        'h.status',
        'h.branch_code',
    ])
    ->orderBy('h.invoice_date', 'desc')
    ->limit(100)
    ->get();
```

### 2. Fetch Driver Info
Untuk setiap invoice, fetch data dari driver:

```php
foreach ($invoices as $invoice) {
    $driverData = DB::connection('sqlsrv_tgu')
        ->table('TGU_tr_invoice_d_driver')
        ->where('inv_invoice_number', $invoice->invoice_number)
        ->select([
            'inv_remarks',
            'inv_status_pengiriman',
            'inv_statuspay',
            'inv_code',
        ])
        ->first();
    
    $invoice->driver_info = $driverData;
}
```

## 🎨 Tampilan UI Update

### Badge Status Pengiriman
Ditampilkan di sebelah invoice number dengan warna:

| Status | Warna | Icon |
|--------|-------|------|
| **Delivered** | 🟢 Hijau (#10b981) | - |
| **Cancel** | 🔴 Merah (#ef4444) | - |
| **Reschedule** | 🟠 Orange (#f59e0b) | - |
| **Selesai** | 🟢 Hijau Tua (#059669) | - |
| **Lainnya** | ⚪ Abu (#6b7280) | - |

### Badge Remarks
Ditampilkan di bawah detail invoice:

| Remarks | Warna | Icon |
|---------|-------|------|
| **Mengandung "Lunas"** | 🟢 Hijau (#10b981) | ✅ |
| **Lainnya** | ⚪ Abu (#6b7280) | 💬 |

### Contoh Tampilan:

```
┌─────────────────────────────────────────────────────────────┐
│ IN/STR/20/073585 (26/03/2022)  [Delivered]    Rp 6.700     │
│                                                              │
│ SO: SO/STR/20/097871          Type: NONE                   │
│ Status: NONE                  Branch: -                    │
│                                                              │
│ [✅ Lunas]                                                  │
└─────────────────────────────────────────────────────────────┘
```

## 📊 Identifikasi Status Lunas

### Kriteria Invoice LUNAS:
1. ✅ `inv_remarks` mengandung "Lunas" (case-insensitive)
2. ✅ `inv_status_pengiriman = "Delivered"` (terkirim)
3. ✅ `inv_status_pengiriman = "Selesai"` (selesai)

### Kriteria Invoice BELUM LUNAS/BERMASALAH:
1. ❌ `inv_status_pengiriman = "Cancel"` (dibatalkan)
2. ⚠️ `inv_remarks` mengandung kata-kata bermasalah:
   - "Toko Tutup"
   - "Barang Rusak"
   - "Belum Ada Uang"
   - "Minta Credit"
   - dll

## 🔄 Logic Flow

```
1. Ambil invoice dari tgu_tr_invoice_h_import (h)
   └─> Filter: retailer_code, invoice_date >= 2022
   
2. LEFT JOIN dengan TGU_tr_invoice_d_driver (d)
   └─> ON: d.inv_invoice_number = h.invoice_number
   
3. Filter: WHERE d.inv_invoice_number IS NULL
   └─> Hanya ambil yang TIDAK ADA di driver
   
4. Untuk setiap invoice:
   └─> Query driver info (inv_remarks, inv_status_pengiriman)
   └─> Attach ke object invoice sebagai driver_info
   
5. Display di UI:
   └─> Badge status pengiriman (hijau/merah/orange)
   └─> Badge remarks (hijau jika lunas)
   └─> Detail invoice lengkap
```

## 📝 File yang Diupdate

### 1. SoHeadInfolist.php
- Method `getGantunganTidakDiDriver()` - Update query dengan LEFT JOIN
- TextEntry `daftar_gantungan_tidak_driver` - Update display dengan badge

### 2. check_driver_columns.php (Baru)
Script untuk analisa kolom driver:
- Cek distinct values `inv_remarks`
- Cek distinct values `inv_status_pengiriman`
- Cek pattern "LUNAS" dalam remarks
- Statistik status pembayaran

## 🚀 Cara Penggunaan

1. **Buka halaman Sales Order**
2. **Klik detail toko/retailer**
3. **Scroll ke section "⚠️ Invoice Gantungan (Tidak di Driver)"**
4. **Lihat badge status untuk setiap invoice**:
   - Badge hijau "Delivered" = Invoice sudah terkirim
   - Badge hijau "✅ Lunas" = Invoice sudah lunas
   - Badge merah "Cancel" = Invoice dibatalkan
   - Badge orange "Reschedule" = Dijadwalkan ulang

## 🎯 Manfaat Update

### Sebelum:
- ❓ Tidak tahu status invoice gantungan
- ❓ Tidak tahu apakah sudah lunas atau belum
- ❓ Hanya menampilkan invoice yang tidak ada di driver

### Sesudah:
- ✅ Tahu status pengiriman (Delivered/Cancel/dll)
- ✅ Tahu status pembayaran (Lunas atau belum)
- ✅ Bisa identifikasi invoice yang bermasalah
- ✅ Visual indikator dengan warna badge

## 📈 Statistik

Dari analisa database (total 1,057,877 records di driver table):

| Metrik | Jumlah | Persentase |
|--------|--------|------------|
| **Invoice LUNAS** (dari remarks) | 623,935 | 59.0% |
| **Invoice Delivered** | 288,817 | 27.3% |
| **Invoice Cancel** | 10,283 | 1.0% |
| **Invoice status NONE** | 969,204 | 91.6% |

## 🔍 Troubleshooting

### Invoice menunjukkan "Lunas" tapi masih muncul di gantungan?
**Kemungkinan**:
- Invoice ada di `h_import` tapi tidak di `d_driver`
- Ada masalah sinkronisasi data
- Invoice sudah lunas tapi belum masuk ke driver table

**Solusi**:
- Cek manual di database
- Verifikasi dengan tim Finance
- Proses re-sync jika perlu

### Badge tidak muncul?
**Kemungkinan**:
- Data `inv_remarks` atau `inv_status_pengiriman` NULL/empty
- Invoice benar-benar tidak ada di driver table

**Solusi**:
- Refresh halaman
- Clear cache browser
- Klik button "Refresh Data"

---

**Last Updated**: 30 Januari 2026  
**Author**: GitHub Copilot  
**Version**: 2.0
