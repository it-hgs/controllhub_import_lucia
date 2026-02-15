<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines (Indonesian)
    |--------------------------------------------------------------------------
    */

    'required' => 'Field :attribute wajib diisi.',
    'email' => 'Format :attribute harus berupa email yang valid (contoh: nama@perusahaan.com).',
    'min' => [
        'string' => ':attribute minimal harus :min karakter.',
    ],
    'same' => ':attribute dan :other harus sama.',
    'unique' => ':attribute ini sudah terdaftar di sistem. Silakan gunakan yang lain atau hubungi admin.',
    'max' => [
        'string' => ':attribute maksimal :max karakter.',
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Custom Password Validation Messages
    |--------------------------------------------------------------------------
    */
    
    'password' => [
        'letters' => '❌ Password harus mengandung minimal satu huruf (A-Z atau a-z)',
        'mixed' => '❌ Password harus mengandung huruf BESAR dan huruf kecil (contoh: Aa)',
        'numbers' => '❌ Password harus mengandung minimal satu angka (0-9)',
        'symbols' => '❌ Password harus mengandung minimal satu simbol (!@#$%^&*)',
        'uncompromised' => '⚠️ Password ini pernah ditemukan dalam data breach. Pilih password yang lebih aman!',
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Attribute Names
    |--------------------------------------------------------------------------
    */
    
    'attributes' => [
        'email' => 'Email',
        'password' => 'Password',
        'passwordConfirmation' => 'Konfirmasi Password',
    ],
];
