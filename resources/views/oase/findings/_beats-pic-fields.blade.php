{{--
    Blok "PIC Penerima Laporan" di form Tambah & modal Edit BEATS — meniru
    bagian Penanggung Jawab di form hazard /isc/maps: cari by nama/SID, lalu
    SID/NPK/Nama/Jabatan PIC tampil read-only. SID hanya terisi kalau dipilih
    dari daftar (lihat initPicIdentitySearch di event.blade.php), jadi ketikan
    bebas tidak pernah tersimpan sebagai pic_sid.

    $pic: ['sid','npk','nama','jabatan'] nilai awal (kosong untuk form Tambah).
    $saran: nama owner/assessor finding, ditampilkan sebagai petunjuk saja.
--}}
@php
    $pic = array_merge(['sid' => '', 'npk' => '', 'nama' => '', 'jabatan' => ''], array_filter($pic ?? []));
    $saran = trim((string) ($saran ?? ''));
@endphp
<div class="beats-pic-block js-oase-pic-block">
    <div class="beats-pic-head">
        <strong>PIC Penerima Laporan</strong>
        <span>Pilih dari daftar karyawan, data terisi otomatis.</span>
    </div>
    <div class="beats-pic-grid">
        <label class="position-relative">Cari PIC (Nama / NIK / SID)
            <input type="text" class="js-oase-pic-identity-search" autocomplete="off"
                placeholder="Ketik minimal 2 huruf&hellip;"
                value="{{ $pic['sid'] !== '' ? trim($pic['nama'].' ('.$pic['sid'].')') : '' }}">
            <input type="hidden" name="pic_sid" class="js-oase-pic-identity-value" value="{{ $pic['sid'] }}">
            <ul class="list-group js-oase-pic-identity-results position-absolute w-100 shadow-sm"
                style="z-index: 1000; display: none; max-height: 220px; overflow-y: auto; top: 100%;"></ul>
        </label>
        <label>SID PIC
            <input type="text" class="js-oase-pic-sid" value="{{ $pic['sid'] }}" readonly>
        </label>
        <label>NPK PIC
            <input type="text" class="js-oase-pic-npk" value="{{ $pic['npk'] }}" readonly>
        </label>
        <label>Nama PIC
            <input type="text" class="js-oase-pic-nama" value="{{ $pic['nama'] }}" readonly>
        </label>
        <label>Jabatan PIC
            <input type="text" class="js-oase-pic-jabatan" value="{{ $pic['jabatan'] }}" readonly>
        </label>
    </div>
    @if($saran !== '')
    <div class="beats-pic-hint">Owner finding: <strong>{{ $saran }}</strong> &middot; cari namanya di atas bila dia PIC penerimanya.</div>
    @endif
</div>
