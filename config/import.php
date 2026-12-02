<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Lokasi Default File CSV
    |--------------------------------------------------------------------------
    */
    'paths' => [
        'bahan' => database_path('import/original/bahan.csv'),
        'menu' => database_path('import/original/menu.csv'),
        'resep' => database_path('import/original/resep.csv'),
        'kategori' => database_path('import/original/master_kategori_menu.csv'),
        'demo_stok' => database_path('import/original/seed_stok_demo.csv'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Daftar Padanan / Alias Nama Bahan Baku
    |--------------------------------------------------------------------------
    | Arabica merupakan variasi penulisan dari Arabika.
    | Bahan yang tidak tersedia pada bahan.csv sengaja tidak dimasukkan.
    */
    'ingredient_aliases' => [
        'biji kopi arabica' => 'biji kopi arabika',
    ],

    // Alias alternatif untuk kompatibilitas pemanggilan konfigurasi.
    'aliases' => [
        'biji kopi arabica' => 'biji kopi arabika',
    ],
];
