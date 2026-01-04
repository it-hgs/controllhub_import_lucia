<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Area to Rack Prefix Mapping
    |--------------------------------------------------------------------------
    |
    | Mapping antara rec_areacode dengan prefix ms_rack_code di SQL Server.
    | Digunakan untuk filter stok berdasarkan area gudang.
    |
    */
    'area_rack_prefix' => [
        'TGU0012' => ['CKG'],
        'TGU0011' => ['JGL'],
        'TGU0013' => ['PHT'],
        'TGU0008' => ['STR', 'STRMM'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Area Options for Import
    |--------------------------------------------------------------------------
    |
    | Options untuk dropdown pilih area saat import SO.
    |
    */
    'area_options' => [
        'TGU0012' => 'TGU0012 - Cakung (CKG)',
        'TGU0011' => 'TGU0011 - Jatinegara (JGL)',
        'TGU0013' => 'TGU0013 - Pasar Rebo (PHT)',
        'TGU0008' => 'TGU0008 - Sunter (STR)',
    ],
];
