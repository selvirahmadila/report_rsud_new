<?php

return [
    'master' => [
        'label' => 'Master',
        'menus' => [
            'master.barang' => ['label' => 'Barang', 'description' => 'Kelola master jenis barang.', 'route' => 'master.barang.index'],
            'master.barang.lihat' => ['label' => 'Daftar Barang', 'description' => 'Lihat dan pilih barang untuk order perbaikan.', 'route' => 'user.inventory.index'],
            'master.kategori' => ['label' => 'Kategori', 'description' => 'Kelola kategori barang.', 'route' => 'admin.inventory.categories'],
            'master.ruangan' => ['label' => 'Ruangan', 'description' => 'Kelola ruangan dan unit kerja.', 'route' => 'master.ruangan.index'],
            'master.pegawai' => ['label' => 'Pegawai', 'description' => 'Kelola data pegawai.', 'route' => 'admin.pegawai.index'],
            'master.akun' => ['label' => 'Akun', 'description' => 'Kelola akun dan hak akses.', 'route' => 'admin.users.index'],
        ],
    ],
    'assets' => [
        'label' => 'Asset',
        'menus' => [
            'assets.daftar' => ['label' => 'Daftar Asset', 'description' => 'Lihat dan kelola unit asset.', 'route' => 'assets.index'],
            'assets.mutasi' => ['label' => 'Mutasi Barang', 'description' => 'Pindahkan asset antar-ruangan.', 'route' => 'assets.mutations.index'],
            'assets.pemusnahan' => ['label' => 'Pemusnahan Asset', 'description' => 'Catat asset yang dikeluarkan dari inventaris aktif.', 'route' => 'assets.disposals.index'],
        ],
    ],
    'maintenance' => [
        'label' => 'Maintenance',
        'menus' => [
            'maintenance.order' => ['label' => 'Order Perbaikan Alat', 'description' => 'Ajukan dan pantau order perbaikan asset.', 'route' => 'maintenance.orders.index'],
            'maintenance.perbaikan' => ['label' => 'Perbaikan Alat', 'description' => 'Tindak lanjuti order dan catat hasil perbaikan.', 'route' => 'maintenance.repairs.index'],
        ],
    ],
];
