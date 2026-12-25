{{-- Delegasi tugas di Form Edit per SID: tanggal bertugas → pengganti → alasan. Jadwal pindah setelah disetujui. --}}
<section class="ocr-card" id="fsDelegasi" hidden>
  <h2 class="ocr-card-title"><span class="ocr-num">2</span> Delegasikan tugas</h2>
  <p class="ocr-hint" style="margin-top:-.5rem">Shift dan lokasi penugasan di tanggal terpilih pindah ke pengganti setelah disetujui.</p>

  <div class="ocr-field">
    <label>Tanggal tugas <span class="ocr-req">*</span></label>
    <div class="fs-tugas" id="fsTugas"></div>
  </div>

  <div class="ocr-field">
    <label for="fsCariRekan">Pengganti <span class="ocr-req">*</span></label>
    <input class="ocr-input" type="search" id="fsCariRekan" placeholder="Cari nama atau SID" autocomplete="off">
    <div class="fs-rekan" id="fsRekan" role="radiogroup" aria-label="Pengganti"></div>
  </div>

  <div class="ocr-field">
    <label for="fsAlasan">Alasan Anda tidak bertugas <span class="ocr-req">*</span></label>
    <select class="ocr-input" id="fsAlasan">
      <option value="">Pilih alasan…</option>
      @foreach ($alasan as $k => $nama)
        <option value="{{ $k }}">{{ $nama }} ({{ $k }})</option>
      @endforeach
    </select>
  </div>

  <div class="ocr-field">
    <label for="fsCatatanDelegasi">Keterangan <span style="font-weight:400;color:var(--ocr-muted)">(opsional)</span></label>
    <textarea class="ocr-input" id="fsCatatanDelegasi" rows="2" maxlength="1000" placeholder="Mis. ada keperluan keluarga, tugas sudah disepakati"></textarea>
  </div>

  <button type="button" class="ocr-btn ocr-btn-primary ocr-btn-block" id="fsKirimDelegasi" disabled><span class="material-symbols-outlined">send</span><span id="fsKirimDelegasiTeks">Ajukan delegasi</span></button>
</section>

@push('styles')
<style>
  .fs-mode { display: grid; grid-template-columns: 1fr 1fr; gap: .35rem; padding: .35rem; margin-bottom: .85rem; background: #fff; border: 1px solid var(--ocr-line); border-radius: 12px; }
  .fs-mode button { display: flex; align-items: center; justify-content: center; gap: .35rem; border: 0; background: transparent; border-radius: 8px; padding: .55rem; font: inherit; font-size: .85rem; font-weight: 600; color: var(--ocr-muted); cursor: pointer; }
  .fs-mode button[aria-pressed="true"] { background: var(--ocr-brand-soft); color: var(--ocr-brand); }
  .fs-tugas, .fs-rekan { display: grid; gap: .4rem; }
  .fs-rekan { max-height: 280px; overflow-y: auto; margin-top: .4rem; }
  .fs-tugas .fs-opsi, .fs-rekan .fs-opsi { margin: 0; display: flex; align-items: center; gap: .65rem; border: 1.5px solid var(--ocr-line); border-radius: 10px; padding: .5rem .7rem; cursor: pointer; background: #fff; }
  .fs-opsi:has(input:checked) { border-color: var(--ocr-brand); background: var(--ocr-brand-soft); }
  .fs-opsi.is-mati { opacity: .55; cursor: not-allowed; }
  .fs-opsi span { flex: 1; min-width: 0; font-size: .86rem; font-weight: 600; }
  .fs-opsi small { display: block; font-weight: 400; font-size: .74rem; color: var(--ocr-muted); }
  .fs-opsi input { flex: none; margin: 0; }
  .fs-opsi .rm-sel { flex: none; width: 48px; min-width: 48px; height: 24px; line-height: 24px; font-size: 11px; }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', mulaiDelegasi);
if (document.readyState !== 'loading') { mulaiDelegasi(); }

function mulaiDelegasi() {
    'use strict';
    if (window.fsDelegasiSiap || !window.fsForm) { return; }
    window.fsDelegasiSiap = true;

    var URL_DELEGASI = @json(route('dms.master-roster.edit-form.delegasi.pilihan', absolute: false));
    function el(id) { return document.getElementById(id); }
    var f = window.fsForm;
    var mode = 'ubah';
    var sid = null;
    var pilihan = null;   // {tugas, rekan} dari server
    var tanggalPilih = {};
    var rekanPilih = '';

    function teksTanggal(t) { return f.tanggal(t, { weekday: 'long', day: '2-digit', month: 'short' }); }

    function baris(jenis, nama, nilai, dipilih, mati, judul, keterangan, kode, saatUbah) {
        var label = document.createElement('label');
        label.className = 'fs-opsi' + (mati ? ' is-mati' : '');
        var input = document.createElement('input');
        input.type = jenis;
        input.name = nama;
        input.value = nilai;
        input.checked = dipilih;
        input.disabled = mati;
        input.addEventListener('change', function () { saatUbah(input.checked); });
        var teks = document.createElement('span');
        teks.textContent = judul;
        var kecil = document.createElement('small');
        kecil.textContent = keterangan;
        teks.appendChild(kecil);
        label.append(input, teks);
        if (kode !== null) {
            var sel = document.createElement('div');
            sel.className = 'rm-sel ' + f.kelasKode(kode);
            sel.textContent = kode || '–';
            label.appendChild(sel);
        }
        return label;
    }

    function terpilih() { return Object.keys(tanggalPilih).sort(); }

    function halanganRekan(r) {
        var t = terpilih().filter(function (x) { return r.halangan[x]; })[0];
        return t ? teksTanggal(t) + ': ' + r.halangan[t] : null;
    }

    function gambarTugas() {
        var wadah = el('fsTugas');
        wadah.textContent = '';
        if (!pilihan.tugas.length) {
            wadah.textContent = 'Tidak ada tugas mulai hari ini sampai seminggu ke depan yang bisa didelegasikan.';
            return;
        }
        pilihan.tugas.forEach(function (t) {
            wadah.appendChild(baris('checkbox', 'fsTgl', t.tanggal, !!tanggalPilih[t.tanggal], false, teksTanggal(t.tanggal),
                t.lokasi.length ? t.lokasi.join(', ') : 'Tanpa lokasi penugasan', t.kode, function (ya) {
                    if (ya) { tanggalPilih[t.tanggal] = true; } else { delete tanggalPilih[t.tanggal]; }
                    gambarRekan();
                }));
        });
    }

    function gambarRekan() {
        var wadah = el('fsRekan');
        var cari = el('fsCariRekan').value.trim().toLowerCase();
        var tgl = terpilih();
        wadah.textContent = '';
        pilihan.rekan.forEach(function (r) {
            var halangan = halanganRekan(r);
            if (halangan && r.sid === rekanPilih) { rekanPilih = ''; }
            if (cari && ((r.nama || '') + ' ' + r.sid).toLowerCase().indexOf(cari) === -1) { return; }
            var jadwal = tgl.map(function (t) { return r.kode[t] || '–'; }).join(', ');
            wadah.appendChild(baris('radio', 'fsRekan', r.sid, r.sid === rekanPilih, !!halangan, r.nama || r.sid,
                r.sid + ' · ' + (r.jabatan || '—') + (halangan ? ' · ' + halangan : (tgl.length ? ' · jadwalnya: ' + jadwal : '')), null, function () {
                    rekanPilih = r.sid;
                    segarkan();
                }));
        });
        if (!wadah.childElementCount) {
            wadah.textContent = pilihan.rekan.length ? 'Tidak ada yang cocok.' : 'Belum ada rekan satu site di roster.';
        }
        segarkan();
    }

    function segarkan() {
        var n = terpilih().length;
        el('fsKirimDelegasi').disabled = !(n && rekanPilih && el('fsAlasan').value);
        el('fsKirimDelegasiTeks').textContent = n ? 'Ajukan delegasi (' + n + ' tanggal)' : 'Ajukan delegasi';
    }

    function muat() {
        el('fsTugas').textContent = 'Memuat…';
        el('fsRekan').textContent = '';
        var untuk = sid;
        f.kirim(URL_DELEGASI + '?' + new URLSearchParams({ sid: untuk }).toString())
            .then(function (r) {
                if (untuk !== sid) { return; }
                pilihan = r.data;
                gambarTugas();
                gambarRekan();
            })
            .catch(function (g) { el('fsTugas').textContent = ''; f.tampilGalat(g); });
    }

    function tampilMode() {
        var delegasi = mode === 'delegasi';
        el('fsMode').hidden = sid === null;
        el('fsDelegasi').hidden = sid === null || !delegasi;
        el('fsJadwal').hidden = sid === null || delegasi;
        if (delegasi) { el('fsKirim').hidden = true; } else if (sid !== null) { f.gambarRingkas(); }
        el('fsMode').querySelectorAll('button').forEach(function (b) {
            b.setAttribute('aria-pressed', b.dataset.mode === mode ? 'true' : 'false');
        });
    }

    document.addEventListener('fs:jadwal', function (e) {
        sid = e.detail ? e.detail.sid : null;
        pilihan = null;
        tanggalPilih = {};
        rekanPilih = '';
        el('fsCariRekan').value = '';
        el('fsAlasan').value = '';
        el('fsCatatanDelegasi').value = '';
        segarkan();
        tampilMode();
        if (sid !== null && mode === 'delegasi') { muat(); }
    });

    el('fsMode').addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b || b.dataset.mode === mode) { return; }
        mode = b.dataset.mode;
        tampilMode();
        if (mode === 'delegasi' && !pilihan) { muat(); }
    });

    el('fsCariRekan').addEventListener('input', function () { if (pilihan) { gambarRekan(); } });
    el('fsAlasan').addEventListener('change', segarkan);

    el('fsKirimDelegasi').addEventListener('click', function () {
        var tombol = this;
        tombol.disabled = true;
        f.tampil(el('fsGalat'), '');
        f.kirim(@json(route('dms.master-roster.edit-form.delegasi', absolute: false)), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ sid: sid, pengganti: rekanPilih, tanggal: terpilih(), alasan: el('fsAlasan').value, catatan: el('fsCatatanDelegasi').value.trim() }),
        })
            .then(function (r) {
                f.pasang(r.data);
                f.tampil(el('fsSukses'), r.pesan);
                el('fsSukses').scrollIntoView({ block: 'center', behavior: 'smooth' });
            })
            .catch(function (g) { segarkan(); f.tampilGalat(g); });
    });
}
</script>
@endpush
