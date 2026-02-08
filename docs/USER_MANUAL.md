# DOME - User Manual

**Panduan Pengguna Aplikasi DOME**

**Versi:** 1.4  
**Tanggal:** 2026-02-08  
**Aplikasi:** DOME (Distribution Operation Management Extension)

---

## Changelog

| Versi | Tanggal | Update |
|-------|---------|--------|
| 1.4 | 2026-02-08 | Tambah fitur SKU Duplicate Detection dengan manual correction |
| 1.3 | 2026-02-01 | Tambah modul SKU History & Export |
| 1.2 | 2026-01-27 | Tambah modul Stock Realtime (Warehouse) |
| 1.1 | 2026-01-26 | Tambah modul SO Approval |
| 1.0 | 2026-01-22 | Initial documentation |

---

## Daftar Isi

1. [Pendahuluan](#1-pendahuluan)
2. [Login & Dashboard](#2-login--dashboard)
3. [Modul Master Data - Customer](#3-modul-master-data---customer)
4. [Modul Finance - AR Dashboard](#4-modul-finance---ar-dashboard)
5. [Modul Finance - AR per Customer](#5-modul-finance---ar-per-customer)
6. [Modul Finance - Payment History](#6-modul-finance---payment-history)
7. [Modul Import - Sales Order](#7-modul-import---sales-order)
8. [Modul Sales Approval](#8-modul-sales-approval)
9. [Modul Warehouse - Stock Realtime](#9-modul-warehouse---stock-realtime)
10. [Modul History - SKU History & Export](#10-modul-history---sku-history--export)
11. [Tips & Troubleshooting](#11-tips--troubleshooting)

---

## 1. Pendahuluan

### 1.1 Apa itu DOME?

DOME adalah aplikasi tambahan untuk sistem distribusi yang membantu:
- **Monitoring AR (Account Receivable)** - Pantau piutang customer
- **Manajemen Customer** - Lihat data lengkap customer termasuk lokasi & kontak
- **Import Sales Order** - Import SO dari file CSV
- **SKU History Tracking** - Track pergerakan SKU dengan analisis margin
- **Integrasi dengan RCM** - Sinkronisasi data dengan sistem utama

### 1.2 Persyaratan Akses

- Browser modern (Chrome, Firefox, Edge)
- Koneksi internet stabil
- Akun pengguna dengan role yang sesuai

### 1.3 URL Akses

| Environment | URL |
|-------------|-----|
| Production | `https://dome.domain.com/admin` |
| Development | `http://localhost:8000/admin` |

---

## 2. Login & Dashboard

### 2.1 Cara Login

1. Buka URL aplikasi DOME
2. Masukkan **Email** dan **Password**
3. Klik tombol **Sign In**

### 2.2 Navigasi Utama

Setelah login, Anda akan melihat sidebar dengan menu:

```
📊 Dashboard
📁 Master Data
   └── 🏪 Customers
📈 Finance
   ├── 📊 AR Dashboard
   ├── 👥 AR per Customer
   └── 💰 Payment History
📥 Import
   └── 📄 Sales Order
📊 History & Reports
   └── 📦 SKU History
```

---

## 3. Modul Master Data - Customer

### 3.1 Akses Menu

**Navigasi:** `Master Data` → `Customers`  
**URL:** `/admin/retailers`

### 3.2 Tampilan Daftar Customer

Halaman ini menampilkan semua data customer/retailer dengan informasi:

| Kolom | Deskripsi |
|-------|-----------|
| **Kode** | Kode unik customer |
| **Nama Toko** | Nama bisnis customer |
| **Tipe** | Cash / Credit |
| **Kota** | Lokasi kota |
| **HP** | Nomor HP (klik untuk WhatsApp) |
| **PIC** | Nama contact person |
| **📍** | Status lokasi map (✓ = ada koordinat) |
| **📱** | Status WhatsApp ready (✓ = ada no HP) |

### 3.3 Fitur Pencarian

**Cara mencari customer:**
1. Ketik di kolom **Search** (pojok kanan atas tabel)
2. Bisa mencari berdasarkan: kode, nama toko, kota, no HP, email
3. Tekan Enter atau tunggu hasil otomatis muncul

### 3.4 Fitur Filter

Klik ikon **Filter** (⚙️) untuk membuka panel filter:

| Filter | Opsi | Fungsi |
|--------|------|--------|
| **Tipe Toko** | Cash / Credit | Filter berdasarkan tipe pembayaran |
| **Koordinat Map** | Punya / Tidak | Filter customer yang sudah ada lokasi GPS |
| **No HP (WhatsApp)** | Punya / Tidak | Filter customer yang bisa dihubungi via WA |
| **Kota** | Dropdown | Filter berdasarkan kota tertentu |

**Cara menggunakan filter:**
1. Klik ikon Filter
2. Pilih kriteria yang diinginkan
3. Klik **Apply** atau filter otomatis aktif
4. Klik **Reset** untuk menghapus semua filter

### 3.5 Menghubungi Customer via WhatsApp

1. Cari customer yang ingin dihubungi
2. Klik nomor HP di kolom **HP** (berwarna biru)
3. Otomatis membuka WhatsApp Web/App dengan nomor tersebut

> ⚠️ **Catatan:** Fitur ini hanya aktif jika customer memiliki nomor HP

### 3.6 Melihat Lokasi di Google Maps

1. Buka detail customer (klik baris atau ikon 👁️)
2. Klik tombol **Lihat di Map** di header
3. Otomatis membuka Google Maps dengan lokasi customer

> ⚠️ **Catatan:** Tombol hanya muncul jika customer memiliki koordinat GPS

### 3.7 Detail Customer

Klik baris customer untuk melihat detail lengkap:

**Section Informasi Dasar:**
- Kode Customer
- Nama Toko
- Tipe Toko (Cash/Credit)
- Sales Attribute

**Section Kontak:**
- No HP (dengan link WhatsApp)
- Telepon
- Nama PIC
- Email
- Fax

**Section Lokasi:**
- Alamat Lengkap
- Kota
- Latitude & Longitude
- Status Map Ready

**Section Status & Readiness:**
- ✓/✗ Lokasi Map
- ✓/✗ WhatsApp
- ✓/✗ Email
- ✓/✗ PIC

**Widget Invoice Outstanding:**
Menampilkan daftar invoice yang belum lunas untuk customer tersebut.

### 3.8 Statistik Customer

Klik tombol **Statistik** di header untuk melihat:
- Total customer
- Jumlah yang punya koordinat (Map Ready)
- Jumlah yang punya no HP (WhatsApp Ready)
- Breakdown khusus customer Heinz
- Status readiness untuk Handheld App

---

## 4. Modul Finance - AR Dashboard

### 4.1 Akses Menu

**Navigasi:** `Finance` → `AR Dashboard`  
**URL:** `/admin/ar-dashboard`

### 4.2 Widget Overview

Dashboard menampilkan 6 widget:

| Widget | Deskripsi |
|--------|-----------|
| **AR Summary** | Total outstanding, jumlah invoice, customer |
| **Payment Source** | Breakdown pembayaran by sumber (Driver/Sales/Kasir) |
| **AR by Store Type** | Chart donut outstanding by tipe toko |
| **Collection Performance** | Chart bar performa collection Driver vs Sales |
| **Payment Method** | Chart pie pembayaran by metode (Cash/Giro/TF) |
| **Top Customers** | Tabel 10 customer dengan outstanding terbesar |

### 4.3 Cara Membaca Widget

**AR Summary:**
- Angka besar = Total Outstanding (dalam Rupiah)
- Angka kecil = Jumlah invoice dan customer

**AR by Store Type:**
- Hijau = Cash store
- Kuning = Credit store
- Hover untuk melihat detail nominal

**Top Customers:**
- Diurutkan dari outstanding terbesar
- Klik baris untuk ke detail customer

---

## 5. Modul Finance - AR per Customer

### 5.1 Akses Menu

**Navigasi:** `Finance` → `AR per Customer`  
**URL:** `/admin/ar-customers`

### 5.2 Tab Filter

| Tab | Deskripsi |
|-----|-----------|
| **Semua** | Semua customer dengan outstanding |
| **Credit** | Hanya toko tipe Credit |
| **Cash** | Hanya toko tipe Cash |
| **Over Limit** | Customer yang melebihi credit limit |

### 5.3 Sorting

Klik dropdown **Sort By** untuk mengurutkan:
- Outstanding (default)
- Retailer Code
- Nama Toko
- Invoice Count
- Credit Limit
- Sisa Limit

Pilih **Ascending** atau **Descending** untuk arah pengurutan.

### 5.4 Filter Nominal

Masukkan nilai di:
- **Min Outstanding** - Tampilkan yang outstanding ≥ nilai ini
- **Max Outstanding** - Tampilkan yang outstanding ≤ nilai ini

### 5.5 Detail Customer AR

Klik baris customer untuk melihat:
- Informasi customer
- Daftar invoice outstanding
- History pembayaran

---

## 6. Modul Finance - Payment History

### 6.1 Akses Menu

**Navigasi:** `Finance` → `Payment History`  
**URL:** `/admin/payment-history`

### 6.2 Tab Sumber Pembayaran

| Tab | Deskripsi |
|-----|-----------|
| **Semua** | Semua pembayaran |
| **Driver** | Pembayaran via Driver |
| **Sales** | Pembayaran via Sales |
| **Kasir** | Pembayaran di Kasir |

### 6.3 Summary Cards

Di bagian atas menampilkan:
- Total pembayaran per sumber
- Jumlah transaksi
- Rata-rata per transaksi

### 6.4 Filter Tanggal

Pilih range tanggal untuk melihat pembayaran pada periode tertentu.

---

## 7. Modul Import - Sales Order

### 7.1 Akses Menu

**Navigasi:** `Import` → `Sales Order`  
**URL:** `/admin/so-heads`

### 7.2 Format File CSV

File CSV harus memiliki kolom:

| Kolom | Wajib | Deskripsi |
|-------|-------|-----------|
| so_date | Ya | Tanggal SO (dd/mm/yyyy) |
| so_number | Ya | Nomor SO |
| retailer_code | Ya | Kode customer |
| business_name | Ya | Nama toko |
| sku_code | Ya | Kode produk |
| qty | Ya | Jumlah order |
| price | Tidak | Harga satuan |

### 7.3 Cara Import

1. Klik tombol **Import** di header
2. Pilih file CSV dari komputer
3. Klik **Upload**
4. Sistem akan memvalidasi data
5. Review hasil validasi
6. Klik **Confirm** untuk lanjut import

### 7.4 Status Validasi

| Warna | Status | Aksi |
|-------|--------|------|
| ⚪ Normal | Data valid | Siap dikirim ke RCM |
| 🔴 Merah | Retailer tidak ditemukan | Perbaiki kode retailer |
| 🟡 Kuning | Nama toko berbeda | Verifikasi manual |
| ⭐ Bintang | Special retailer | Perlu perhatian khusus |

### 7.5 SKU Duplicate Detection

Sistem secara otomatis mendeteksi jika ada produk yang sama diorder dengan SKU yang berbeda dalam satu SO.

#### Apa itu SKU Duplicate?

SKU Duplicate terjadi ketika:
- Produk yang sama (berdasarkan **nama produk di master**)
- Diorder dengan **SKU berbeda** dalam satu SO

**Contoh:**
```
SKU: ABC123 → Indomie Goreng
SKU: XYZ789 → Indomie Goreng  (⚠️ Duplicate!)
```

#### Cara Deteksi:
1. Sistem membandingkan **SKU_description** dari ProductBusiness master
2. Jika 2 atau lebih SKU punya nama produk yang sama → terdeteksi duplicate
3. Sistem menandai dengan **badge kuning** dan **icon warning**

#### Visual Indicator:

| Tampilan | Arti |
|----------|------|
| 🔶 Badge kuning | SKU terdeteksi duplicate |
| Tooltip saat hover | Menampilkan: nama produk, SKU yang disarankan |
| Tab "SKU Duplicate" | Filter khusus SO dengan duplicate |

#### Cara Memperbaiki:

1. **Lihat di tabel:**
   - SKU dengan badge kuning = ada duplicate
   - Hover mouse untuk lihat detail

2. **Klik SKU kuning:**
   - Modal form akan terbuka
   - Tampilan:
     * Info produk yang duplicate
     * SKU saat ini
     * SKU yang disarankan (berdasarkan qty terbanyak)
     * Pilihan SKU lain untuk produk yang sama

3. **Pilih SKU yang benar:**
   - Pilih dari dropdown
   - Atau ketik manual SKU baru
   - Klik **Simpan**

4. **Sistem melakukan:**
   - Update SKU ke yang baru
   - Re-validasi stock untuk SKU baru
   - Re-check duplicate status
   - Tampilkan notifikasi sukses

#### Filter Tab:

Gunakan tab **"🔶 SKU Duplicate"** untuk:
- Melihat semua SO yang punya duplicate SKU
- Badge menampilkan jumlah SO bermasalah
- Fokus perbaikan SKU duplicate

#### Catatan Penting:

⚠️ **SKU Duplicate bukan error blocking** - SO tetap bisa masuk "Aman Dikirim"  
✅ **Rekomendasi:** Perbaiki duplicate sebelum kirim untuk menghindari kesalahan  
📊 **Log Audit:** Semua perubahan SKU dicatat dengan user ID dan timestamp

### 7.6 Kirim ke RCM

1. Pastikan semua data sudah valid (tidak ada merah)
2. Pilih SO yang akan dikirim (checkbox)
3. Klik **Send to RCM**
4. Tunggu proses sync selesai
5. Cek status: Sent = berhasil

---

## 8. Modul Sales Approval

### 8.1 Deskripsi

Modul SO Approval digunakan untuk mereview dan menyetujui Sales Order sebelum diproses lebih lanjut. Semua SO yang sudah dikirim ke RCM akan masuk ke approval queue.

### 8.2 Akses Menu

1. Klik menu **Sales Approval** di sidebar
2. Pilih:
   - **Approval Dashboard** - Ringkasan dan statistik
   - **SO Approvals** - Daftar SO menunggu approval

### 8.3 Approval Dashboard

Dashboard menampilkan:
- **Total Pending** - Jumlah SO menunggu approval
- **Urgent** - SO yang melebihi credit limit
- **Approved Today** - SO disetujui hari ini
- **Rejected Today** - SO ditolak hari ini
- **Ringkasan Pending** - Normal vs Urgent
- **Grafik Trend** - Tren approval 7 hari terakhir

### 8.4 Daftar SO Approvals

#### Tab Filter:
| Tab | Deskripsi |
|-----|-----------|
| **Semua** | Semua SO approval |
| **Pending** | SO menunggu approval |
| **Urgent** | SO over credit limit (prioritas) |
| **Approved** | SO sudah disetujui |
| **Rejected** | SO ditolak |

#### Informasi yang Ditampilkan:
- Kode Approval
- No SO
- Retailer (kode & nama)
- Tanggal SO
- Nilai SO
- Status (Pending/Approved/Rejected)
- Urgent Flag (merah jika over credit)

### 8.5 Cara Approve/Reject SO

1. Klik SO di daftar untuk melihat detail
2. Review informasi:
   - Data SO (nomor, tanggal, nilai)
   - Info Retailer
   - Credit Limit vs Current AR
   - Over Limit % (jika ada)
   - Detail Item (SKU, qty, harga)
3. Pilih aksi:
   - **Approve** - Setujui SO (bisa tambah catatan)
   - **Reject** - Tolak SO (wajib isi alasan)

### 8.6 Status Urgent

SO ditandai **URGENT** (merah) jika:
- Customer sudah **melebihi credit limit**
- Perlu perhatian lebih sebelum approve
- Ditampilkan di tab terpisah untuk prioritas

### 8.7 Tips

- Cek tab **Urgent** terlebih dahulu
- Perhatikan **Over Limit %** sebelum approve
- Gunakan **Rejection Reason** yang jelas untuk SO ditolak
- Dashboard auto-refresh setiap beberapa menit

---

## 9. Modul Warehouse - Stock Realtime

### 9.1 Deskripsi

Modul Stock Realtime menampilkan data stock **langsung dari RCM** (sistem utama) secara realtime. Tidak perlu proses sinkronisasi manual, data selalu up-to-date sesuai kondisi gudang.

### 9.2 Akses Menu

**Navigasi:** `Warehouse` → `Stock Realtime`  
**URL:** `/admin/stock-realtime`

### 9.3 Tampilan Utama

Halaman Stock Realtime terdiri dari 3 bagian:

#### Filter Section
| Filter | Deskripsi |
|--------|-----------|
| **Area** | Filter stock berdasarkan area/cabang gudang |
| **Cari SKU** | Pencarian berdasarkan kode SKU atau nama produk |
| **Per Halaman** | Jumlah data per halaman (10/25/50/100) |
| **Reset** | Kembalikan semua filter ke default |

#### Info Banner
Menampilkan informasi bahwa data stock diambil **langsung dari RCM** secara realtime.

#### Tabel Data Stock
| Kolom | Deskripsi |
|-------|-----------|
| **SKU Code** | Kode produk (Product Business Code) |
| **Area** | Nama area/cabang gudang dengan kode |
| **Stock** | Jumlah stock tersedia di semua rak |
| **Jumlah Rak** | Berapa banyak rak yang menyimpan produk ini |
| **Last Update** | Waktu terakhir ada perubahan stock |
| **Aksi** | Tombol untuk melihat detail |

### 9.4 Cara Menggunakan

#### Mencari Stock SKU Tertentu:
1. Ketik kode SKU atau nama produk di kolom **Cari SKU**
2. Tunggu hasil pencarian muncul (debounce 500ms)
3. Data akan otomatis difilter sesuai kata kunci

#### Filter Berdasarkan Area:
1. Klik dropdown **Area**
2. Pilih area/cabang gudang yang diinginkan
3. Data stock akan difilter hanya untuk area tersebut

#### Melihat Detail Stock:
1. Klik tombol **Detail** pada baris SKU yang diinginkan
2. Halaman detail akan menampilkan:
   - Informasi SKU dan Area
   - Total stock saat ini
   - **Riwayat Movement** (50 transaksi terakhir)

### 9.5 Halaman Stock Detail

Menampilkan detail stock per SKU per Area dengan informasi:

#### Informasi Stock
- SKU Code
- Area/Cabang
- Total Stock saat ini

#### Riwayat Movement (50 Terakhir)
| Kolom | Deskripsi |
|-------|-----------|
| **Tanggal** | Waktu transaksi |
| **No. Referensi** | Nomor dokumen transaksi |
| **Tipe** | Jenis transaksi (lihat tabel di bawah) |
| **Lokasi Rack** | Kode rak tempat penyimpanan |
| **Stock Masuk** | Qty masuk (hijau) |
| **Stock Keluar** | Qty keluar (merah) |
| **Saldo Akhir** | Stock akhir setelah transaksi |

#### Tipe Movement
| Tipe | Badge | Deskripsi |
|------|-------|-----------|
| **STOCK_IN** | 🟢 Hijau | Stock masuk (penerimaan) |
| **STOCK_OUT** | 🔴 Merah | Stock keluar (pengeluaran) |
| **RETURN** | 🟣 Ungu | Barang retur |
| **ADJUSTMENT** | 🔵 Biru | Penyesuaian stock |
| **TRANSIT** | 🟡 Amber | Mutasi antar gudang |
| **RACK_TRANSFER** | ⚫ Abu | Pindah antar rak |
| **OTHER** | ⚫ Abu | Transaksi lainnya |

### 9.6 Catatan Teknis

- **Data Realtime**: Stock diambil langsung dari RCM, tidak ada delay sync
- **Exclude Transit**: Stock di lokasi Transit tidak dihitung dalam total
- **Performance**: Query optimized dengan index pada area dan SKU
- **Pagination**: Data dipaginate untuk performa optimal

### 9.7 Tips

- Gunakan filter **Area** untuk mempercepat pencarian di gudang tertentu
- Cek **Riwayat Movement** untuk trace perubahan stock
- Badge **TRANSIT** menunjukkan barang dalam perjalanan antar gudang
- Data auto-refresh saat filter berubah

---

## 10. Tips & Troubleshooting

### 10.1 Tips Umum

| Tips | Penjelasan |
|------|------------|
| **Refresh data** | Tekan F5 atau klik logo untuk refresh |
| **Export data** | Klik ikon Download (jika tersedia) |
| **Ubah pagination** | Pilih 10/25/50/100 di bawah tabel |
| **Reset filter** | Klik tombol Reset di panel filter |

### 10.2 Troubleshooting

**Q: Data tidak muncul / kosong**
- Cek filter yang aktif, mungkin terlalu ketat
- Klik Reset filter
- Refresh halaman

**Q: WhatsApp tidak terbuka**
- Pastikan WhatsApp Web/Desktop terinstall
- Cek apakah nomor HP valid

**Q: Map tidak bisa dibuka**
- Customer tidak memiliki koordinat GPS
- Hubungi admin untuk update data lokasi

**Q: Import CSV gagal**
- Pastikan format file benar (.csv)
- Cek delimiter (harus koma atau semicolon)
- Pastikan encoding UTF-8

**Q: Tombol tidak berfungsi**
- Clear cache browser (Ctrl+Shift+Delete)
- Coba browser lain
- Hubungi admin IT

**Q: Stock Realtime tidak muncul**
- Pastikan koneksi ke RCM tersedia
- Coba filter dengan Area terlebih dahulu
- Refresh halaman

---

## 10. Modul History - SKU History & Export

### 10.1 Akses Menu

**Navigasi:** `History & Reports` → `SKU History`  
**URL:** `/admin/sku-histories`

### 10.2 Tentang SKU History

Modul ini digunakan untuk melacak perjalanan SKU (Stock Keeping Unit) dari awal keluar barang (BKB) hingga sampai ke invoice, dengan analisis pricing dan margin keuntungan.

**Data Flow Tracking:**
```
BKB → Picking List → Dispatch → Invoice → SKU Detail → Product Master
```

### 10.3 Tampilan List

Tabel menampilkan data dasar SKU history:

| Kolom | Deskripsi |
|-------|-----------|
| **Inv Out Date** | Tanggal keluar barang |
| **Inv Out Code** | Kode invoice out (BKB) |
| **BKB Code** | Kode Bukti Keluar Barang |
| **Dispatch Code** | Kode dokumen dispatch |
| **SO Number** | Nomor Sales Order |

**Filter:**
- **Date From**: Tanggal awal
- **Date Until**: Tanggal akhir
- Default: Menampilkan data dari 1 Januari 2025

### 10.4 View Detail (Hierarchy)

Klik "View" pada row untuk melihat detail lengkap dengan hierarki data:

**Section 1: Basic Info**
- Inv Out Code
- BKB Code
- Tanggal

**Section 2: Hierarchy Table**

Tabel lengkap menampilkan breakdown per SKU dengan kolom:

| Kolom | Deskripsi |
|-------|-----------|
| Dispatch Code | Kode dispatch |
| Invoice Number | Nomor invoice |
| SKU | Kode SKU |
| Description | Nama produk |
| Qty | Jumlah unit |
| Unit | Satuan (pcs, box, dll) |
| Unit Price (Invoice) | Harga jual per unit |
| Harga Beli/Pcs (Master) | Harga beli dari master |
| Net Value (Total Jual) | Total nilai penjualan |
| Total Harga Beli | Total biaya pembelian |
| Margin % | Persentase keuntungan |

**Rumus Margin:**
```
Margin % = 100 - ((Total Harga Beli / Net Value) × 100)
```

### 10.5 Export ke CSV

Fitur export memungkinkan Anda mengunduh data lengkap SKU History dengan semua detail pricing dan margin dalam format CSV.

#### 10.5.1 Cara Export

1. Buka halaman SKU History
2. Set filter tanggal jika diperlukan
3. Klik tombol **Export** (icon download) di pojok kanan atas
4. Export akan diproses di background
5. Notifikasi sukses akan muncul setelah export selesai
6. Download file CSV dari notification panel

#### 10.5.2 Kolom Export CSV

File CSV hasil export berisi 14 kolom:

1. **Date** - Tanggal transaksi
2. **Inv Out Code** - Kode invoice out
3. **BKB Code** - Kode BKB
4. **Dispatch Code** - Kode dispatch
5. **Invoice Number** - Nomor invoice
6. **SKU** - Kode SKU
7. **Description** - Deskripsi produk
8. **Qty** - Quantity
9. **Unit** - Satuan
10. **Unit Price (Invoice)** - Harga jual per unit (formatted 2 desimal)
11. **Harga Beli/Pcs (Master)** - Harga beli per unit (formatted 2 desimal)
12. **Net Value (Total Jual)** - Total nilai jual (formatted 2 desimal)
13. **Total Harga Beli** - Total harga beli (formatted 2 desimal)
14. **Margin %** - Margin keuntungan dalam % (formatted 2 desimal + % symbol)

#### 10.5.3 Format File

- **Nama File**: `sku_history_detail_YYYYMMDDHHmmss.csv`
- **Delimiter**: Comma (,)
- **Encoding**: UTF-8
- **Format Angka**: 2 desimal, separator titik (.)

#### 10.5.4 Tips Export

✅ **Do's:**
- Gunakan filter tanggal untuk membatasi data
- Export dilakukan via background job (tidak perlu menunggu)
- Cek notification panel untuk status export
- Download segera setelah export selesai

❌ **Don'ts:**
- Jangan export tanpa filter jika data sangat banyak
- Jangan close browser saat export (job tetap berjalan di server)
- Jangan spam tombol export (max 1 export per waktu)

### 10.6 Use Cases

**1. Analisis Margin Produk**
- Lihat margin per SKU untuk identifikasi produk dengan profit tertinggi
- Bandingkan harga jual vs harga beli

**2. Audit Trail**
- Tracking perjalanan barang dari BKB sampai invoice
- Validasi pricing di setiap tahap

**3. Reporting**
- Export data untuk laporan bulanan
- Analisis performa penjualan per produk

**4. Pricing Review**
- Cek konsistensi harga jual vs master
- Identifikasi anomali pricing

---

## 11. Tips & Troubleshooting

### 11.1 Tips Penggunaan

**Gunakan Filter**
- Selalu gunakan filter untuk mempercepat pencarian
- Simpan filter favorit untuk penggunaan berulang

**Sorting**
- Klik header kolom untuk sorting
- Shift + Click untuk multi-column sorting

**Pagination**
- Ubah jumlah item per halaman (10, 25, 50, 100)
- Gunakan keyboard shortcut untuk navigasi

**Export Data**
- Export hanya data yang diperlukan untuk performa lebih baik
- Gunakan filter sebelum export

**Browser Support**
- Gunakan Chrome atau Firefox versi terbaru
- Clear cache jika ada masalah tampilan

### 11.2 Troubleshooting

**Q: Data tidak muncul**
- Cek filter yang aktif
- Pastikan tanggal range sudah benar
- Refresh halaman (F5)

**Q: WhatsApp tidak bisa dibuka**
- Pastikan nomor HP customer terisi
- Cek apakah WhatsApp sudah terinstall
- Jika pakai WhatsApp Web, login dulu

**Q: Map tidak bisa dibuka**
- Customer tidak memiliki koordinat GPS
- Hubungi admin untuk update data lokasi

**Q: Import CSV gagal**
- Pastikan format file benar (.csv)
- Cek delimiter (harus koma atau semicolon)
- Pastikan encoding UTF-8

**Q: Tombol tidak berfungsi**
- Clear cache browser (Ctrl+Shift+Delete)
- Coba browser lain
- Hubungi admin IT

**Q: Stock Realtime tidak muncul**
- Pastikan koneksi ke RCM tersedia
- Coba filter dengan Area terlebih dahulu
- Refresh halaman

**Q: Export SKU History gagal atau tidak ada data**
- Pastikan filter tanggal sudah diset
- Export diproses via background job, cek notifikasi setelah beberapa saat
- Jika kolom kosong, hubungi admin IT untuk cek query

### 11.3 Kontak Support

Jika mengalami masalah:
- Email: support@domain.com
- WhatsApp: 08xx-xxxx-xxxx
- Internal: ext. 123

---

## Lampiran

### A. Keyboard Shortcuts

| Shortcut | Fungsi |
|----------|--------|
| `Ctrl + F` | Focus ke search |
| `Enter` | Eksekusi pencarian |
| `Esc` | Tutup modal/popup |
| `F5` | Refresh halaman |

### B. Glossary

| Istilah | Definisi |
|---------|----------|
| **AR** | Account Receivable - Piutang |
| **Outstanding** | Nilai tagihan yang belum dibayar |
| **SO** | Sales Order - Order penjualan |
| **RCM** | Retail Chain Management - Sistem utama |
| **PIC** | Person In Charge - Contact person |
| **Credit Limit** | Batas maksimal piutang customer |
| **Gantungan** | Istilah lokal untuk hutang/piutang belum lunas |
| **Urgent** | SO yang melebihi credit limit |
| **Transit** | Barang dalam perjalanan antar gudang |
| **Movement** | Transaksi perubahan stock (masuk/keluar) |
| **BKB** | Bukti Keluar Barang - Dokumen awal keluar stock |
| **Picking List** | Daftar barang untuk diambil dari rak |
| **Dispatch** | Dokumen pengiriman barang |
| **Margin %** | Persentase keuntungan: (Harga Jual - Harga Beli) / Harga Jual |

### C. Changelog

| Versi | Tanggal | Perubahan |
|-------|---------|-----------|
| 1.3 | 2026-02-01 | Tambah modul SKU History & Export |
| 1.2 | 2026-01-27 | Tambah modul Stock Realtime (Warehouse) |
| 1.1 | 2026-01-26 | Tambah modul SO Approval |
| 1.0 | 2026-01-22 | Initial release |

---

*Dokumen ini akan diupdate seiring penambahan fitur baru.*
