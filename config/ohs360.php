<?php

/*
|--------------------------------------------------------------------------
| Katalog OHS 360
|--------------------------------------------------------------------------
|
| Departemen -> program -> indikator. Rujukan: bagian 5 dan 6 pada
| docs/superpowers/specs/2026-12-27-ohs-360-design.md.
|
| Dua bentuk indikator:
|   ['sc' => 'Nama persis di ScoreCardParameterRegistry']
|       band dan ambangnya dibaca dari registry, tidak ditulis ulang di sini.
|   ['kode', 'nama', 'satuan', 'arah', 'target', 'siap']
|       tambahan dari Weekly OHS dan Evaluasi Program Safety BC.
|
| 'jenis' bawaannya leading. 'siap': A sudah dihitung di aplikasi, B sumbernya
| ada, C masih manual atau menunggu keputusan. Pembagian program, pemilik
| indikator tambahan, dan 'mendukung' masih USULAN.
|
| 'langkah' adalah alur utama halaman: satu hari kerja dari orang masuk sampai
| insiden. Setiap indikator berada di tepat satu langkah. 'utama' ialah angka
| yang mewakili langkah itu; null berarti jumlah insiden.
|
*/

return [

    'langkah' => [
        'masuk' => [
            'nama' => 'Orang masuk',
            'tanya' => 'Siapa yang dijadwalkan, siapa yang masuk, dan apakah mereka berhak masuk?',
            'utama' => 'hadir_roster', 'ket' => 'hadir sesuai roster',
            'indikator' => ['hadir_roster', 'roster_sod', 'roster_mitra', 'ric_ho', 'Laporan Perizinan Usaha Jasa'],
        ],
        'siap' => [
            'nama' => 'Siap kerja',
            'tanya' => 'Apakah orang yang masuk layak dan kompeten untuk bekerja?',
            'utama' => 'Pemeriksaan Fit to Work awal shift pekerja', 'ket' => 'sudah Fit to Work',
            'indikator' => [
                'Pemeriksaan Fit to Work awal shift pekerja', 'Pelaksanaan Sobriety Test Jam Kritis dan Pengecekan Sobriety Test',
                'Rasio kelayakan kerja (wellbeing)', 'fu_mcu', 'lead_ftw', 'bewell', 'pvt_ikut', 'pvt_lulus', 'Speak up fatigue',
                'Pemenuhan Sertifikasi Pengawas Teknis', 'Pemenuhan Sertifikasi Tenaga Teknis',
            ],
        ],
        'alat' => [
            'nama' => 'Alat & area siap',
            'tanya' => 'Apakah unit, jalan, dan area kerja aman dipakai?',
            'utama' => '% SPIP yang dilakukan Commissioning', 'ket' => 'SPIP sudah commissioning',
            'indikator' => [
                '% SPIP yang dilakukan Commissioning', 'unit_kritikal', 'Jalan sesuai standar', 'Utilisasi BeSigma',
                'Kesiapan alat Emergency', 'personel_er', 'Penuntasan pengendalian rekayasa', 'Pemenuhan Regulasi',
            ],
        ],
        'diawasi' => [
            'nama' => 'Diawasi',
            'tanya' => 'Apakah pekerjaan berjalan dengan pengawasan yang cukup?',
            'utama' => 'cov_mingguan', 'ket' => 'area terawasi',
            'indikator' => [
                'cov_mingguan', 'Coverage Area Daily', 'Coverage Area Kritis Pengawas Suptend up', 'Coverage Daily Area Kritis Pengawas Safety',
                '% Pengawasan Berjarak', 'sap_pengawas', 'target_sap', 'Kesesuaian Implementasi IKK', 'okk_l1', 'okk_l2', 'oak_bc',
                'Kinerja Pengawasan Control Room DMS', 'Leadtime Alert DMS masuk ke Server', 'fatigue',
                'Deviasi Rekayasa Engineering Seatbelt', 'Deviasi Rekayasa Engineering Overspeed', 'subkon_diam',
            ],
        ],
        'temuan' => [
            'nama' => 'Temuan ditutup',
            'tanya' => 'Apakah bahaya ditemukan, dilaporkan, dan ditutup tepat waktu?',
            'utama' => 'blindspot', 'ket' => 'blindspot tersisa',
            'indikator' => [
                'blindspot', 'Ratio Pelaporan TBC & GR', 'Blindspot TBC yang dilaporkan BC', 'Blindspot GR yang dilaporkan BC',
                '% Blindspot temuan Real Time', '% Blindspot TBC dengan PIC Subcontractor', 'Tidak ada temuan penggunaan HP',
                'gr_pspp', 'tbc_valid', 'mini_ca', 'banned', 'banned_ulang',
            ],
        ],
        'insiden' => [
            'nama' => 'Insiden',
            'tanya' => 'Apa yang tetap lolos menjadi insiden, dan apakah penanganannya tuntas?',
            'utama' => null, 'ket' => 'insiden diinvestigasi',
            'indikator' => [
                'Incident dengan Gap Coverage CCTV & Gap pada DMS', 'Tidak ada pelaporan melewati batas golden time', 'lapor_10', 'travel_10',
                'Perulangan rekomendasi hasil investigasi', 'lead_lpi', 'tindakan_selesai',
            ],
        ],
    ],

    'departemen' => [

        'SOD' => [
            'nama' => 'Safety Operations',
            'program' => [
                'Pengawasan & coverage' => [
                    ['sc' => 'Coverage Area Daily'],
                    ['sc' => 'Coverage Area Kritis Pengawas Suptend up'],
                    ['sc' => 'Coverage Daily Area Kritis Pengawas Safety'],
                    ['sc' => '% Pengawasan Berjarak'],
                    ['kode' => 'cov_mingguan', 'nama' => 'Coverage area mingguan', 'satuan' => '%', 'arah' => 'naik', 'target' => 100, 'siap' => 'B'],
                    ['kode' => 'sap_pengawas', 'nama' => 'SAP per pengawas', 'satuan' => 'laporan', 'arah' => 'naik', 'target' => null, 'siap' => 'B'],
                ],
                'Kualitas temuan' => [
                    ['sc' => 'Ratio Pelaporan TBC & GR'],
                    ['sc' => 'Blindspot TBC yang dilaporkan BC'],
                    ['sc' => 'Blindspot GR yang dilaporkan BC'],
                    ['sc' => '% Blindspot temuan Real Time'],
                    ['sc' => 'Tidak ada temuan penggunaan HP'],
                    ['kode' => 'gr_pspp', 'nama' => 'GR dan PSPP', 'satuan' => 'kasus', 'arah' => 'turun', 'target' => null, 'siap' => 'B'],
                    ['kode' => 'blindspot', 'nama' => 'Blindspot tersisa', 'satuan' => 'temuan', 'arah' => 'turun', 'target' => null, 'siap' => 'B'],
                    ['kode' => 'tbc_valid', 'nama' => 'TBC valid', 'satuan' => '%', 'arah' => 'naik', 'target' => null, 'siap' => 'B'],
                ],
                'Control Room & DMS' => [
                    ['sc' => 'Kinerja Pengawasan Control Room DMS'],
                    ['sc' => 'Leadtime Alert DMS masuk ke Server'],
                    ['sc' => 'Incident dengan Gap Coverage CCTV & Gap pada DMS', 'jenis' => 'lagging'],
                ],
                'Fatigue' => [
                    ['sc' => 'Speak up fatigue'],
                    ['kode' => 'fatigue', 'nama' => 'True alert fatigue', 'satuan' => 'alert', 'arah' => 'turun', 'target' => null, 'siap' => 'B'],
                ],
                'Roster safety' => [
                    ['kode' => 'hadir_roster', 'nama' => 'Kehadiran sesuai roster', 'satuan' => '%', 'arah' => 'naik', 'target' => null, 'siap' => 'B'],
                    ['kode' => 'roster_sod', 'nama' => 'Roster SOD BC, titik plan ter-SAP', 'satuan' => '%', 'arah' => 'naik', 'target' => 50, 'siap' => 'C'],
                    ['kode' => 'roster_mitra', 'nama' => 'Roster SOD mitra, titik plan ter-SAP', 'satuan' => '%', 'arah' => 'naik', 'target' => 80, 'siap' => 'C'],
                    ['kode' => 'ric_ho', 'nama' => 'RIC HO, shift capai 1/1/1', 'satuan' => '%', 'arah' => 'naik', 'target' => 90, 'siap' => 'B'],
                ],
            ],
            'mendukung' => ['Deviasi Rekayasa Engineering Overspeed', 'Kesesuaian Implementasi IKK', 'Tidak ada pelaporan melewati batas golden time'],
        ],

        'OC' => [
            'nama' => 'Operations Compliance',
            'program' => [
                'IKK, OKK, dan OAK' => [
                    ['sc' => 'Kesesuaian Implementasi IKK'],
                    ['kode' => 'okk_l1', 'nama' => 'IKK dengan OKK L1', 'satuan' => '%', 'arah' => 'naik', 'target' => null, 'siap' => 'B'],
                    ['kode' => 'okk_l2', 'nama' => 'IKK dengan OKK L2 ke atas', 'satuan' => '%', 'arah' => 'naik', 'target' => null, 'siap' => 'B'],
                    ['kode' => 'oak_bc', 'nama' => 'IKK dengan OAK BC', 'satuan' => '%', 'arah' => 'naik', 'target' => null, 'siap' => 'B'],
                ],
                'Commissioning' => [
                    ['sc' => '% SPIP yang dilakukan Commissioning'],
                    ['kode' => 'unit_kritikal', 'nama' => 'Unit dengan temuan kritikal', 'satuan' => 'unit', 'arah' => 'turun', 'target' => null, 'siap' => 'B'],
                ],
                'Perizinan & subkontraktor' => [
                    ['sc' => 'Laporan Perizinan Usaha Jasa'],
                    ['sc' => '% Blindspot TBC dengan PIC Subcontractor'],
                    ['kode' => 'subkon_diam', 'nama' => 'Subkontraktor onsite tanpa laporan', 'satuan' => 'subkon', 'arah' => 'turun', 'target' => null, 'siap' => 'B'],
                ],
                'Mini CA' => [
                    ['kode' => 'mini_ca', 'nama' => 'Mini CA terlaksana sesuai plan', 'satuan' => '%', 'arah' => 'naik', 'target' => null, 'siap' => 'B'],
                ],
            ],
            'mendukung' => ['Penuntasan pengendalian rekayasa', 'Pemenuhan Sertifikasi Tenaga Teknis'],
        ],

        'SIRM' => [
            'nama' => 'SIRM',
            'program' => [
                'Perilaku berkendara' => [
                    ['sc' => 'Deviasi Rekayasa Engineering Seatbelt'],
                    ['sc' => 'Deviasi Rekayasa Engineering Overspeed'],
                ],
                'Regulasi' => [['sc' => 'Pemenuhan Regulasi', 'arah' => 'naik']],
                'Pengendalian rekayasa' => [['sc' => 'Penuntasan pengendalian rekayasa']],
            ],
            'mendukung' => ['Jalan sesuai standar', 'Leadtime Alert DMS masuk ke Server'],
        ],

        'OHIH' => [
            'nama' => 'OH & IH',
            'program' => [
                'Kelayakan kerja' => [
                    ['sc' => 'Rasio kelayakan kerja (wellbeing)'],
                    ['kode' => 'fu_mcu', 'nama' => 'Follow up MCU berkala', 'satuan' => '%', 'arah' => 'naik', 'target' => null, 'siap' => 'B'],
                    ['kode' => 'lead_ftw', 'nama' => 'Lead time FTW terkonfirmasi', 'satuan' => 'hari', 'arah' => 'turun', 'target' => null, 'siap' => 'B'],
                ],
                'Fit to Work & sobriety' => [
                    ['sc' => 'Pemeriksaan Fit to Work awal shift pekerja'],
                    ['sc' => 'Pelaksanaan Sobriety Test Jam Kritis dan Pengecekan Sobriety Test'],
                ],
                'BeWELL & PVT' => [
                    ['kode' => 'bewell', 'nama' => 'Utilisasi BeWELL', 'satuan' => '%', 'arah' => 'naik', 'target' => 50, 'siap' => 'B'],
                    ['kode' => 'pvt_ikut', 'nama' => 'Operator dan mekanik ikut PVT', 'satuan' => '%', 'arah' => 'naik', 'target' => 50, 'siap' => 'B'],
                    ['kode' => 'pvt_lulus', 'nama' => 'Lulus PVT percobaan pertama', 'satuan' => '%', 'arah' => 'naik', 'target' => 95, 'siap' => 'B'],
                ],
            ],
            'mendukung' => ['Speak up fatigue', 'fatigue'],
        ],

        'ERSS' => [
            'nama' => 'Emergency Response & Safety Services',
            'program' => [
                'Respons darurat' => [
                    ['sc' => 'Tidak ada pelaporan melewati batas golden time', 'jenis' => 'lagging'],
                    ['kode' => 'lapor_10', 'nama' => 'Pelaporan dalam 10 menit', 'satuan' => '%', 'arah' => 'naik', 'target' => null, 'siap' => 'C', 'jenis' => 'lagging'],
                    ['kode' => 'travel_10', 'nama' => 'Travel di bawah 10 menit', 'satuan' => '%', 'arah' => 'naik', 'target' => null, 'siap' => 'C', 'jenis' => 'lagging'],
                ],
                'Kesiapan alat & personel' => [
                    ['sc' => 'Kesiapan alat Emergency'],
                    ['kode' => 'personel_er', 'nama' => 'Kesiapan personel ER', 'satuan' => '%', 'arah' => 'naik', 'target' => 100, 'siap' => 'C'],
                ],
            ],
            'mendukung' => ['Kesesuaian Implementasi IKK'],
        ],

        'HSECT' => [
            'nama' => 'HSECT',
            'program' => [
                'Sertifikasi' => [
                    ['sc' => 'Pemenuhan Sertifikasi Pengawas Teknis'],
                    ['sc' => 'Pemenuhan Sertifikasi Tenaga Teknis'],
                ],
            ],
            'mendukung' => ['Rasio kelayakan kerja (wellbeing)'],
        ],

        'SIRC' => [
            'nama' => 'SIRC',
            'program' => [
                'Investigasi & rekomendasi' => [
                    ['sc' => 'Perulangan rekomendasi hasil investigasi', 'jenis' => 'lagging'],
                    ['kode' => 'lead_lpi', 'nama' => 'Lead time LPI', 'satuan' => 'hari', 'arah' => 'turun', 'target' => 14, 'siap' => 'B', 'jenis' => 'lagging'],
                    ['kode' => 'tindakan_selesai', 'nama' => 'Tindakan perbaikan selesai', 'satuan' => '%', 'arah' => 'naik', 'target' => null, 'siap' => 'B'],
                ],
            ],
            'mendukung' => ['Penuntasan pengendalian rekayasa'],
        ],

        'SGI' => [
            'nama' => 'SGI',
            'program' => ['Standar jalan' => [['sc' => 'Jalan sesuai standar']]],
            'mendukung' => ['Deviasi Rekayasa Engineering Overspeed'],
        ],

        'GH' => [
            'nama' => 'G&H',
            'program' => ['BeSigma' => [['sc' => 'Utilisasi BeSigma']]],
            'mendukung' => ['Jalan sesuai standar'],
        ],

        'HSPA' => [
            'nama' => 'Health & Safety Performance Assurance',
            'program' => [
                'BeARC' => [
                    ['kode' => 'banned', 'nama' => 'Pengawas banned', 'satuan' => 'orang', 'arah' => 'turun', 'target' => null, 'siap' => 'B'],
                    ['kode' => 'banned_ulang', 'nama' => 'Banned berulang', 'satuan' => 'orang', 'arah' => 'turun', 'target' => null, 'siap' => 'B'],
                    ['kode' => 'target_sap', 'nama' => 'Pengawas penuhi target SAP', 'satuan' => '%', 'arah' => 'naik', 'target' => 90, 'siap' => 'B'],
                ],
            ],
            'mendukung' => ['sap_pengawas', 'Perulangan rekomendasi hasil investigasi'],
        ],

        'SDCER' => [
            'nama' => 'SDCER',
            'program' => [],
            'mendukung' => [],
        ],
    ],

    // Tujuh status orang per shift (bagian 4.3 dokumen rancangan).
    'status_orang' => [
        'hadir' => ['nama' => 'Hadir', 'arti' => 'Terjadwal dan ada tap RFID pada jendela shift'],
        'sap_tanpa_rfid' => ['nama' => 'Ada SAP tanpa RFID', 'arti' => 'Tidak ada tap, tetapi mengirim laporan SAP'],
        'belum_tap' => ['nama' => 'Belum ada tap', 'arti' => 'Terjadwal dan biasanya terekam, tetapi hari ini belum'],
        'tak_terekam' => ['nama' => 'Tidak pernah terekam', 'arti' => 'Terjadwal, tanpa jejak RFID 14 hari terakhir'],
        'beda_shift' => ['nama' => 'Beda shift', 'arti' => 'Tap di luar shift yang dijadwalkan'],
        'masuk_libur' => ['nama' => 'Masuk saat libur', 'arti' => 'Roster OFF atau cuti, tetapi ada tap'],
        'tanpa_roster' => ['nama' => 'Tanpa roster', 'arti' => 'Ada tap, tetapi tidak ada jadwal'],
    ],
];
