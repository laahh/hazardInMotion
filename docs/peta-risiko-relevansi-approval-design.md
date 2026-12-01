# Alur Persetujuan Perubahan Status Relevansi & Jadwal Aktivitas — Peta Risiko PJA

Tanggal: 2026-12-02
Status: menunggu persetujuan pemilik produk

## Latar belakang

`/peta-risiko-pja/master/relevansi` (dibangun 1 Des 2026) menyimpan tiga status per
(site, perusahaan, aktivitas/bahaya) yang nantinya dipakai mengurangi baseline di
Overview/Per Kelompok Aktivitas/Semua PJA (pengkabelan ke situ menyusul, di luar
cakupan dokumen ini — lihat "Non-goals"). Saat ini:

- Perubahan (lewat chip edit langsung atau unggah Excel → pratinjau → terapkan)
  **langsung efektif**, tidak ada yang mereview.
- `drm_status_aktivitas_harian` cuma menyimpan **satu status per tanggal kalender**
  (tabel baru, belum terisi data nyata / belum dipakai di mana pun), jadi aktivitas yang
  jalan spot — aktif 2-3 hari, nonaktif, aktif lagi — harus diisi manual tiap hari.

Perusahaan ingin bisa mengatur pola aktif/nonaktif itu lewat **rentang tanggal**, bukan
per hari, dan setiap perubahan (dari perusahaan mana pun) harus **diverifikasi** oleh satu
akun admin sebelum jadi baseline resmi.

## Tujuan (goals)

1. Jadwal aktif/nonaktif aktivitas berbasis **rentang tanggal** (mulai–selesai, selesai
   boleh kosong = berlaku sampai ada jadwal baru), bisa banyak rentang per aktivitas,
   riwayatnya tidak hilang.
2. Excel unduh/unggah bisa mengisi rentang tanggal itu.
3. **Semua** perubahan — relevansi aktivitas, relevansi bahaya-risiko, maupun jadwal
   aktif/nonaktif — masuk status **Pending** dulu, baik yang lewat Excel maupun edit
   satu-baris langsung di tabel. Tidak ada jalur yang langsung efektif.
4. Satu akun approver (`admin@gmail.com`) meninjau tiap pengajuan dan **Setujui** (jadi
   baseline resmi) atau **Tolak** (tidak ada yang berubah).
5. Riwayat siapa mengajukan apa dan siapa menyetujui/menolak tetap tercatat.

## Catatan: fitur serupa yang sudah ada (`peta_risiko_flag_aktivitas`)

Ditemukan saat menulis plan: ada fitur lebih lama (15 Nov 2026), "Flag Status Aktivitas"
(`App\Models\PetaRisikoFlagAktivitas`, `PetaRisikoFlagController`, dipakai di halaman
Beranda satu PJA `/peta-risiko-pja/pja/{id}`) yang sudah punya rentang tanggal
(mulai/selesai), alur approval PENDING→APPROVED/REJECTED (reviewer wajib BUKAN pengaju,
beda dengan keputusan self-approval di dokumen ini), mencegah pengajuan bentrok, dan
SUDAH mengurangi baseline (pembagi) di halaman itu untuk minggu yang beririsan dengan
flag yang disetujui.

Keputusan user (2 Des 2026): **tetap dipisah**. Dokumen ini (relevansi site+perusahaan,
lewat Excel, approver admin@gmail.com) jalan sebagai mekanisme formal/borongan
tersendiri; Flag yang sudah ada tetap untuk toggle cepat satu-per-satu di halaman PJA
oleh siapa pun (bukan pengajunya). Saat pengkabelan ke Overview dilakukan (lihat
Non-goals), kedua sumber pengecualian baseline ini perlu digabung — dicatat di sini
supaya tidak terlupa, bukan untuk dikerjakan sekarang.

## Non-goals (di luar dokumen ini)

- **Belum** mengkaitkan status relevansi/jadwal ini ke perhitungan Overview / Per
  Kelompok Aktivitas / Semua PJA. Itu langkah lanjutan setelah mekanisme pengajuan ini
  solid (masih ada pertanyaan terbuka dari diskusi sebelumnya: real-time vs ikut
  `peta-risiko:sync` berikutnya, dan Overview/Kelompok Aktivitas yang agregat lintas
  perusahaan).
- Tidak menambah notifikasi (email/lainnya) ke approver — cukup halaman daftar
  "Pending" yang bisa dicek manual.
- Tidak menyentuh `/master/baris`, `/master/grup`, atau halaman master lain.

## Anti-goals

- Jangan sampai approver harus baca ratusan baris satu-satu tanpa ringkasan — tinjauan
  harus berupa daftar perubahan (field, dari → ke), persis gaya pratinjau yang sudah ada
  sekarang, ditambah daftar rentang jadwal baru.
- Jangan kehilangan data `drm_status_aktivitas_harian` kalau ternyata sudah terisi —
  tabel itu di-retire dengan migrasi yang **hanya drop kalau kosong**; kalau ada isinya,
  dibiarkan apa adanya (tidak dipakai lagi) dan saya laporkan ke Anda untuk keputusan
  manual (saya sudah coba cek langsung ke DB sesi ini tapi koneksinya timeout dari sini).

## Keputusan tambahan (setelah tinjauan desain)

- **Self-approval dibolehkan.** `admin@gmail.com` boleh mengajukan sekaligus menyetujui
  pengajuannya sendiri — tidak ada guard `diajukan_oleh !== direview_oleh`. Alasan:
  cuma ada satu akun approver; kalau dilarang, pengajuan dari admin@gmail.com sendiri
  jadi mandek. Tetap tercatat jelas di `drm_status_relevansi_pengajuan` (kedua kolom
  `diajukan_oleh`/`direview_oleh` sama-sama terisi akun itu) jadi riwayatnya tidak
  tersembunyi.
- **Pengajuan yang bentrok dicegah di awal, bukan ditangani saat approve.** Sebelum
  pengajuan baru (Excel maupun manual) disimpan, sistem cek: apakah sudah ada
  pengajuan `PENDING` lain yang menyentuh baris kunci yang sama persis — untuk
  `perubahan_relevansi` kuncinya (`field`, `site`, `perusahaan`, `aktivitas` atau `ri`),
  untuk `jadwal_baru` kuncinya (`site`, `perusahaan`, `aktivitas`) tanpa peduli rentang
  tanggalnya (satu aktivitas yang sudah punya jadwal pending, jadwal baru lain untuk
  aktivitas yang sama ikut ditolak dulu, supaya tidak ada dua rentang yang disetujui
  tidak sinkron). Kalau bentrok, pengajuan baru ditolak dengan pesan yang menyebutkan
  baris mana dan menyuruh menunggu pengajuan itu diproses (atau minta approver
  menolaknya dulu). Ini DI LUAR deteksi "versi berubah sejak diunduh" yang sudah ada
  (itu tetap jalan terpisah, untuk kasus DB berubah sejak file diunduh).
- **Pengajuan bisa dilihat semua editor, bukan cuma approver** (keputusan saya — tidak
  ditanyakan balik, risikonya kecil): halaman daftar pengajuan menampilkan semua
  pengajuan (Pending/Approved/Rejected) ke siapa pun yang termasuk `master.editor`,
  supaya pengaju bisa melihat status pengajuannya sendiri tanpa perlu kanal notifikasi
  terpisah. Tombol Setujui/Tolak tetap hanya muncul & berfungsi untuk akun di
  `master.approver`.
- **`tanggal_mulai` boleh tanggal lampau, tanpa batas minimum** (keputusan saya): karena
  dipakai untuk melaporkan pola yang baru disadari belakangan ("ternyata minggu lalu
  aktivitas ini sudah berhenti"), bukan cuma untuk jadwal ke depan. Ini tidak merusak
  jejak audit karena baris `drm_status_relevansi_jadwal` tetap dicatat kapan DIBUAT
  (lewat `pengajuan_id` → `direview_pada`) terlepas dari `tanggal_mulai`-nya — jelas
  kelihatan "disetujui belakangan, berlaku surut ke tanggal X".

## Batasan (constraints)

- Approver: hanya akun dengan email `admin@gmail.com`. Ditaruh di
  `config/peta_risiko_drm.php` sebagai `master.approver` (array, bukan string hardcode di
  controller) — pola sama dengan `master.editor` yang sudah ada, defaultnya berisi
  `admin@gmail.com`, bisa ditambah lewat `.env` kalau nanti ada approver kedua.
  "Editor" (siapa yang boleh mengajukan) tetap pakai `master.editor` yang sudah ada;
  approver TIDAK otomatis jadi editor atau sebaliknya — dua daftar terpisah.
- Migrasi tidak dijalankan otomatis (kebiasaan proyek ini) — saya buat filenya saja,
  Anda jalankan `php artisan migrate` manual.
- Tidak mengubah `DrmStatusRelevansiUnggah::ekspor()`/`DrmMasterGrup::eksporBarisLazy()`
  di luar yang perlu (perbaikan filter site yang baru saja selesai tetap dipakai apa adanya).

## Pendekatan yang dipertimbangkan

Sudah dibahas & diputuskan bersama Anda:

- **Dipilih — dua sheet Excel terpisah.** Sheet "Status Relevansi" (seperti sekarang,
  nilai permanen) + sheet baru "Jadwal Aktivitas" (site · perusahaan · aktivitas ·
  tanggal mulai · tanggal selesai · status), baris sebanyak apa pun per aktivitas. Satu
  unggahan (gabungan dua sheet) = satu pengajuan, direview sebagai satu paket.
- **Tidak dipilih — satu sheet, tambah 2 kolom tanggal di kolom status harian yang
  ada.** Dilewati karena status harian berulang di semua baris bahaya milik aktivitas
  yang sama, jadi rentang tanggal akan terasa diulang-ulang per baris bahaya padahal
  sifatnya per-aktivitas.
- **Tidak dipilih — semua status (termasuk relevansi permanen) jadi rentang tanggal.**
  Over-engineering; kebutuhan rentang tanggal cuma ada di status harian/operasional.

## Desain

### Skema data baru

**`drm_status_relevansi_pengajuan`** (satu baris = satu pengajuan/batch, dari satu
unggahan Excel ATAU satu edit manual satu-baris):

| kolom | isi |
|---|---|
| `id` | |
| `sumber` | `excel` \| `manual` |
| `nama_berkas` | nama file asli (null untuk `manual`) |
| `status` | `PENDING` (bawaan) \| `APPROVED` \| `REJECTED` |
| `ringkasan` | teks pendek untuk daftar, mis. "3 relevansi aktivitas, 1 bahaya, 2 jadwal baru" |
| `perubahan_relevansi` | JSON: list `{field, site, perusahaan, ri?, aktivitas, sub?, bahaya?, dari, ke, versiDb}` — persis bentuk `ubah` yang sudah dihasilkan `DrmStatusRelevansiUnggah::pratinjau()` sekarang, dipakai ulang |
| `jadwal_baru` | JSON: list `{site, perusahaan, aktivitas, tanggal_mulai, tanggal_selesai, status}` |
| `diajukan_oleh`, `created_at` | |
| `direview_oleh`, `direview_pada`, `catatan_review` | diisi saat approve/reject |

Alasan JSON (bukan tabel anak terpisah): payloadnya cuma dibaca utuh dua kali (tampil di
halaman review, lalu diterapkan sekali saat approve), tidak perlu di-query per baris
lintas pengajuan — pola yang sama dipakai `dms_roster_pengajuan.perubahan`.

**`drm_status_relevansi_jadwal`** (baru — baris di sini SELALU hasil approved, inilah
"jadwal resmi"; menggantikan `drm_status_aktivitas_harian`):

| kolom | isi |
|---|---|
| `id` | |
| `kunci` | `crc32(norm(site)\|norm(perusahaan)\|norm(aktivitas))`, sama pola dengan tabel relevansi yang ada |
| `site`, `perusahaan`, `aktivitas` | |
| `tanggal_mulai` | date |
| `tanggal_selesai` | date, nullable = berlaku terus sampai ada jadwal baru yang menimpa |
| `status` | `relevan` (=Aktif) \| `tidak_relevan` (=Non Aktif) |
| `pengajuan_id` | FK ke pengajuan yang membuat baris ini (jejak asal) |
| `diubah_oleh` | approver, diisi saat approve |

Status pada tanggal **D** untuk satu (site, perusahaan, aktivitas) = status dari baris
`kunci` yang sama dengan `tanggal_mulai <= D` dan (`tanggal_selesai` kosong atau
`>= D`), **diambil yang `tanggal_mulai` paling baru** kalau ada beberapa yang
tumpang-tindih (jadi jadwal baru otomatis "menang" dari tanggal mulainya, tanpa perlu
menutup rentang lama secara eksplisit). Kosong = `relevan` (bawaan, sama seperti
sekarang).

`drm_status_relevansi_aktivitas` dan `drm_status_relevansi_bahaya` (yang sudah ada)
**tidak berubah strukturnya** — tetap nilai permanen "saat ini", tapi sekarang HANYA
ditulis lewat langkah approve pengajuan, tidak lagi langsung dari `ubahSatu()`/
`terapkan()`.

`drm_status_aktivitas_harian` **di-retire**: migrasi drop tabel ini HANYA kalau isinya 0
baris (dicek di migration `up()`); kalau tidak kosong, dibiarkan dan saya beri tahu Anda.

### Alur kerja baru

1. **Ajukan** — dua jalur, keduanya membuat `drm_status_relevansi_pengajuan` berstatus
   `PENDING`, TIDAK mengubah tabel efektif apa pun:
   - *Excel*: unggah → dibaca (sheet Status Relevansi dibaca seperti sekarang;
     sheet Jadwal Aktivitas baru dibaca jadi daftar rentang) → pratinjau (menampilkan
     diff relevansi + daftar jadwal baru, mendeteksi versi/konflik seperti sekarang) →
     tombol berubah dari **"Terapkan"** jadi **"Ajukan untuk Disetujui"**, yang
     menyimpan pengajuan lalu redirect ke halaman "Pengajuan Terkirim".
   - *Edit manual satu-baris* (chip langsung di tabel): `ubah()` yang sekarang menulis
     langsung, diganti jadi membuat pengajuan 1-item (`sumber = manual`) — tombol/chip di
     UI tetap sama posisinya, tapi hasilnya "Pengajuan dikirim, menunggu persetujuan
     admin@gmail.com" bukan "Tersimpan" instan.
2. **Tinjau** — halaman baru `/peta-risiko-pja/master/relevansi/pengajuan` (mengikuti pola
   `dms.roster-master.pengajuan`/`pengajuan-show`): daftar Pending/Approved/Rejected,
   klik satu pengajuan → lihat diff relevansi + daftar jadwal baru persis seperti
   pratinjau Excel sekarang.
3. **Setujui/Tolak** — hanya akun di `master.approver` boleh menekan tombol ini (yang
   lain, termasuk pengaju sendiri, cuma bisa lihat read-only).
   - **Setujui**: satu transaksi — upsert `drm_status_relevansi_aktivitas`/`_bahaya` dari
     `perubahan_relevansi` (apply persis seperti `terapkan()` sekarang), insert baris baru
     ke `drm_status_relevansi_jadwal` dari `jadwal_baru`, catat tiap keping ke
     `drm_master_log` (pola yang sama seperti sekarang, supaya Riwayat Perubahan Master
     tetap mencakup perubahan ini), lalu `status = APPROVED`.
   - **Tolak**: isi `catatan_review` (wajib), `status = REJECTED`, tidak ada yang
     diterapkan.
4. Nilai yang dibaca `DrmStatusRelevansiUnggah::ekspor()` (dipakai tabel index &
   Excel unduh) tetap dari `drm_status_relevansi_aktivitas`/`_bahaya` (approved-only,
   karena memang cuma itu yang pernah ditulis ke situ sekarang) ditambah lookup status
   harian dari `drm_status_relevansi_jadwal` (ganti query lama ke
   `drm_status_aktivitas_harian`) — untuk tanggal HARI INI (konsisten dengan perilaku
   "Status aktivitas (daily)" sekarang).

### Perubahan Excel

- Sheet "Status Relevansi": sama seperti sekarang, TAPI kolom "Status aktivitas
  (daily)" dihapus dari sheet ini (pindah jadi sheet terpisah, lihat di bawah) — hanya
  menyisakan kolom relevansi aktivitas & bahaya (2 kolom status, bukan 3).
- Sheet baru "Jadwal Aktivitas": kolom Site, Perusahaan, Aktivitas (tiga ini dropdown
  bergantung data yang ada, mengikuti pola validasi sel yang sudah dipakai), Tanggal
  Mulai, Tanggal Selesai (boleh kosong), Status (dropdown Aktif/Non Aktif). Baris kosong
  di bawah untuk perusahaan menambah rentang baru; tidak ada baris "bawaan" per
  kombinasi (beda dari sheet pertama yang satu baris = satu kombinasi existing) karena
  jadwal memang append-only.
- Tombol unduh tetap satu file (dua sheet sekaligus), tombol unggah tetap satu file.

### Yang diserahkan ke pembuat (keputusan kecil, bukan untuk ditanyakan balik)

- Nama route/tabel persis, nama kolom tambahan kecil (mis. urutan field JSON).
- Validasi: tanggal_mulai wajib, tanggal_selesai (jika diisi) harus >= tanggal_mulai;
  overlap antar rentang yang sudah approved TIDAK ditolak (dibolehkan, "yang terbaru
  menang" seperti dijelaskan di atas) — cuma overlap di DALAM satu pengajuan yang sama
  untuk kombinasi (site, perusahaan, aktivitas, tanggal) yang sama persis akan ditandai
  galat (sama ambigu dengan baris duplikat di pratinjau sekarang).
- Tampilan "Pengajuan Terkirim" & daftar Pending: styling mengikuti halaman
  `/master/relevansi` yang sudah ada, bukan desain baru dari nol.
- `ringkasan` dihitung otomatis dari isi `perubahan_relevansi`/`jadwal_baru` saat
  pengajuan dibuat.
