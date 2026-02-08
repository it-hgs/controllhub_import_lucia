<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Enums\Width;

class TutorialImport extends Page
{
    protected Width|string|null $maxContentWidth = Width::Full;
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationLabel = '📖 Tutorial Import';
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
                'title' => 'Import CSV Vendor (Header)',
                'description' => 'Upload file CSV Header dari vendor',
                'icon' => 'heroicon-o-arrow-up-tray',
                'color' => 'primary',
                'details' => [
                    'Buka menu <strong>Vendor SO → Import Vendor SO H</strong>',
                    'Pilih file CSV header (dome476_salesorders_*.csv)',
                    'Pilih <strong>Area Gudang</strong> yang sesuai',
                    'Klik Import dan tunggu proses selesai',
                ],
                'tips' => [
                    'Format file harus CSV dengan delimiter semicolon (;) atau comma (,)',
                    'Pastikan file memiliki header kolom yang benar',
                ],
            ],
            [
                'number' => 2,
                'title' => 'Import CSV Vendor (Detail)',
                'description' => 'Upload file CSV Detail/Item dari vendor',
                'icon' => 'heroicon-o-arrow-up-tray',
                'color' => 'primary',
                'details' => [
                    'Buka menu <strong>Vendor SO → Import Vendor SO D</strong>',
                    'Pilih file CSV detail (dome476_salesorder_items_*.csv)',
                    'Klik Import dan tunggu proses selesai',
                ],
                'tips' => [
                    'Import detail setelah header berhasil diimport',
                    'SO Number di detail harus cocok dengan header',
                ],
            ],
            [
                'number' => 3,
                'title' => 'Cek Validasi Data',
                'description' => 'Periksa hasil validasi otomatis',
                'icon' => 'heroicon-o-shield-check',
                'color' => 'warning',
                'details' => [
                    'Buka menu <strong>Vendor SO → List Vendor SO</strong>',
                    'Gunakan tab filter untuk melihat status data:',
                    '<span class="text-green-600">✅ Aman Dikirim</span> - Data bersih, siap proses',
                    '<span class="text-red-600">⚠️ Ada Gantungan</span> - Toko punya hutang',
                    '<span class="text-red-600">❌ Toko Tidak Ada</span> - Kode toko tidak valid',
                    '<span class="text-red-600">❌ SKU Tidak Ada</span> - SKU tidak ditemukan',
                    '<span class="text-yellow-600">📦 Stock Kurang</span> - Stok tidak mencukupi',
                ],
                'tips' => [
                    'Fokus pada data di tab "✅ Aman Dikirim" untuk diproses lebih lanjut',
                    'Data bermasalah perlu diperbaiki atau dikomunikasikan ke vendor',
                ],
            ],
            [
                'number' => 4,
                'title' => 'Generate Invoice Staging',
                'description' => 'Buat invoice staging untuk data yang valid',
                'icon' => 'heroicon-o-document-plus',
                'color' => 'success',
                'details' => [
                    'Pilih data SO yang sudah valid',
                    'Klik tombol <strong>Generate Invoice</strong>',
                    'Sistem akan membuat invoice staging otomatis',
                    'Status akan berubah menjadi "draft"',
                ],
                'tips' => [
                    'Hanya generate untuk data yang sudah valid',
                    'Nomor invoice akan di-generate otomatis (INV-YYYYMM-XXXXX)',
                ],
            ],
            [
                'number' => 5,
                'title' => 'Import Invoice Compare (Opsional)',
                'description' => 'Sync dengan data compare dari vendor',
                'icon' => 'heroicon-o-arrows-right-left',
                'color' => 'info',
                'details' => [
                    'Buka menu <strong>Invoice Compare → Import Compare H</strong>',
                    'Upload file compare header (dome477_invoices_*.csv)',
                    'Upload file compare detail (dome477_invoice_items_*.csv)',
                    'Sistem akan mencocokkan dan update data staging',
                ],
                'tips' => [
                    'Compare adalah data final dari vendor',
                    'Perubahan qty/harga akan tercatat di log',
                ],
            ],
            [
                'number' => 6,
                'title' => 'Approve untuk Kirim',
                'description' => 'Review dan approve data sebelum kirim',
                'icon' => 'heroicon-o-check-badge',
                'color' => 'warning',
                'details' => [
                    'Buka menu <strong>Invoice Staging → List Staging</strong>',
                    'Review data yang sudah sync',
                    'Klik tombol <strong>Approve</strong>',
                    'Status akan berubah menjadi "approved"',
                ],
                'tips' => [
                    'Pastikan data sudah benar sebelum approve',
                    'Data yang sudah approved tidak bisa dibatalkan',
                ],
            ],
            [
                'number' => 7,
                'title' => 'Kirim ke SQL Server RCM',
                'description' => 'Kirim data ke database RCM',
                'icon' => 'heroicon-o-paper-airplane',
                'color' => 'success',
                'details' => [
                    'Pilih data staging yang sudah approved',
                    'Klik tombol <strong>Kirim ke RCM</strong>',
                    'Tunggu proses pengiriman selesai',
                    'Status akan berubah menjadi "sent"',
                ],
                'tips' => [
                    'Pastikan koneksi ke SQL Server stabil',
                    'Jika gagal, cek error message dan coba lagi',
                ],
            ],
            [
                'number' => 8,
                'title' => 'Export CSV (Opsional)',
                'description' => 'Download data untuk dikirim ke vendor',
                'icon' => 'heroicon-o-arrow-down-tray',
                'color' => 'gray',
                'details' => [
                    'Buka menu <strong>Invoice Staging → Export Gantungan</strong>',
                    'Filter berdasarkan tanggal terkirim',
                    'Klik <strong>Download ZIP</strong> untuk unduh kedua file',
                    'File akan berisi Header (H) dan Detail (D) dalam format CSV',
                ],
                'tips' => [
                    'Format CSV sama dengan format vendor',
                    'Bisa digunakan untuk rekonsiliasi dengan vendor',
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
                'answer' => 'Gantungan adalah invoice yang belum dibayar/lunas oleh toko. Toko dengan gantungan tidak bisa diproses orderannya sampai gantungan dilunasi.',
            ],
            [
                'question' => 'Bagaimana jika SKU tidak ditemukan?',
                'answer' => 'SKU harus didaftarkan dulu di master produk RCM. Hubungi tim IT untuk menambahkan SKU baru.',
            ],
            [
                'question' => 'Bagaimana jika toko tidak ada di sistem?',
                'answer' => 'Toko harus didaftarkan dulu di master retailer RCM. Hubungi tim sales admin untuk registrasi toko baru.',
            ],
            [
                'question' => 'Apa perbedaan Vendor SO dan Invoice Compare?',
                'answer' => 'Vendor SO adalah data awal order dari vendor. Invoice Compare adalah data final setelah diproses vendor (qty/harga bisa berubah).',
            ],
            [
                'question' => 'Bagaimana jika pengiriman ke RCM gagal?',
                'answer' => 'Cek error message di halaman staging. Biasanya karena koneksi terputus atau data duplikat. Coba kirim ulang setelah masalah teratasi.',
            ],
            [
                'question' => 'Apakah qty 0 akan diproses?',
                'answer' => 'Ya, qty 0 tetap disimpan sesuai data vendor. Item dengan qty 0 bisa difilter di tab "⚠️ Qty 0".',
            ],
        ];
    }
}
