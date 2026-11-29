<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas & rekening toko
    |--------------------------------------------------------------------------
    |
    | Nilai diambil dari .env agar data kontak dan nomor rekening tidak perlu
    | ditulis di kode/source yang dipublish ke repository. Nilai bawaan di sini
    | sengaja berupa placeholder.
    |
    */

    'store' => [
        'address' => env('POS_STORE_ADDRESS', 'Alamat toko belum diisi'),
        'phone' => env('POS_PHONE', '-'),
    ],

    'bank' => [
        'bca_number' => env('POS_BANK_BCA_NUMBER', '0000000000'),
        'mandiri_number' => env('POS_BANK_MANDIRI_NUMBER', '0000000000'),
        'holder' => env('POS_BANK_HOLDER', 'Nama Toko'),
    ],

];
