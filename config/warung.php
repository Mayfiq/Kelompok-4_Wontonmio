<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas Usaha
    |--------------------------------------------------------------------------
    |
    | Nama ini dipakai sebagai penerbit (issuer) pada aplikasi autentikator
    | saat pemilik mengaktifkan autentikasi dua faktor.
    |
    */

    'nama_usaha' => env('WARUNG_NAMA_USAHA', 'Warung Wontonmio'),

    /*
    |--------------------------------------------------------------------------
    | Masa Berlaku Cache Dashboard
    |--------------------------------------------------------------------------
    |
    | Ringkasan omzet dan jumlah menu disimpan sementara selama jumlah detik
    | ini. Setiap perubahan data penjualan atau produk langsung menghapus
    | cache, jadi nilai di halaman tetap akurat.
    |
    */

    'cache_ttl' => (int) env('WARUNG_CACHE_TTL', 300),

];
