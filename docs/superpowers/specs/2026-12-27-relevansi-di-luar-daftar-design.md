# Status Relevansi: aktivitas di luar daftar HIRA

**Tujuan.** Perusahaan menambah aktivitas sendiri di Excel Status Relevansi. Sekarang baris itu ditolak sebagai galat dan hilang. Baris itu perlu dikumpulkan dan diberi label sebagai masukan (feedback) untuk melengkapi HIRA.

**Pendekatan**
- A. Daftar saja, tindak lanjut di luar sistem.
- B. Daftar + tombol "Ajukan ke master" lewat persetujuan Input Manual yang sudah ada. **Dipilih user, 27 Des 2026.**

**Yang dianggap "di luar daftar"** (sheet Status Relevansi)
- ID baris kosong/bukan angka, dengan Site, Perusahaan, dan Aktivitas terisi.
- Baris hasil salin: ID ada, tetapi nama Aktivitas beda dari master; atau ID yang sama muncul lebih dari sekali dan Sub/Bahaya-nya beda dari master.
- Baris yang isinya sudah persis ada di daftar tetap galat.

**Label** (dihitung ulang setiap halaman dibuka, terhadap `drm_master_baris` sumber HIRA, bukan dokumen HIRA langsung)
- `belum_ada`: nama aktivitas tidak ada di HIRA. Nama yang mirip ditampilkan sebagai petunjuk.
- `tanpa_dokumen` (diminta user 28 Des 2026): nama aktivitas sudah terdaftar di HIRA, tetapi tidak ada dokumen HIRA di aktivitas itu maupun turunannya. Dicek ke database `hira` di ClickHouse (cache 1 jam). Bila ClickHouse gagal, tampil sebagai `belum_ada` dengan keterangan di halaman.
- `belum_dipetakan`: aktivitas ada, tetapi belum terhubung ke site + perusahaan itu. Tindak lanjutnya di Grup Lokasi & Aktivitas, bukan menambah baris master.
- `rincian_baru`: aktivitas sudah terdaftar di site + perusahaan itu, sub/bahaya-nya yang baru.

**Penyimpanan.** Tabel `drm_status_relevansi_luar`, unik per isi baris. Disimpan saat pratinjau diajukan, satu transaksi dengan pengajuan status. Migrasi dijalankan user; sebelum itu halaman lama tetap berfungsi.

**Ajukan ke master.** Bahaya wajib diisi. Isi yang sama dengan pengajuan Input Manual yang belum ditolak akan ditautkan, bukan digandakan. Label "Belum ada di HIRA" tetap ada setelah disetujui karena dokumen HIRA-nya memang belum ada.

**Di luar cakupan.** Membaca ulang unggahan lama (berkasnya tidak disimpan sistem) dan memasukkan baris manual ke grup lokasi secara otomatis.
