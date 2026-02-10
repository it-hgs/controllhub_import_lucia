<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Enums\Width;

class TutorialImport extends Page
{
    protected Width|string|null $maxContentWidth = Width::Full;
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationLabel = 'Tutorial Import';
    protected static ?string $title = 'Tutorial Sistem Import Vendor ke RCM';
    protected static string|\UnitEnum|null $navigationGroup = 'Bantuan';
    protected static ?int $navigationSort = 100;

    public function getView(): string
    {
        return 'filament.pages.tutorial-import';
    }

    /**
     * Get tutorial steps
     */
    public function getSteps(): array
    {
        return [
            [
                'number' => 1,
                'title' => 'Import CSV Vendor (Header & Detail)',
                'description' => 'Upload file CSV Header dan Detail sekaligus dari vendor',
                'icon' => 'heroicon-o-arrow-up-tray',
                'color' => 'primary',
                'details' => [
                    'Buka menu <strong>Vendor SO → Import Vendor SO H</strong>',
                    'Pilih file CSV <strong>Header</strong> (dome476_salesorders_*.csv)',
                    'Pilih file CSV <strong>Detail</strong> (dome476_salesorder_items_*.csv)',
                    'Pilih <strong>Area Gudang</strong> yang sesuai',
                    'Klik <strong>Import</strong> dan tunggu proses selesai',
                    'Sistem akan otomatis memproses kedua file sekaligus',
                ],
                'tips' => [
                    'Upload Header dan Detail bersamaan dalam satu proses',
                    'Format file harus CSV dengan delimiter semicolon (;) atau comma (,)',
                    'Pastikan SO Number di detail cocok dengan header',
                ],
            ],
            [
                'number' => 2,
                'title' => 'Validasi Data Otomatis',
                'description' => 'Sistem melakukan validasi otomatis terhadap data yang diimport',
                'icon' => 'heroicon-o-shield-check',
                'color' => 'info',
                'details' => [
                    'Setelah import, sistem otomatis melakukan validasi:',
                    '✅ Cek kode toko apakah terdaftar',
                    '✅ Cek kode SKU apakah valid',
                    '✅ Cek ketersediaan stock',
                    '✅ Cek apakah toko punya gantungan',
                    '✅ Cek SO duplikat/double',
                    '✅ Cek SKU duplicate (produk sama tapi SKU beda)',
                    '✅ Cek SKU deprecated/tidak aktif (ada pengganti)',
                ],
                'tips' => [
                    'Validasi berjalan otomatis, tidak perlu action dari user',
                    'Proses validasi memakan waktu beberapa detik',
                ],
            ],
            [
                'number' => 3,
                'title' => 'Review & Perbaiki Data Bermasalah',
                'description' => 'Periksa dan perbaiki data yang bermasalah',
                'icon' => 'heroicon-o-exclamation-triangle',
                'color' => 'warning',
                'details' => [
                    'Buka menu <strong>Vendor SO → List Vendor SO</strong>',
                    'Gunakan tab filter untuk melihat status data:',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-red-100 text-red-800">Kode SKU Salah</span> - SKU tidak ada di master, hubungi IT untuk tambah SKU',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-yellow-100 text-yellow-800">Stock Kurang</span> - Stok tidak mencukupi, koordinasi dengan gudang',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-red-100 text-red-800">Toko Tidak Ada</span> - Kode toko tidak valid, hubungi sales admin',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-red-100 text-red-800">SO Duplikat</span> - SO sudah pernah diimport, TIDAK BISA dikirim',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-red-100 text-red-800">Gantungan (AR)</span> - Toko punya hutang, TIDAK BISA dikirim sampai lunas',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-red-100 text-red-800">Order &lt; 55rb</span> - Total pesanan dibawah minimum, TIDAK BISA dikirim',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-yellow-100 text-yellow-800">SKU Duplicate</span> - Produk sama diorder dengan SKU berbeda, klik SKU kuning untuk perbaiki',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-orange-100 text-orange-800">SKU Deprecated</span> - SKU sudah tidak aktif/digantikan, klik tombol "Ganti SKU" untuk otomatis ganti ke SKU baru',
                ],
                'tips' => [
                    'Prioritaskan penanganan error SKU dan Toko karena bersifat blocking',
                    'SO Duplikat, Gantungan, dan Order < 55rb akan di-BLOCK saat generate invoice',
                    'Stock kurang bisa dikomunikasikan dengan vendor untuk adjustment',
                ],
            ],
            [
                'number' => 4,
                'title' => 'Pilih SO untuk Draft Siap Kirim',
                'description' => 'Pilih SO yang sudah valid untuk dikirim ke Draft',
                'icon' => 'heroicon-o-clipboard-document-check',
                'color' => 'success',
                'details' => [
                    'Filter data SO dengan status <span class="text-green-600">✅ Aman Dikirim</span>',
                    'Centang SO yang ingin diproses',
                    'Klik tombol <strong>Kirim ke Draft Siap Kirim</strong>',
                    'Data akan pindah ke halaman <strong>Invoice Ready</strong>',
                    'Status SO akan berubah menjadi "draft ready"',
                ],
                'tips' => [
                    'Hanya SO yang lolos validasi yang bisa dipilih',
                    'Bisa memilih sebagian atau semua SO yang valid',
                    'SO yang belum dipilih tetap ada di daftar Vendor SO',
                ],
            ],
            [
                'number' => 5,
                'title' => 'Verifikasi dan Lock Invoice',
                'description' => 'Lakukan verifikasi final dan lock sebelum kirim',
                'icon' => 'heroicon-o-lock-closed',
                'color' => 'warning',
                'details' => [
                    'Buka menu <strong>Invoice Ready</strong>',
                    'Review kembali data SO yang masuk:',
                    '- Cek detail item dan quantity',
                    '- Pastikan harga sudah sesuai',
                    '- Verifikasi alamat pengiriman',
                    'Klik tombol <strong>Verifikasi</strong> untuk setiap invoice',
                    'Klik tombol <strong>Lock</strong> untuk mengunci data',
                    'Data yang sudah di-lock tidak bisa diubah lagi',
                ],
                'tips' => [
                    'Verifikasi dilakukan per invoice, bukan batch',
                    'Setelah lock, data tidak bisa diubah - pastikan sudah benar',
                    'Gunakan fitur preview untuk cek detail invoice',
                ],
            ],
            [
                'number' => 6,
                'title' => 'Kirim ke SQL Server RCM',
                'description' => 'Kirim data yang sudah di-lock ke database RCM',
                'icon' => 'heroicon-o-paper-airplane',
                'color' => 'success',
                'details' => [
                    'Pilih invoice yang sudah <strong>di-lock</strong>',
                    'Klik tombol <strong>Kirim ke RCM</strong>',
                    'Sistem akan mengirim data ke SQL Server RCM',
                    'Tunggu proses pengiriman selesai',
                    'Status akan berubah menjadi <span class="text-green-600">✅ Terkirim</span>',
                    'Invoice akan pindah ke history/log terkirim',
                ],
                'tips' => [
                    'Pastikan koneksi ke SQL Server stabil',
                    'Proses pengiriman berjalan secara batch untuk efisiensi',
                    'Jika gagal, cek error message dan coba kirim ulang',
                    'Data yang terkirim bisa dilihat di menu History/Log',
                ],
            ],
        ];
    }

    /**
     * Get FAQ items
     */
    public function getFaqs(): array
    {
        return [
            [
                'question' => 'Apa itu Gantungan?',
                'answer' => 'Gantungan adalah invoice yang belum dibayar/lunas oleh toko. Toko dengan gantungan tidak bisa diproses orderannya sampai gantungan dilunasi. Koordinasi dengan tim finance untuk penanganan.',
            ],
            [
                'question' => 'Bagaimana jika SKU tidak ditemukan?',
                'answer' => 'SKU harus didaftarkan dulu di master produk RCM. Hubungi tim IT untuk menambahkan SKU baru. SO dengan SKU tidak valid tidak bisa lanjut ke tahap Draft.',
            ],
            [
                'question' => 'Bagaimana jika toko tidak ada di sistem?',
                'answer' => 'Toko harus didaftarkan dulu di master retailer RCM. Hubungi tim sales admin untuk registrasi toko baru. SO dengan kode toko tidak valid akan di-block oleh sistem.',
            ],
            [
                'question' => 'Apa yang dimaksud dengan SO Double?',
                'answer' => 'SO Double adalah Sales Order yang sudah pernah diimport sebelumnya. Sistem akan mendeteksi duplikasi berdasarkan nomor SO. Pastikan tidak mengimport data yang sama dua kali.',
            ],
            [
                'question' => 'Apakah data yang sudah di-Lock bisa diubah?',
                'answer' => 'Tidak, setelah invoice di-lock, data tidak bisa diubah lagi. Pastikan semua data sudah benar sebelum melakukan Lock. Lock adalah langkah final sebelum kirim ke RCM.',
            ],
            [
                'question' => 'Bagaimana jika pengiriman ke RCM gagal?',
                'answer' => 'Cek error message di halaman Invoice Ready. Biasanya karena koneksi terputus atau data duplikat di RCM. Coba kirim ulang setelah masalah teratasi. Data yang gagal tidak akan pindah ke history.',
            ],
            [
                'question' => 'Apakah bisa import Header dan Detail secara terpisah?',
                'answer' => 'Tidak, sistem baru mengharuskan upload Header dan Detail bersamaan dalam satu proses. Ini untuk memastikan konsistensi data dan mempercepat proses import.',
            ],
            [
                'question' => 'Apa itu SKU Duplicate?',
                'answer' => 'SKU Duplicate terdeteksi ketika ada produk yang sama (berdasarkan nama produk di master) tapi diorder dengan SKU yang berbeda. Contoh: Indomie Goreng ada SKU ABC123 dan XYZ789 dalam SO yang sama. Sistem akan memberikan warning kuning dan menyarankan SKU yang benar. Klik SKU kuning di tabel untuk memperbaiki secara manual.',
            ],
            [
                'question' => 'Bagaimana cara memperbaiki SKU Duplicate?',
                'answer' => 'Klik langsung pada SKU yang berwarna kuning dengan badge duplicate. Sistem akan membuka modal form yang menampilkan SKU saat ini, SKU yang disarankan, dan pilihan SKU lain untuk produk yang sama. Pilih SKU yang benar, lalu klik Simpan. Sistem akan otomatis melakukan re-validasi stock untuk SKU yang baru.',
            ],
            [
                'question' => 'Apa itu SKU Deprecated/Tidak Aktif?',
                'answer' => 'SKU Deprecated adalah SKU yang sudah tidak aktif, digantikan, atau dihentikan produksinya. Sistem akan memberikan warning berwarna oranye (🟠) dan menampilkan tombol "Ganti SKU" jika ada SKU pengganti yang tersedia. Data SKU deprecated dikelola oleh admin di menu Master Data → SKU Replacement.',
            ],
            [
                'question' => 'Bagaimana cara mengganti SKU Deprecated?',
                'answer' => 'Jika SKU terdeteksi deprecated dan ada SKU pengganti, akan muncul tombol "Ganti SKU" berwarna kuning di kolom action. Cukup klik tombol tersebut dan konfirmasi. Sistem akan otomatis mengganti SKU ke versi baru, mengambil nama produk dari master, dan melakukan re-validasi stock. Catatan perubahan SKU akan tersimpan untuk tracking.',
            ],
            [
                'question' => 'Apakah perubahan SKU tercatat di sistem?',
                'answer' => 'Ya, setiap perubahan SKU (baik karena deprecated maupun duplicate) akan dicatat di sistem. Catatan meliputi: SKU asli, SKU baru, waktu perubahan, dan user yang mengubah. Catatan ini akan terbawa sampai ke Invoice Ready sehingga bisa di-audit jika diperlukan.',
            ],
            [
                'question' => 'Apa bedanya Draft Siap Kirim dengan Invoice Ready?',
                'answer' => 'Draft Siap Kirim adalah status awal setelah data lolos validasi. Invoice Ready adalah halaman untuk verifikasi final dan lock sebelum dikirim ke RCM. Semua SO di Draft akan masuk ke Invoice Ready.',
            ],
        ];
    }
}
