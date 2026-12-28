<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Hak akses per modul (dicek di server oleh middleware PastikanAksesModul)
|--------------------------------------------------------------------------
| Menyembunyikan menu bukan kontrol akses. Setiap rute web dicocokkan dengan
| daftar `aturan` di bawah; admin (User::isAdmin) selalu lolos.
|
| Memberi akses: tempelkan role ke user lewat /role-permission. Role `hsecm`
| dan `dop` harus dibuat dulu di sana (slug-nya mengikuti nama).
*/

return [

    /*
    | Modul => slug role yang boleh masuk.
    | [] = hanya admin. null = cukup login (pembatasan ada di tingkat record).
    */
    'modul' => [
        'admin' => [],
        'login' => null,
        'cctv-kelola' => [
            'admin-hazard-motion',
            'hazard-motion-it-pama',
            'hazard-motion-it-pama-gmo',
            'hazard-motion-it-mtl',
        ],
        'control-room' => [
            'admin-hazard-motion',
            'control-room-pama',
            'control-room-pama-gmo',
            'control-room-mtn',
            'hazard-motion-it-pama',
            'hazard-motion-it-pama-gmo',
            'hazard-motion-it-mtl',
        ],
        'dop' => [
            'dop',
            'admin-hazard-motion',
            'control-room-pama',
            'control-room-pama-gmo',
            'control-room-mtn',
            'hazard-motion-it-pama',
            'hazard-motion-it-pama-gmo',
            'hazard-motion-it-mtl',
        ],
        'hsecm' => ['hsecm'],
    ],

    /*
    | URI rute (seperti di `artisan route:list`) => modul. Dibaca dari atas,
    | yang PERTAMA cocok dipakai, jadi pengecualian ditulis lebih dulu.
    | `tulis` = hanya berlaku untuk POST/PUT/PATCH/DELETE.
    */
    'aturan' => [
        ['uri' => 'user-management*', 'modul' => 'admin'],
        ['uri' => 'role-permission*', 'modul' => 'admin'],
        ['uri' => 'besigma*', 'modul' => 'admin'],

        // PIC menerima tautan intervensi lewat WhatsApp dan sering tidak punya role
        // control room; yang boleh dilihat/ditutup disaring per record di model.
        ['uri' => 'cctv-data-control-room/intervensi', 'modul' => 'control-room', 'tulis' => true],
        ['uri' => 'cctv-data-control-room/intervensi*', 'modul' => 'login'],
        ['uri' => 'intervensi-area-kerja*', 'modul' => 'login'],

        // Halaman hasil pindai QR di lapangan; tidak memuat kredensial kamera.
        ['uri' => 'cctv-data/{id}/scan', 'modul' => 'login'],
        ['uri' => 'cctv-data/{id}/qr-code*', 'modul' => 'login'],

        ['uri' => 'cctv-data/create', 'modul' => 'cctv-kelola'],
        ['uri' => 'cctv-data/{id}/edit', 'modul' => 'cctv-kelola'],
        ['uri' => 'cctv-data/export', 'modul' => 'cctv-kelola'],
        ['uri' => 'cctv-data-import*', 'modul' => 'cctv-kelola'],
        ['uri' => 'cctv-data-coverage-import*', 'modul' => 'cctv-kelola'],
        ['uri' => 'cctv-data-pja-cctv*', 'modul' => 'cctv-kelola'],
        ['uri' => 'cctv-data-unmapped-cctv*', 'modul' => 'cctv-kelola'],
        ['uri' => 'cctv-data-download-template-mapping-pja', 'modul' => 'cctv-kelola'],
        ['uri' => 'cctv-data', 'modul' => 'cctv-kelola', 'tulis' => true],
        ['uri' => 'cctv-data/{id}', 'modul' => 'cctv-kelola', 'tulis' => true],
        ['uri' => 'cctv-data*', 'modul' => 'control-room'],

        ['uri' => 'cctv-p2h-checklist*', 'modul' => 'control-room'],
        ['uri' => 'cctv-proxy*', 'modul' => 'control-room'],
        ['uri' => 'cctv-management*', 'modul' => 'control-room'],
        ['uri' => 'live-streaming*', 'modul' => 'control-room'],
        ['uri' => 'hazard-detection*', 'modul' => 'control-room'],
        ['uri' => 'hazard-motion*', 'modul' => 'control-room'],
        ['uri' => 'hazard-validation*', 'modul' => 'control-room'],
        ['uri' => 'cctv-alerts-dashboard*', 'modul' => 'control-room'],
        ['uri' => 'cctv-evaluation*', 'modul' => 'control-room'],
        ['uri' => 'cctv-company-data', 'modul' => 'control-room'],
        ['uri' => 'company-cctv-data', 'modul' => 'control-room'],
        ['uri' => 'map-wms', 'modul' => 'control-room'],
        ['uri' => 'maps*', 'modul' => 'control-room'],
        ['uri' => 'full-maps*', 'modul' => 'control-room'],

        ['uri' => 'daily-operation-plan*', 'modul' => 'dop'],
        ['uri' => 'sistem-roster/dop*', 'modul' => 'dop'],

        // Tautan bertoken untuk PJO: wajib login, tokennya yang menentukan record.
        ['uri' => 'hsecm/tasklist/{token}*', 'modul' => 'login'],
        ['uri' => 'hsecm*', 'modul' => 'hsecm'],
    ],

    /*
    | Role yang hanya boleh melihat data perusahaan + site tertentu. Dipakai untuk
    | data CCTV, intervensi, dan DOP. Role yang tidak tercantum di sini maupun di
    | `lingkup_penuh` tidak melihat record siapa pun (deny by default).
    */
    'lingkup' => [
        'control-room-pama' => ['perusahaan' => 'PT Pamapersada Nusantara', 'site' => 'BMO 2'],
        'hazard-motion-it-pama' => ['perusahaan' => 'PT Pamapersada Nusantara', 'site' => 'BMO 2'],
        'control-room-pama-gmo' => ['perusahaan' => 'PT Pamapersada Nusantara', 'site' => 'GMO'],
        'hazard-motion-it-pama-gmo' => ['perusahaan' => 'PT Pamapersada Nusantara', 'site' => 'GMO'],
        'control-room-mtn' => ['perusahaan' => 'PT Madhani Talatah Nusantara', 'site' => 'SMO'],
        'hazard-motion-it-mtl' => ['perusahaan' => 'PT Madhani Talatah Nusantara', 'site' => 'SMO'],
    ],

    'lingkup_penuh' => ['admin-hazard-motion', 'dop'],
];
