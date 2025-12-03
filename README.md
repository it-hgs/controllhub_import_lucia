# DOME - Sales Invoice Sync System

Sistem ini dibangun menggunakan **Laravel Filament** untuk mengelola dan menyinkronkan data Sales Invoice dari file Excel/CSV ke server SQL Server (RCM).

## 📂 Struktur Sistem

### 1. Resources (Filament)

-   **SalesInvoiceHeadResource**: Mengelola header invoice.
    -   **Tables**: `SalesInvoiceHeadsTable` (Menampilkan daftar invoice, status upload, dan aksi).
    -   **Actions**:
        -   `ImportAction`: Upload file Excel/CSV.
        -   `CheckStoreData`: Validasi kode toko dengan master data SQL Server.
        -   `CheckTerms`: Validasi terms pembayaran.
        -   `SendOne`: Kirim satu invoice ke RCM.
        -   `SendSelected` (Bulk): Kirim banyak invoice terpilih.
        -   `SendAllPending`: Kirim semua invoice yang statusnya pending.
-   **SalesInvoiceDetailResource**: Mengelola detail item invoice.

### 2. Services

-   **SalesInvoiceSyncService**: Service utama untuk menangani logika sinkronisasi.
    -   `sendOne()`: Mengirim satu invoice beserta detailnya.
    -   `sendMany()`: Mengirim banyak invoice sekaligus.
    -   `generateOrGetInvImpCode()`: Membuat kode unik untuk sinkronisasi.
    -   `parseDiscountPercentage()`: Konversi format diskon string ("0+3+0") ke float.

### 3. Models

-   **Local (MySQL)**:
    -   `SalesInvoiceHead`: Data header invoice (staging).
    -   `SalesInvoiceDetail`: Data detail invoice (staging).
-   **External (SQL Server / MySQL HR)**:
    -   `MsCabang` (`mysql_hr`): Master data cabang untuk lookup `rec_comcode` & `rec_areacode`.
    -   `Retailer` (`sqlsrv_tgu`): Master data toko untuk validasi.
    -   `SqlServerSalesInvoiceHead` (`sqlsrv_tgu`): Tabel tujuan header di SQL Server.
    -   `SqlServerSalesInvoiceDetail` (`sqlsrv_tgu`): Tabel tujuan detail di SQL Server.

---

## 🗄️ Database Structure

### `sales_invoice_heads` (Staging)

Menyimpan data header invoice sementara sebelum dikirim.

-   `invoice_number`: Primary Key.
-   `site_code`: Kode lokasi (dari Excel).
-   `retailer_code`: Kode toko.
-   `upload_status`: `pending`, `sent`, `failed`.
-   `is_retailer_valid`: Status validasi toko (1=Valid, 0=Invalid).
-   `is_terms_valid`: Status validasi terms (1=Valid, 0=Invalid).

### `sales_invoice_details` (Staging)

Menyimpan detail item per invoice.

-   `invoice_number`: Foreign Key ke Head.
-   `discount_percentage`: Diskon dalam format string (contoh: "2.5+1").

---

## 🚀 Fitur Utama

1.  **Import Excel/CSV**: Upload data invoice massal dengan mudah.
2.  **Validasi Data**:
    -   **Cek Toko**: Memastikan kode toko ada di master data SQL Server.
    -   **Cek Terms**: Memastikan terms pembayaran sesuai dengan tipe toko (Cash/Credit).
3.  **Sinkronisasi ke RCM**:
    -   **Dynamic Branch Selection**: User memilih cabang saat mengirim data. Pilihan ini menentukan `rec_comcode` dan `rec_areacode` di SQL Server.
    -   **Pre-Sync Validation**: Mencegah pengiriman jika data toko atau terms belum valid.
    -   **Error Handling**: Jika gagal, status berubah jadi `failed` dan pesan error tersimpan.
4.  **Notifikasi Database**: Riwayat aksi (Import, Check, Sync) tersimpan di pusat notifikasi (ikon lonceng).
5.  **Preserve Data**: Invoice yang sudah terkirim (`sent`) tidak dihapus, tapi disembunyikan dari tabel utama agar rapi.

---

## 📖 Cara Pemakaian

### 1. Import Data

1.  Klik tombol **Import CSV** di atas tabel.
2.  Upload file Excel/CSV yang berisi data invoice.
3.  Tunggu proses import selesai (muncul notifikasi).

### 2. Validasi Data (Wajib)

Sebelum mengirim, data harus divalidasi:

1.  Klik **Check Data Toko**. Sistem akan mengecek kode toko ke server pusat.
2.  Klik **Check Terms**. Sistem akan memverifikasi kesesuaian terms pembayaran.
3.  Pastikan kolom **Status Toko** dan **Status Terms** berubah menjadi **Valid** (Hijau).

### 3. Kirim ke Server (Sync)

Anda bisa mengirim data dengan 3 cara. Semua cara akan memunculkan popup **Pilih Cabang / Area**:

-   **Kirim Satu per Satu**:

    -   Klik tombol panah (⬆️) di baris invoice yang ingin dikirim.
    -   Pilih Cabang, lalu konfirmasi.

-   **Kirim Massal (Bulk)**:

    -   Centang beberapa invoice di sebelah kiri tabel.
    -   Klik menu **Tindakan** (Bulk Actions) -> **Kirim yang dipilih ke RCM**.
    -   Pilih Cabang, lalu konfirmasi.

-   **Kirim Semua Pending**:
    -   Klik tombol **Kirim Semua Pending** (warna oranye) di bagian atas tabel.
    -   Pilih Cabang, lalu konfirmasi.
    -   Sistem akan mengirim semua invoice yang statusnya masih `pending` atau `failed`.

### 4. Monitoring

-   **Sukses**: Invoice hilang dari tabel (karena status jadi `sent`).
-   **Gagal**: Invoice tetap di tabel, status jadi `failed` (merah). Cek pesan error untuk perbaikan.
-   **Riwayat**: Klik ikon lonceng di pojok kanan atas untuk melihat riwayat proses.

---

## 👨‍💻 Author

Dibuat oleh: **Hagi Ihsan**

-   [GitHub](https://github.com/hagiik)
-   [LinkedIn](https://id.linkedin.com/in/hagiik)
