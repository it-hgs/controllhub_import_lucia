<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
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
    
    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadPdf')
                ->label('Download Panduan PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(asset('assets/docs/Panduan DOME IMPORT.pdf'))
                ->openUrlInNewTab(),
        ];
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
                    'Setelah import, klik tombol <strong>"Validasi Lengkap"</strong> untuk melakukan pengecekan:',
                    '[OK] Cek kode toko apakah terdaftar di master retailer',
                    '[OK] Cek kode SKU apakah valid di master produk',
                    '[OK] Cek ketersediaan stock di gudang',
                    '[OK] Cek apakah toko punya gantungan (dicek langsung ke database RCM)',
                    '[OK] Cek SO duplikat/double',
                    '[OK] Cek SKU duplicate (produk sama tapi SKU beda)',
                    '[OK] Cek SKU deprecated/tidak aktif (ada pengganti)',
                    '[OK] Cek nilai pesanan minimal Rp 55.000',
                    '<hr class="my-2">',
                    'Validasi hanya dijalankan pada SO dengan status <code>PENDING</code> (belum di-generate)',
                    'Notifikasi "X OK (Aman Dikirim)" akan sesuai dengan badge tab "Aman Dikirim"',
                ],
                'tips' => [
                    'Klik tombol "Validasi Lengkap" setelah import dan set area',
                    'Validasi memakan waktu beberapa detik tergantung jumlah SO',
                    'Gantungan dicek real-time berdasarkan retailer_code ke database RCM',
                    'SO dengan invoice_status selain PENDING tidak akan divalidasi',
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
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-red-100 text-red-800">[BLOCKING] Kode SKU Salah</span> - SKU tidak ada di master, hubungi IT untuk tambah SKU',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-yellow-100 text-yellow-800">[BLOCKING] Stock Kurang</span> - Stok tidak mencukupi, koordinasi dengan gudang',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-red-100 text-red-800">[BLOCKING] Toko Tidak Ada</span> - Kode toko tidak valid, hubungi sales admin',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-red-100 text-red-800">[BLOCKING] SO Duplikat</span> - SO sudah pernah diimport, TIDAK BISA dikirim',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-red-100 text-red-800">[BLOCKING] Gantungan (AR)</span> - Toko punya hutang (invoice tahun >= 2022 belum lunas), TIDAK BISA dikirim sampai lunas',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-red-100 text-red-800">[BLOCKING] Order &lt; 55rb</span> - Total pesanan dibawah minimum, TIDAK BISA dikirim',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-orange-100 text-orange-800">[BLOCKING] SKU Deprecated</span> - SKU sudah tidak aktif/digantikan, klik tombol "Ganti SKU" untuk otomatis ganti ke SKU baru',
                    '<span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-yellow-100 text-yellow-800">[WARNING] SKU Duplicate</span> - Produk sama diorder dengan SKU berbeda, klik SKU kuning untuk perbaiki (tidak blocking)',
                ],
                'tips' => [
                    'Prioritaskan penanganan error SKU dan Toko karena bersifat BLOCKING',
                    'SO Duplikat, Gantungan, Order < 55rb, dan SKU Deprecated akan di-BLOCK saat generate invoice',
                    'SKU Duplicate hanya WARNING, tidak menghalangi generate invoice',
                    'Gantungan dicek langsung dari database RCM (invoice tahun >= 2022 yang belum ada pembayaran)',
                ],
            ],
            [
                'number' => 4,
                'title' => 'Pilih SO untuk Draft Siap Kirim',
                'description' => 'Pilih SO yang sudah valid untuk dikirim ke Draft',
                'icon' => 'heroicon-o-clipboard-document-check',
                'color' => 'success',
                'details' => [
                    'Filter data SO dengan tab <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-md bg-green-100 text-green-800">Aman Dikirim</span>',
                    '<strong>Persyaratan SO Masuk Tab "Aman Dikirim" (Kriteria BLOCKING):</strong>',
                    '[OK] Area sudah dipilih (<code>rec_areacode</code> tidak kosong)',
                    '[OK] Sudah divalidasi (klik tombol "Validasi Lengkap" terlebih dahulu - <code>validated_at</code> tidak kosong)',
                    '[OK] Belum pernah di-generate invoice (<code>invoice_status = PENDING</code>)',
                    '[OK] Net Value minimal <strong>Rp 55.000</strong>',
                    '[OK] <span class="text-red-600 font-bold">TIDAK ada Gantungan/AR</span> - Dicek langsung ke database RCM (invoice tahun >= 2022 yang belum lunas)',
                    '[OK] <span class="text-red-600 font-bold">TIDAK duplikat</span> dengan SO lain (<code>is_duplicate != true</code>)',
                    '[OK] <span class="text-red-600 font-bold">TIDAK ada SKU Deprecated</span> (<code>has_deprecated_sku != true</code>)',
                    '[OK] Toko valid (<code>is_retailer_valid != false</code>)',
                    '[OK] SKU valid (<code>is_sku_valid != false</code>)',
                    '[OK] Stock cukup (<code>is_stock_sufficient != false</code>)',
                    '<hr class="my-2">',
                    'Centang SO yang ingin diproses',
                    'Klik tombol <strong>Generate Ready (Draft Siap Kirim)</strong>',
                    'Data akan pindah ke halaman <strong>SO Siap kirim Heading</strong>',
                    'Status SO akan berubah menjadi "GENERATED"',
                ],
                'tips' => [
                    '<strong>Notifikasi "X OK (Aman Dikirim)" akan SAMA dengan badge tab "Aman Dikirim"</strong>',
                    'Tombol "Validasi Lengkap" hanya memvalidasi SO dengan status PENDING (belum di-generate)',
                    'Gantungan dicek secara real-time ke database RCM berdasarkan <code>retailer_code</code>',
                    'Duplicate SKU hanya WARNING, TIDAK blocking kecuali SKU deprecated',
                    'Jika notifikasi dan badge tidak match, lakukan refresh halaman',
                    'Bisa memilih sebagian atau semua SO di tab Aman Dikirim',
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
                'title' => 'Kirim ke RCM',
                'description' => 'Kirim data yang sudah di-lock ke database RCM',
                'icon' => 'heroicon-o-paper-airplane',
                'color' => 'success',
                'details' => [
                    'Pilih invoice yang sudah <strong>di-lock</strong>',
                    'Klik tombol <strong>Kirim ke RCM</strong>',
                    'Sistem akan mengirim data ke RCM',
                    'Tunggu proses pengiriman selesai',
                    'Status akan berubah menjadi <span class="text-green-600">✅ Terkirim</span>',
                    'Invoice akan pindah ke history/log terkirim',
                ],
                'tips' => [
                    'Pastikan koneksi pengiriman ke RCM stabil',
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
