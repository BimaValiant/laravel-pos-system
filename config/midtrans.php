<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Midtrans Snap
    |--------------------------------------------------------------------------
    |
    | Kredensial diambil dari .env. Selama CLIENT_KEY / SERVER_KEY kosong,
    | kasir otomatis memakai alur manual (QRIS statis & rekening transfer)
    | sehingga aplikasi tetap bisa dipakai tanpa konfigurasi.
    |
    */

    'merchant_id' => env('MIDTRANS_MERCHANT_ID'),

    'client_key' => env('MIDTRANS_CLIENT_KEY'),

    'server_key' => env('MIDTRANS_SERVER_KEY'),

    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),

];
