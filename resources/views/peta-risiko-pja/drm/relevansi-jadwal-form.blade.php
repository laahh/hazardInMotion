@extends('peta-risiko-pja._layout-drm')

@section('title', 'Jadwal Aktivitas · Status Relevansi')

@section('hero-aksi')
  <a class="pr-back" href="{{ route('peta-risiko-pja.master.relevansi.index') }}"><span class="material-symbols-outlined" style="font-size:18px">arrow_back</span> Status Relevansi</a>
@endsection

@section('hero')
  <p class="pr-kicker"><span>Peta Risiko PJA</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span>Status Relevansi</span><span class="material-symbols-outlined tp-crumb-sep">chevron_right</span><span class="tp-kini">Jadwal Aktivitas</span></p>
  <h1 class="pr-title">Ajukan jadwal Aktivitas</h1>
  <p class="pr-sub">Tentukan rentang tanggal status Aktivitas ini aktif/non aktif. Pengajuan ini menunggu disetujui admin sebelum berlaku.</p>
@endsection

@section('content')
<style>
  .jf-card { max-width: 560px; }
  .jf-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 18px; }
  .jf-info span { display: block; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #595c5e; }
  .jf-info b { display: block; font-size: 14px; font-weight: 600; color: #2c2f31; margin-top: 2px; word-break: break-word; }
  .jf-field { margin-bottom: 14px; }
  .jf-field label { display: block; font-size: 12.5px; font-weight: 600; color: #2c2f31; margin-bottom: 4px; }
  .jf-field select, .jf-field input { width: 100%; padding: 9px 12px; border-radius: 10px; border: 1px solid rgba(171, 173, 175, .45); font-size: 13.5px; box-sizing: border-box; }
  .jf-aksi { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px; }
  .jf-btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 999px; border: 0; background: #3952bc; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; }
  .jf-btn.sek { background: #fff; color: #2c2f31; border: 1px solid rgba(171, 173, 175, .45); }
  .jf-btn:disabled { opacity: .5; cursor: not-allowed; }
  .jf-galat { display: none; padding: 10px 14px; border-radius: 10px; background: #fdecef; color: #9b1c31; font-size: 13px; margin-top: 12px; }
</style>

<div class="pr-card jf-card">
  <div class="jf-info">
    <div><span>Site</span><b>{{ $site ?: '–' }}</b></div>
    <div><span>Perusahaan</span><b>{{ $perusahaan ?: '–' }}</b></div>
    <div><span>Aktivitas</span><b>{{ $aktivitas ?: '–' }}</b></div>
  </div>

  <form id="jf-form">
    <input type="hidden" name="field" value="status_harian">
    <input type="hidden" name="ri" value="1">
    <input type="hidden" name="site" value="{{ $site }}">
    <input type="hidden" name="perusahaan" value="{{ $perusahaan }}">
    <input type="hidden" name="aktivitas" value="{{ $aktivitas }}">

    <div class="jf-field">
      <label for="jf-status">Status</label>
      <select id="jf-status" name="status_label" required>
        <option value="Aktif">Aktif</option>
        <option value="Non Aktif">Non Aktif</option>
      </select>
    </div>
    <div class="jf-field">
      <label for="jf-mulai">Mulai</label>
      <input type="date" id="jf-mulai" name="mulai" value="{{ now()->toDateString() }}" required>
    </div>
    <div class="jf-field">
      <label for="jf-selesai">Selesai (opsional, kosongkan jika masih berlaku)</label>
      <input type="date" id="jf-selesai" name="selesai">
    </div>

    <div class="jf-galat" id="jf-galat"></div>

    <div class="jf-aksi">
      <button class="jf-btn" type="submit" id="jf-submit"><span class="material-symbols-outlined" style="font-size:18px">send</span> Ajukan</button>
      <a class="jf-btn sek" href="{{ route('peta-risiko-pja.master.relevansi.index') }}">Batal</a>
    </div>
  </form>
</div>
@endsection

@section('scripts')
<script>
  const URL_UBAH = @json(route('peta-risiko-pja.master.relevansi.ubah'));
  const URL_INDEX = @json(route('peta-risiko-pja.master.relevansi.index', ['site' => $site, 'diajukan' => 1]));
  const CSRF = @json(csrf_token());
  const form = document.getElementById('jf-form');
  const galat = document.getElementById('jf-galat');
  const tombol = document.getElementById('jf-submit');

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    galat.style.display = 'none';
    tombol.disabled = true;
    const fd = new FormData(form);
    const statusLabel = fd.get('status_label');
    const payload = {
      field: fd.get('field'),
      ri: fd.get('ri'),
      site: fd.get('site'),
      perusahaan: fd.get('perusahaan'),
      aktivitas: fd.get('aktivitas'),
      status: statusLabel === 'Aktif' ? 'relevan' : 'tidak_relevan',
      mulai: fd.get('mulai'),
      selesai: fd.get('selesai') || null,
    };
    fetch(URL_UBAH, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify(payload),
    })
      .then((r) => r.json().then((j) => (r.ok ? j : Promise.reject(j))))
      .then(() => { window.location = URL_INDEX; })
      .catch((j) => {
        galat.textContent = (j && (j.message || j.pesan)) || 'Gagal mengajukan, periksa isian lalu coba lagi.';
        galat.style.display = 'block';
        tombol.disabled = false;
      });
  });
</script>
@endsection
