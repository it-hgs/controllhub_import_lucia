# DOME - Sales Invoice Sync System

Sistem ini dibangun menggunakan **Laravel Filament** untuk mengelola dan menyinkronkan data Sales Invoice dari file Excel/CSV ke server SQL Server (RCM).

## 📂 Struktur Sistem

### 1. Resources (Filament)

-   **SalesInvoiceHeadResource**: Mengelola header invoice.
    -   **Tables**: `SalesInvoiceHeadsTable` (Menampilkan daftar invoice, status upload, dan aksi).
    -   **Actions**:
        -   `ImportAction`: Upload file Excel/CSV (Support Restore Soft Delete).
        -   `verifyAll` (Verifikasi & Validasi Data): Aksi tunggal untuk pengecekan komprehensif.
        -   `SendOne`: Kirim satu invoice ke RCM.
        -   `SendSelected` (Bulk): Kirim banyak invoice terpilih.
        -   `SendAllPending`: Kirim semua invoice yang statusnya pending.
-   **SalesInvoiceDetailResource**: Mengelola detail item invoice.

### 2. Services

-   **SalesInvoiceSyncService**: Service utama untuk menangani logika sinkronisasi.
    -   `validateAndFlag()`: Melakukan validasi total (Integrity, Retailer, Terms, Unique) di backend.
    -   `sendOne()`: Mengirim satu invoice beserta detailnya (dengan Autentikasi User & Strict Insert).
    -   `sendMany()`: Mengirim banyak invoice sekaligus.
    -   `generateOrGetInvImpCode()`: Membuat kode unik untuk sinkronisasi.
    -   `parseDiscountPercentage()`: Konversi format diskon string ("0+3+0") ke float.

### 3. Models

-   **Local (MySQL)**:
    -   `SalesInvoiceHead`: Data header invoice (staging). Menggunakan `SoftDeletes` dan `Prunable`.
    -   `SalesInvoiceDetail`: Data detail invoice (staging). Menggunakan `SoftDeletes` dan `LogsActivity`.
    -   `ActivityLog`: Mencatat audit trail sistem.
-   **External (SQL Server / MySQL HR)**:
    -   `MsCabang` (`mysql_hr`): Master data cabang untuk lookup `rec_comcode` & `rec_areacode`.
    -   `Retailer` (`sqlsrv_tgu`): Master data toko (`tgu_ms_retailer`) untuk validasi.
    -   `SqlServerSalesInvoiceHead` (`sqlsrv_tgu`): Tabel tujuan header di SQL Server.
    -   `SqlServerSalesInvoiceDetail` (`sqlsrv_tgu`): Tabel tujuan detail di SQL Server.

---

## ⚙️ Alur Kerja Sistem (Backend Workflows)

### 1. Mekanisme Import & Soft Deletes

Saat user melakukan import CSV, sistem bekerja dengan logika cerdas:

-   **Data Baru**: Disimpan sebagai record baru.
-   **Data Duplikat (Soft Deleted)**: Jika nomor invoice pernah dihapus sebelumnya (ada di tong sampah/soft delete), sistem akan **me-restore** data tersebut dan mengupdatenya dengan data CSV terbaru. Ini mencegah error duplikasi database.
-   **Progress Bar**: Proses import dipantau secara real-time menggunakan widget progress bar di halaman list.

### 2. Strict Insert-Only & Data Safety (New)

Sistem menerapkan kebijakan keamanan ketat untuk melindungi data historis:

-   **No Update Policy**: Data yang sudah ada di SQL Server **tidak akan pernah di-update**. Sistem menggunakan pengecekan ganda (`Strict Insert`) di backend.
-   **Double Protection**: Sebelum pengiriman, sistem melakukan validasi apakah invoice sudah ada. Jika lolos, di dalam transaksi database dilakukan pengecekan ulang. Jika invoice ditemukan, proses **dibatalkan (Throw Error)**. Ini menjamin data lama tidak tertimpa secara tidak sengaja.
-   **Pre-Send Validation**: Validasi (Integrity, Retailer, Terms, Unique) kini dilakukan otomatis oleh **Backend Service** setiap kali pengiriman dilakukan, tidak hanya mengandalkan tombol verifikasi UI.

### 3. Mekanisme Verifikasi Terpusat

Validasi dilakukan melalui satu tombol **"Verifikasi & Validasi Data"** (atau otomatis saat pengiriman) yang menjalankan 4 pengecekan:

1.  **Integrity Check**: Memastikan Invoice Head memiliki detail barang.
2.  **Retailer Check**: Validasi `retailer_code` terhadap tabel `tgu_ms_retailer` di SQL Server.
3.  **Terms Check**:
    -   Toko Cash -> Harus Invoice Cash (0).
    -   Toko Credit -> Boleh Invoice Credit (>0) **ATAU** Cash (0).
4.  **Unique Check**: Memastikan invoice belum pernah terdaftar di SQL Server RCM sebelumnya.

_Hasil verifikasi dikirim melalui notifikasi terpisah per kategori error untuk memudahkan pembacaan._

### 3. Data Cleanup (Pruning)

Untuk menjaga database tetap ringan:

-   Invoice yang sudah berstatus `sent` (terkirim) dan berusia lebih dari 1 bulan akan **dihapus otomatis** (Pruning) oleh sistem scheduler harian.

### 4. Audit Logging

Setiap aktivitas penting dicatat di fitur **Semua Log Sistem**:

-   **Login/Logout**: Mencatat siapa dan kapan login.
-   **Data Changes**: Setiap perubahan (Create/Update/Delete) pada Invoice dicatat lengkap dengan _Old Value_ vs _New Value_, IP Address, dan User Agent pelakunya.

---

## 🗄️ Database Structure

### `sales_invoice_heads` (Staging)

Menyimpan data header invoice sementara sebelum dikirim.

-   `invoice_number`: Primary Key.
-   `site_code`: Kode lokasi (dari Excel).
-   `retailer_code`: Kode toko.
-   `upload_status`: `pending`, `sent`, `failed`.
-   `is_retailer_valid`: Status validasi toko (Boolean).
-   `is_terms_valid`: Status validasi terms (Boolean).
-   `is_invoice_unique`: Status unik di RCM (Boolean).

---

## 📖 Cara Pemakaian Terbaru

### 1. Import Data

1.  Klik **Import CSV** -> Upload file.
2.  Pantau Progress Bar hingga "Import Selesai" (Hijau).

### 2. Verifikasi Data (Wajib)

1.  Klik tombol **Verifikasi & Validasi Data**.
2.  Konfirmasi pada modal popup.
3.  Tunggu notifikasi hasil. Jika ada error (misal: Toko Tidak Valid), perbaiki data atau hubungi sales terkait.
4.  Pastikan kolom status (Toko, Terms, Unique) sudah **Valid** (Hijau/Centang).

### 3. Kirim ke Server (Sync)

1.  Klik **Kirim Semua Pending** untuk mengirim seluruh data valid.
2.  Pilih Cabang tujuan.
3.  Data sukses akan statusnya berubah menjadi `sent` dan hilang dari view default.

---

## 👨‍💻 Author

Dibuat oleh: **Hagi Ihsan**

-   [GitHub](https://github.com/hagiik)
-   [LinkedIn](https://id.linkedin.com/in/hagiik)
