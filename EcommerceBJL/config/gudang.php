<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Gudang (Warehouse) API Configuration
    |--------------------------------------------------------------------------
    | Konfigurasi koneksi ke sistem gudang eksternal untuk sinkronisasi
    | data barang, stok, kategori, dan supplier.
    */

    'api_url' => env('GUDANG_API_URL', 'https://aplikasi-gudang.berkahjayalumintu.my.id/api/v1'),
    'api_key' => env('GUDANG_API_KEY', '123456789_berkahjayalumintu'),
];
