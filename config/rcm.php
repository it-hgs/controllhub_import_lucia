<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Allowed Branch Codes (Cabang)
    |--------------------------------------------------------------------------
    |
    | Daftar cab_code yang diizinkan untuk ditampilkan pada pilihan cabang.
    | Jika kosong ([]), maka semua cabang akan ditampilkan.
    | Tambahkan cab_code baru di array ini jika ingin menambahkan.
    |
    */
    'allowed_cab_codes' => [
        'TGU0008',
        'TGU0011',
        'TGU0012',
        'TGU0013',
        // Tambahkan cab_code lain di sini
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed Client Codes (Gudang)
    |--------------------------------------------------------------------------
    |
    | Daftar Gudang_code yang diizinkan untuk ditampilkan pada pilihan client.
    | Jika kosong ([]), maka semua client akan ditampilkan.
    | Tambahkan Gudang_code baru di array ini jika ingin menambahkan.
    |
    */
    'allowed_gudang_codes' => [
        'Heinz',
        'Heinz Project',
        // Tambahkan Gudang_code lain di sini
    ],
];
