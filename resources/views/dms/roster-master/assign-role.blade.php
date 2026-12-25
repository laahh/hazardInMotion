@extends('dms.layouts.app')

@section('title', 'Assign Role')

@section('css')
@include('dms.roster-master._ui-css')
<style>
  .ar-label { font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 6px; display: block; }
  .ar-combo { position: relative; }
  .ar-opsi { position: absolute; z-index: 5; top: calc(100% + 4px); left: 0; right: 0; max-height: 260px; overflow-y: auto; margin: 0; padding: 6px; list-style: none; background: #fff; border: 1px solid #E2E8F0; border-radius: 10px; box-shadow: 0 10px 28px rgba(15, 23, 42, .14); }
  .ar-opsi li { display: flex; flex-direction: column; padding: 7px 10px; border-radius: 8px; font-size: 13px; color: #1E293B; cursor: pointer; }
  .ar-opsi li[hidden] { display: none; }
  .ar-opsi li small { font-size: 11.5px; color: #94A3B8; }
  .ar-opsi li:hover, .ar-opsi li.is-sorot { background: #F1F5F9; }
  .ar-opsi li[aria-selected="true"] { background: #EEF2FF; }
  .ar-opsi .ar-opsi__kosong { cursor: default; color: #94A3B8; text-align: center; }
  .ar-pt { max-height: clamp(130px, calc(100vh - 610px), 300px); overflow-y: auto; border: 1px solid #E2E8F0; border-radius: 10px; padding: 6px; }
  .ar-pt label { display: flex; align-items: center; gap: 10px; padding: 7px 10px; border-radius: 8px; font-size: 13px; color: #1E293B; cursor: pointer; margin: 0; }
  .ar-pt label:hover { background: #F1F5F9; }
  .ar-pt input:checked + span { font-weight: 600; color: #3730A3; }
  .ar-pt .ar-kosong { padding: 12px; font-size: 13px; color: #94A3B8; text-align: center; }
  .ar-aturan { font-size: 12px; color: #64748B; margin: 0; padding: 10px 12px 10px 28px; background: #F8FAFC; border-radius: 10px; }
  .ar-alat { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
  .ar-alat input { width: 260px; }
  .ar-tabel th { font-size: 11px; color: #64748B; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; background: #F8FAFC; border-bottom: 1px solid #EEF2F7; padding-top: 10px; padding-bottom: 10px; }
  .ar-tabel td { font-size: 13px; vertical-align: middle; border-bottom: 1px solid #F1F5F9; padding-top: 14px; padding-bottom: 14px; }
  .ar-tabel tbody tr:last-child td { border-bottom: 0; }
  .ar-tabel tbody tr:hover > td { background: #FAFBFF; }
  .ar-orang { display: flex; align-items: center; gap: 12px; min-width: 240px; }
  .ar-avatar { flex: none; width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center; background: #EEF2FF; color: #4338CA; font-size: 12px; font-weight: 700; }
  .ar-nama { font-weight: 600; color: #0F172A; }
  .ar-kecil { font-size: 11.5px; color: #94A3B8; }
  .ar-admin { font-size: 10.5px; font-weight: 700; padding: 1px 7px; border-radius: 999px; background: #EEF2FF; color: #4338CA; margin-left: 6px; }
  .ar-chips { display: flex; flex-wrap: wrap; gap: 4px; max-width: 720px; }
  .ar-chip { font-size: 12px; background: #F1F5F9; color: #334155; border-radius: 6px; padding: 2px 8px; }
  .ar-lagi { border: 0; background: none; padding: 2px 4px; font-size: 12px; font-weight: 600; color: #4F46E5; }
  @media (max-width: 575.98px) { .ar-alat, .ar-alat form, .ar-alat input { width: 100%; } }
</style>
@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <h6 class="fw-semibold mb-0">Assign Role</h6>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{{ route('dms.index') }}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>DMS
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Master Roster</li>
    <li>-</li>
    <li class="fw-medium">Assign Role</li>
  </ul>
</div>

@php $gagal = $errors->any() || (session('error') && old('user_id')); @endphp
@unless ($gagal)
  @include('dms.roster-master._alert')
@endunless

@if (! $siap)
  <div class="alert alert-warning bg-warning-100 text-warning-600 border-warning-100 px-24 py-13 mb-24 radius-8" role="alert">
    Tabel <code>dms_roster_master_akses</code> belum ada. Jalankan migrasi
    <code>2026_10_27_100000_create_dms_roster_master_akses_table.php</code> dulu.
    Sampai saat itu semua user tetap melihat semua roster di Approval.
  </div>
@endif

{{-- ══════════ DAFTAR ASSIGNMENT ══════════ --}}
<div class="rov-kartu">
  <div class="rov-kartu__kepala">
    <div>
      <div class="rov-kartu__judul">User &amp; perusahaan yang dipegang</div>
      <p class="rov-kartu__sub">{{ count($daftar) }} user. Mereka hanya melihat &amp; meng-approve roster perusahaan miliknya.</p>
    </div>
    <div class="ar-alat">
      <form method="GET" action="{{ route('dms.master-roster.assign-role', absolute: false) }}">
        <input type="search" name="q" value="{{ $cari }}" class="form-control form-control-sm" placeholder="Cari, lalu tekan Enter" aria-label="Cari user atau perusahaan">
      </form>
      <button type="button" class="btn btn-sm btn-primary-600 radius-8 d-inline-flex align-items-center gap-2" data-ar-baru>
        <iconify-icon icon="solar:user-plus-bold"></iconify-icon>Assign role
      </button>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table mb-0 ar-tabel">
      <thead>
        <tr>
          <th class="ps-24">User</th>
          <th>Perusahaan</th>
          <th>Diubah</th>
          <th class="pe-24 text-end"><span class="visually-hidden">Aksi</span></th>
        </tr>
      </thead>
      <tbody>
        @forelse ($daftar as $d)
          @php
            $inisial = mb_strtoupper(implode('', array_map(static fn (string $w): string => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', trim((string) $d['nama']), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 2))));
          @endphp
          <tr>
            <td class="ps-24">
              <div class="ar-orang">
                <span class="ar-avatar" aria-hidden="true">{{ $inisial ?: '—' }}</span>
                <div>
                  <div class="ar-nama">{{ $d['nama'] }}@if ($d['admin'])<span class="ar-admin">admin</span>@endif</div>
                  <div class="ar-kecil">{{ $d['email'] }}</div>
                </div>
              </div>
            </td>
            <td>
              <div class="ar-chips">
                @foreach ($d['perusahaan'] as $i => $pt)<span @class(['ar-chip', 'd-none' => $i >= 6])>{{ $pt }}</span>@endforeach
                @if (count($d['perusahaan']) > 6)<button type="button" class="ar-lagi" data-ar-lagi>+{{ count($d['perusahaan']) - 6 }} lainnya</button>@endif
              </div>
            </td>
            <td class="text-nowrap ar-kecil">
              {{ $d['diubah'] ? \Carbon\CarbonImmutable::parse($d['diubah'])->format('d/m/Y H:i') : '—' }}
              @if ($d['oleh'])<span class="d-block">oleh {{ $d['oleh'] }}</span>@endif
            </td>
            <td class="pe-24 text-end text-nowrap">
              <button type="button" class="btn btn-sm btn-outline-primary-600 radius-8"
                      data-ar-ubah="{{ $d['user_id'] }}" data-ar-pt-user="{{ json_encode($d['perusahaan']) }}">Ubah</button>
              <form action="{{ route('dms.master-roster.assign-role.destroy', $d['user_id'], absolute: false) }}" method="POST" class="d-inline"
                    onsubmit="return confirm({{ json_encode('Hapus seluruh assign perusahaan '.$d['nama'].'?', JSON_UNESCAPED_UNICODE) }});">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-link text-danger-600">Hapus</button>
              </form>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="4" class="text-center text-secondary-light py-24">
              {{ $cari !== '' ? 'Tidak ada yang cocok dengan "'.$cari.'".' : 'Belum ada user yang di-assign. Klik "Assign role" untuk mulai.' }}
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- ══════════ MODAL FORM ASSIGN ══════════ --}}
<div class="modal fade" id="arModal" tabindex="-1" aria-labelledby="arModalJudul" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: min(600px, 96vw)">
    <form method="POST" action="{{ route('dms.master-roster.assign-role.store', absolute: false) }}" class="modal-content radius-12" id="arForm">
      @csrf
      <div class="modal-header py-16 px-24">
        <div>
          <div class="rov-kartu__judul" id="arModalJudul">Assign perusahaan ke user</div>
          <p class="rov-kartu__sub">Menyimpan akan <b>mengganti</b> seluruh perusahaan user tersebut.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body px-24 py-20 d-flex flex-column gap-3">
        @if ($gagal)
          @include('dms.roster-master._alert')
        @endif
        <div>
          <label class="ar-label" for="arUser">User</label>
          <div class="ar-combo">
            <input type="text" id="arUser" class="form-control" placeholder="Ketik nama atau email…" autocomplete="off"
                   role="combobox" aria-expanded="false" aria-controls="arUserDaftar" aria-autocomplete="list">
            <input type="hidden" name="user_id" value="{{ old('user_id') }}" data-ar-user-id>
            <ul class="ar-opsi" id="arUserDaftar" role="listbox" hidden>
              @foreach ($users as $u)
                <li role="option" id="arOpsi{{ $u->id }}" data-id="{{ $u->id }}" data-label="{{ $u->name }}{{ $u->email ? ' · '.$u->email : '' }}" aria-selected="false">
                  <span>{{ $u->name }}</span><small>{{ $u->email }}</small>
                </li>
              @endforeach
              <li class="ar-opsi__kosong" data-ar-user-kosong hidden>Tidak ada user yang cocok.</li>
            </ul>
          </div>
          <div class="text-danger-600 text-xs mt-4" data-ar-user-galat hidden>Pilih user dari daftar.</div>
        </div>

        <div>
          <div class="d-flex align-items-center justify-content-between mb-6">
            <span class="ar-label mb-0">Perusahaan <span class="text-secondary-light fw-normal" data-ar-jumlah>(0 dipilih)</span></span>
            <button type="button" class="btn btn-link btn-sm p-0 text-primary-600" data-ar-bersih>Kosongkan</button>
          </div>
          <input type="search" class="form-control form-control-sm mb-8" placeholder="Cari perusahaan…" data-ar-cari-pt aria-label="Cari perusahaan">
          <div class="ar-pt" data-ar-pt>
            @forelse ($pilihanPt as $pt)
              <label data-ar-nama="{{ mb_strtolower($pt) }}">
                <input type="checkbox" class="form-check-input m-0" name="perusahaan[]" value="{{ $pt }}"
                       @checked(in_array($pt, (array) old('perusahaan', []), true))>
                <span>{{ $pt }}</span>
              </label>
            @empty
              <div class="ar-kosong">Daftar perusahaan belum tersedia. Coba lagi setelah sinkronisasi karyawan aktif berikutnya.</div>
            @endforelse
            <div class="ar-kosong d-none" data-ar-tidak-ada>Tidak ada perusahaan yang cocok.</div>
          </div>
        </div>

        <ul class="ar-aturan">
          <li>Roster berisi beberapa perusahaan hanya bisa di-approve user yang di-assign ke <b>semua</b> perusahaannya.</li>
          <li>Admin tanpa assign tetap melihat semua roster. User biasa tanpa assign tidak melihat roster apa pun.</li>
        </ul>
      </div>
      <div class="modal-footer px-24 py-12">
        <button type="button" class="btn btn-sm btn-outline-secondary radius-8 px-16" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-sm btn-primary-600 radius-8 px-20" @disabled(! $siap)>Simpan</button>
      </div>
    </form>
  </div>
</div>
@endsection

@section('page-scripts')
<script>
// Assign Role: form dalam modal; "Ubah" mengisinya dari baris tabel.
(function () {
    'use strict';
    var form = document.getElementById('arForm');
    if (!form) { return; }
    // ── Pilihan user yang bisa dicari (combobox) ──
    var user = document.getElementById('arUser');
    var userId = form.querySelector('[data-ar-user-id]');
    var daftarUser = document.getElementById('arUserDaftar');
    var galatUser = form.querySelector('[data-ar-user-galat]');
    var opsi = Array.prototype.slice.call(daftarUser.querySelectorAll('[data-id]'));
    var sorot = -1;

    function tampil() { return opsi.filter(function (o) { return !o.hidden; }); }
    function buatSorot(i) {
        var t = tampil();
        sorot = t.length ? (i + t.length) % t.length : -1;
        opsi.forEach(function (o) { o.classList.remove('is-sorot'); });
        user.removeAttribute('aria-activedescendant');
        if (sorot >= 0) {
            t[sorot].classList.add('is-sorot');
            t[sorot].scrollIntoView({ block: 'nearest' });
            user.setAttribute('aria-activedescendant', t[sorot].id);
        }
    }
    function saringUser(q) {
        opsi.forEach(function (o) { o.hidden = q !== '' && o.dataset.label.toLowerCase().indexOf(q) === -1; });
        daftarUser.querySelector('[data-ar-user-kosong]').hidden = tampil().length > 0;
    }
    function bukaDaftar(q) {
        saringUser(q);
        daftarUser.hidden = false;
        user.setAttribute('aria-expanded', 'true');
        buatSorot(0);
    }
    function tutupDaftar() {
        daftarUser.hidden = true;
        user.setAttribute('aria-expanded', 'false');
        user.removeAttribute('aria-activedescendant');
    }
    function pilihUser(id) {
        var o = opsi.filter(function (x) { return x.dataset.id === String(id); })[0];
        userId.value = o ? o.dataset.id : '';
        user.value = o ? o.dataset.label : '';
        opsi.forEach(function (x) { x.setAttribute('aria-selected', x === o ? 'true' : 'false'); });
        if (o) { galatUser.hidden = true; }
        tutupDaftar();
    }

    // Klik kotak menampilkan semua user; mengetik menyaring & membatalkan pilihan lama.
    user.addEventListener('focus', function () { user.select(); bukaDaftar(''); });
    user.addEventListener('click', function () { if (daftarUser.hidden) { bukaDaftar(''); } });
    user.addEventListener('input', function () { userId.value = ''; opsi.forEach(function (x) { x.setAttribute('aria-selected', 'false'); }); bukaDaftar(user.value.trim().toLowerCase()); });
    user.addEventListener('blur', function () { if (userId.value) { pilihUser(userId.value); } else { tutupDaftar(); } });
    user.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (daftarUser.hidden) { bukaDaftar(''); } else { buatSorot(sorot + (e.key === 'ArrowDown' ? 1 : -1)); }
        } else if (e.key === 'Enter' && !daftarUser.hidden) {
            e.preventDefault();
            var t = tampil();
            if (t[sorot]) { pilihUser(t[sorot].dataset.id); }
        } else if (e.key === 'Escape' && !daftarUser.hidden) {
            // Escape pertama hanya menutup daftar, bukan modalnya.
            e.preventDefault();
            e.stopPropagation();
            tutupDaftar();
        }
    });
    // mousedown supaya terpilih sebelum blur menutup daftar.
    daftarUser.addEventListener('mousedown', function (e) {
        e.preventDefault();
        var o = e.target.closest('[data-id]');
        if (o) { pilihUser(o.dataset.id); }
    });
    form.addEventListener('submit', function (e) {
        if (!userId.value) { e.preventDefault(); galatUser.hidden = false; user.focus(); }
    });
    pilihUser(userId.value);
    var modalEl = document.getElementById('arModal');
    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    var judul = document.getElementById('arModalJudul');
    var cariPt = form.querySelector('[data-ar-cari-pt]');

    // Isi modal untuk satu user (kosong = assign baru).
    function buka(id, daftarPt) {
        var pilih = daftarPt.map(function (p) { return p.toUpperCase(); });
        pilihUser(id);
        galatUser.hidden = true;
        kotak().forEach(function (c) { c.checked = pilih.indexOf(c.value.toUpperCase()) !== -1; });
        cariPt.value = '';
        cariPt.dispatchEvent(new Event('input'));
        judul.textContent = id ? 'Ubah perusahaan user' : 'Assign perusahaan ke user';
        hitung();
        modal.show();
    }
    var kotak = function () { return form.querySelectorAll('[data-ar-pt] input[type=checkbox]'); };
    var jumlah = form.querySelector('[data-ar-jumlah]');
    var hitung = function () {
        var n = 0;
        kotak().forEach(function (c) { if (c.checked) { n++; } });
        jumlah.textContent = '(' + n + ' dipilih)';
    };

    form.querySelector('[data-ar-cari-pt]').addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        var ada = 0;
        form.querySelectorAll('[data-ar-nama]').forEach(function (l) {
            var cocok = q === '' || l.dataset.arNama.indexOf(q) !== -1;
            l.classList.toggle('d-none', !cocok);
            if (cocok) { ada++; }
        });
        form.querySelector('[data-ar-tidak-ada]').classList.toggle('d-none', ada > 0);
    });
    form.addEventListener('change', hitung);
    form.querySelector('[data-ar-bersih]').addEventListener('click', function () {
        kotak().forEach(function (c) { c.checked = false; });
        hitung();
    });
    document.querySelector('[data-ar-baru]').addEventListener('click', function () { buka('', []); });
    document.querySelectorAll('[data-ar-ubah]').forEach(function (b) {
        b.addEventListener('click', function () { buka(b.dataset.arUbah, JSON.parse(b.dataset.arPtUser || '[]')); });
    });
    document.querySelectorAll('[data-ar-lagi]').forEach(function (b) {
        b.addEventListener('click', function () {
            b.parentElement.querySelectorAll('.ar-chip.d-none').forEach(function (c) { c.classList.remove('d-none'); });
            b.remove();
        });
    });
    // Simpan gagal: buka lagi dengan isian sebelumnya.
    if (@json((bool) $gagal)) { modal.show(); }
    hitung();
})();
</script>
@endsection
