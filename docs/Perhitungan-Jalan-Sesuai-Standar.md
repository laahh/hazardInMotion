# Perhitungan Jalan Sesuai Standar (Road Management)

Dokumen ini menjelaskan cara angka di halaman **OHS Score Card → Jalan sesuai standar** (`/ohs-score-card/jalan-sesuai-standar`) dihitung.

- **Yang diukur:** persentase segmen jalan yang lolos semua cek standar
- **Target:** 100%
- **Arah:** makin tinggi makin baik
- **Angka contoh:** diambil 30 Desember 2026 dari salinan data di ClickHouse, berisi data sampai minggu 46 tahun 2026. Angka di halaman bisa sedikit berbeda.

## Ringkasan

1. Setiap segmen jalan dicek setiap minggu: grade, lebar, superelevasi, dan persimpangan.
2. Segmen disebut **standar** bila lolos semua cek. Satu cek gagal berarti **tidak standar**.
3. Capaian = segmen standar ÷ semua segmen yang dievaluasi × 100.
4. Capaian diubah menjadi Nilai 1–4.

## 1. Sumber data

Tabel `road_summary`. Satu baris adalah hasil cek **satu segmen jalan pada satu minggu**, jadi segmen yang sama dihitung lagi setiap minggu ia dievaluasi.

| Kolom | Isi |
|---|---|
| `site`, `pit`, `mitra` | Lokasi dan perusahaan |
| `year`, `week` | Tahun dan nomor minggu |
| `nama_jalan`, `segment` | Nama jalan dan nomor segmen |
| `grade_stat` | Hasil cek grade (kemiringan) |
| `road_width` | Hasil cek lebar jalan |
| `supereleva` | Hasil cek superelevasi |
| `junction_1`, `junction_s` | Hasil cek persimpangan |

## 2. Kapan segmen disebut standar

| Cek | Lolos | Tidak lolos |
|---|---|---|
| Grade | `ACCEPT` | `WARNING`, `OVERGRADE`, `>12%` |
| Lebar jalan | `ACCEPT` | `REJECT` |
| Superelevasi | `ACCEPT` | `REJECT` |
| Junction 1 | `ACCEPT`, atau `-`/kosong karena bukan persimpangan | `REJECT` |
| Junction S | `ACCEPT`, atau `-`/kosong karena bukan persimpangan | `REJECT` |

Semua cek harus lolos.

| Grade | Lebar | Superelevasi | Junction 1 | Junction S | Kesimpulan |
|---|---|---|---|---|---|
| ACCEPT | ACCEPT | ACCEPT | - | - | Standar |
| ACCEPT | ACCEPT | ACCEPT | ACCEPT | ACCEPT | Standar |
| ACCEPT | **REJECT** | ACCEPT | - | - | Tidak standar |
| **WARNING** | ACCEPT | ACCEPT | - | - | Tidak standar |
| ACCEPT | ACCEPT | ACCEPT | **REJECT** | ACCEPT | Tidak standar |

## 3. Persentase capaian

```
Capaian (%) = segmen standar ÷ semua segmen yang dievaluasi × 100
```

Hasilnya dibulatkan dua angka di belakang koma.

Capaian gabungan beberapa bulan, pit, atau perusahaan dihitung dari **jumlah segmennya**, bukan dari rata-rata persentasenya. Contoh ilustrasi:

| Bulan | Segmen standar | Semua segmen | Capaian |
|---|---:|---:|---:|
| Bulan A | 900 | 1.000 | 90% |
| Bulan B | 50 | 100 | 50% |
| **Gabungan** | **950** | **1.100** | **86,36%** (bukan 70%) |

## 4. Persentase menjadi Nilai 1–4

| Capaian (X) | Nilai | Rumus di dalam rentang |
|---|---|---|
| Tepat 100% | 4,00 | tetap |
| 98% sampai <100% | 3,00–3,99 | 3 + (X − 98) ÷ 2 |
| 95% sampai <98% | 2,00–2,99 | 2 + (X − 95) ÷ 3 |
| <95% | 1,00–1,99 | 1 + X ÷ 95 |

Nilai dibatasi paling tinggi ,99 di setiap rentang, sehingga tidak pernah menyentuh rentang berikutnya sebelum ambangnya tercapai.

| Capaian | Hitungan | Nilai |
|---:|---|---:|
| 100% | tetap | 4,00 |
| 99% | 3 + (1 ÷ 2) | 3,50 |
| 96,5% | 2 + (1,5 ÷ 3) | 2,50 |
| 63,55% | 1 + (63,55 ÷ 95) | 1,67 |

## 5. Cara menentukan bulan

Data hanya punya nomor minggu, tidak punya tanggal. Satu minggu dimasukkan ke bulan tempat **hari Kamisnya** jatuh.

Contoh: minggu 1 tahun 2026 dimulai Senin, 29 Desember 2025, tetapi hari Kamisnya 1 Januari 2026. Minggu itu masuk **Januari 2026**.

## 6. Contoh dengan data saat ini

**Keseluruhan:** 191.940 ÷ 302.010 segmen = **63,55%**, Nilai **1,67**.

| Site | Perusahaan | Segmen standar | Semua segmen | Capaian | Nilai |
|---|---|---:|---:|---:|---:|
| BMO1 | KDC | 33.031 | 38.812 | 85,11% | 1,90 |
| BMO2 | BAR | 1.961 | 2.390 | 82,05% | 1,86 |
| BMO2 | PAMA | 36.007 | 45.293 | 79,50% | 1,84 |
| BMO3 | BAR | 4.862 | 6.973 | 69,73% | 1,73 |
| GMO | BAR | 3.863 | 5.473 | 70,58% | 1,74 |
| GMO | KDC | 1.807 | 2.883 | 62,68% | 1,66 |
| GMO | PAMA | 56.835 | 100.502 | 56,55% | 1,60 |
| LMO | BUMA | 10.077 | 13.198 | 76,35% | 1,80 |
| LMO | FAD | 13.644 | 19.507 | 69,94% | 1,74 |
| LMO | MTN | 1.200 | 2.084 | 57,58% | 1,61 |
| SMO | MTN | 28.653 | 64.895 | 44,15% | 1,46 |

### Penyebab segmen tidak standar

| Cek | Segmen gagal |
|---|---:|
| Lebar jalan | 82.363 |
| Grade | 23.087 (`WARNING` 18.511, `OVERGRADE` 3.573, `>12%` 1.003) |
| Superelevasi | 15.374 |
| Junction 1 | 6.527 |
| Junction S | 3.462 |

Jumlah kolom ini lebih besar dari 110.070 segmen tidak standar, karena satu segmen bisa gagal di beberapa cek. Dari 110.070 segmen itu, 66.877 (61%) gagal **hanya** karena lebar jalan.

## 7. Arti angka lain di halaman

| Bagian | Cara hitung |
|---|---|
| Capaian per bulan | Capaian tiap site dan perusahaan pada bulan itu |
| Tren naik/turun | Bulan terakhir yang ada datanya dibanding bulan berdata sebelumnya; sama besar dihitung naik |
| Terendah | Lima pasangan site dan perusahaan dengan capaian terkecil |
| Jenis ketidaksesuaian (Pareto) | Jumlah segmen gagal per cek. Persentasenya dibagi total semua kegagalan, bukan total segmen |
| Per area | Delapan pit dengan segmen tidak standar terbanyak, sisanya digabung menjadi "Lainnya" |
| Bulan atau minggu tanpa data | Dibiarkan kosong, tidak dihitung 0% |

## 8. Di Score Card gabungan

Aturan standar, bobot, dan rentang Nilainya sama dengan halaman ini. Bedanya, site atau perusahaan yang **tidak punya data jalan** ditulis "N/A" tetapi dinilai 100%, sehingga mendapat Nilai 4.

## 9. Yang perlu dipastikan

1. **Apakah `WARNING` pada grade memang tidak standar?** Sekarang dihitung gagal. Kalau dianggap lolos, capaian keseluruhan naik dari 63,55% menjadi 66,95%.
2. **Data tahun 2029.** Ada 141 baris GMO/BAR tercatat tahun 2029 minggu 29, kemungkinan salah ketik. Data ini ikut terhitung di bulan Juli.
3. **Data berhenti di minggu 46 tahun 2026.** Minggu sesudahnya belum ada.
4. **Site tanpa data mendapat Nilai 4 di Score Card gabungan.** Perlu dipastikan artinya memang "tidak punya jalan", bukan "belum dievaluasi".

## Lampiran untuk pengembang

| Isi | Lokasi |
|---|---|
| Aturan segmen standar | `RoadSummaryController::STANDARD_SQL` |
| Rentang Nilai | `RoadSummaryController::SCORE_BANDS` dan `scoreBandFor()` |
| Minggu ke bulan | `RoadSummaryController::monthOfIsoWeek()` |
| Score Card gabungan | `ScoreCardParameterMatrix::ambilRoadSummary()` dan `ScoreCardParameterRegistry` |

Aturan segmen standar ditulis di **dua tempat**: `RoadSummaryController` dan `ScoreCardParameterMatrix`. Kalau aturannya berubah, keduanya harus diubah supaya angkanya tetap sama.

Query untuk mengecek angka per site dan perusahaan (MySQL):

```sql
SELECT site, mitra,
       COUNT(*) AS total,
       SUM(standar) AS segmen_standar,
       ROUND(SUM(standar) / COUNT(*) * 100, 2) AS capaian
FROM (
    SELECT site, mitra,
           (grade_stat = 'ACCEPT' AND road_width = 'ACCEPT' AND supereleva = 'ACCEPT'
            AND (junction_1 IS NULL OR junction_1 IN ('-', '', 'ACCEPT'))
            AND (junction_s IS NULL OR junction_s IN ('-', '', 'ACCEPT'))) AS standar
    FROM road_summary
) AS segmen
GROUP BY site, mitra
ORDER BY site, mitra;
```
