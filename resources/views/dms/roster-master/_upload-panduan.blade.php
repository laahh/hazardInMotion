{{--
  Panduan untuk pengguna baru di halaman Upload Roster. Terbuka otomatis sekali
  per browser (localStorage), sesudahnya lewat tombol "Panduan".
--}}
<style>
  /* Penanda langkah: lingkaran bernomor yang dihubungkan garis. */
  .rpd-stepper { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); margin: 0; padding: 0; list-style: none; }
  .rpd-stepper li { position: relative; text-align: center; }
  .rpd-stepper li:not(:first-child)::before { content: ''; position: absolute; top: 16px; right: calc(50% + 22px); width: calc(100% - 44px); height: 2px; background: #E2E8F0; }
  .rpd-stepper li.is-lewat::before, .rpd-stepper li.is-kini::before { background: #6366F1; }
  .rpd-stepper button { display: flex; flex-direction: column; align-items: center; gap: 6px; width: 100%; border: 0; background: none; padding: 0; font-size: 12px; font-weight: 600; color: #94A3B8; }
  .rpd-stepper span { width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center; border: 2px solid #E2E8F0; background: #fff; font-size: 14px; }
  .rpd-stepper li.is-lewat span { background: #6366F1; border-color: #6366F1; color: #fff; }
  .rpd-stepper li.is-kini span { border-color: #6366F1; color: #4338CA; box-shadow: 0 0 0 4px #EEF2FF; }
  .rpd-stepper li.is-lewat button, .rpd-stepper li.is-kini button { color: #0F172A; }
  .rpd-stepper button:focus-visible span { outline: 2px solid #6366F1; outline-offset: 2px; }

  .rpd-layar { min-height: 250px; padding-top: 24px; }
  .rpd-layar .tab-pane { text-align: center; }
  .rpd-ikon { display: inline-grid; place-items: center; width: 56px; height: 56px; border-radius: 16px; background: #EEF2FF; color: #4F46E5; font-size: 28px; margin-bottom: 12px; }
  .rpd-judul { font-size: 16px; font-weight: 600; color: #0F172A; }
  .rpd-isi { font-size: 13px; color: #475569; max-width: 46ch; margin: 6px auto 0; }
  .rpd-kode { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; margin-top: 12px; font-size: 12px; color: #475569; }
  .rpd-kode span { padding: 4px 10px; border-radius: 8px; background: #F1F5F9; }
  .rpd-menu { text-align: left; margin-top: 12px; }
  .rpd-menu a { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 4px 12px; padding: 9px 12px; border-radius: 8px; font-size: 13px; color: #334155; }
  .rpd-menu a:hover { background: #F8FAFC; }
  .rpd-menu b { display: inline-flex; align-items: center; gap: 4px; color: #4F46E5; white-space: nowrap; }
  @media (max-width: 575.98px) { .rpd-stepper em { display: none; } .rpd-layar .rpd-menu b { white-space: normal; } }
</style>

<div class="modal fade" id="rupPanduanModal" tabindex="-1" aria-labelledby="rupPanduanJudul" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: min(640px, 96vw)">
    <div class="modal-content radius-12">
      <div class="modal-header py-16 px-24">
        <div>
          <div class="rov-kartu__judul" id="rupPanduanJudul">Panduan upload roster</div>
          <p class="rov-kartu__sub">Dari file kosong sampai jadwal kerja berlaku.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body px-24 py-20">
        @php
          $langkah = [
              1 => ['Template', 'solar:file-download-bold', 'Download template Excel', 'Pilih perusahaan, site, dan bulan. Nama karyawan sudah terisi otomatis.'],
              2 => ['Isi', 'solar:pen-new-square-bold', 'Isi jadwal di Excel', 'Satu baris per karyawan, satu kotak per tanggal. Isi tiap kotak dengan salah satu kode ini:'],
              3 => ['Upload', 'solar:upload-bold', 'Upload file yang sudah diisi', 'Beri judul yang jelas. Kalau ada isian yang salah, sistem menyebutkan bagian mana yang harus diperbaiki.'],
              4 => ['Approval', 'solar:hourglass-bold', 'Tunggu disetujui', 'Pantau statusnya di tabel halaman ini.'],
              5 => ['Menu', 'solar:map-point-bold', 'Mau apa? Buka menu ini', ''],
          ];
        @endphp
        <ol class="rpd-stepper" role="tablist" aria-label="Langkah panduan">
          @foreach ($langkah as $no => [$pendek])
            <li role="presentation" @class(['is-kini' => $no === 1])>
              <button type="button" role="tab" id="rpdTab{{ $no }}" data-bs-toggle="tab" data-bs-target="#rpdLayar{{ $no }}"
                      aria-controls="rpdLayar{{ $no }}" aria-selected="{{ $no === 1 ? 'true' : 'false' }}" @class(['active' => $no === 1])>
                <span>{{ $no }}</span><em class="fst-normal">{{ $pendek }}</em>
              </button>
            </li>
          @endforeach
        </ol>

        <div class="tab-content rpd-layar">
          @foreach ($langkah as $no => [, $ikon, $judul, $isi])
            <div class="tab-pane fade {{ $no === 1 ? 'show active' : '' }}" id="rpdLayar{{ $no }}" role="tabpanel" aria-labelledby="rpdTab{{ $no }}">
              <span class="rpd-ikon"><iconify-icon icon="{{ $ikon }}"></iconify-icon></span>
              <div class="rpd-judul">{{ $judul }}</div>
              @if ($isi !== '')<p class="rpd-isi">{{ $isi }}</p>@endif

              @if ($no === 1)
                <button type="button" class="btn btn-sm btn-outline-primary-600 radius-8 mt-16" data-rpd-buka="rupTemplateModal">Download template</button>
              @elseif ($no === 2)
                <div class="rpd-kode">
                  @foreach (['D1–D13' => 'shift siang', 'N1–N7' => 'shift malam', 'OFF' => 'libur', 'CT' => 'cuti', 'S' => 'sakit', 'I' => 'izin', 'KG' => 'kegiatan di site'] as $kode => $arti)
                    <span><b>{{ $kode }}</b> {{ $arti }}</span>
                  @endforeach
                </div>
              @elseif ($no === 3)
                <button type="button" class="btn btn-sm btn-outline-primary-600 radius-8 mt-16" data-rpd-buka="rupUploadModal">Upload roster</button>
              @elseif ($no === 4)
                <p class="rpd-isi"><b>Menunggu approval</b>: belum berlaku.<br><b>Disetujui</b>: jadwal sudah berlaku.<br><b>Ditolak</b>: buka <b>Lihat</b>, perbaiki file, upload ulang.</p>
                <p class="rpd-isi">Salah upload? Selama belum disetujui, klik <b>Hapus</b> lalu upload lagi.</p>
              @else
                <div class="rpd-menu">
                  @foreach ([
                      ['Menyetujui atau menolak roster', 'Approval Roster', route('dms.master-roster.approval')],
                      ['Mengubah jadwal yang berlaku (khusus yang diberi akses)', 'Edit Roster', route('dms.master-roster.edit.index')],
                      ['Menyetujui permintaan ubah jadwal', 'Approval Pengajuan Edit Roster', route('dms.master-roster.pengajuan.index')],
                      ['Melihat yang belum upload & semua jadwal', 'Overview Roster', route('dms.master-roster.overview')],
                  ] as [$mau, $menu, $url])
                    <a href="{{ $url }}"><span>{{ $mau }}</span><b>{{ $menu }} <iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon></b></a>
                  @endforeach
                </div>
              @endif
            </div>
          @endforeach
        </div>
      </div>
      <div class="modal-footer justify-content-between px-24 py-12">
        <button type="button" class="btn btn-sm btn-outline-secondary radius-8 px-16 invisible" data-rpd-geser="-1">Kembali</button>
        <span class="text-xs text-secondary-light" data-rpd-posisi aria-live="polite">Langkah 1 dari 5</span>
        <button type="button" class="btn btn-sm btn-primary-600 radius-8 px-16" data-rpd-geser="1">Lanjut</button>
      </div>
    </div>
  </div>
</div>

<script>
// Menunggu DOMContentLoaded: bootstrap dimuat di akhir halaman.
document.addEventListener('DOMContentLoaded', function () {
    'use strict';
    var el = document.getElementById('rupPanduanModal');
    if (!el || typeof bootstrap === 'undefined') { return; }
    var modal = bootstrap.Modal.getOrCreateInstance(el);

    // Tombol langkah: tutup panduan dulu, baru buka modal tujuannya.
    el.querySelectorAll('[data-rpd-buka]').forEach(function (b) {
        b.addEventListener('click', function () {
            el.addEventListener('hidden.bs.modal', function () {
                bootstrap.Modal.getOrCreateInstance(document.getElementById(b.dataset.rpdBuka)).show();
            }, { once: true });
            modal.hide();
        });
    });

    // Stepper: tab Bootstrap + tombol Kembali / Lanjut.
    var tombol = el.querySelectorAll('[data-bs-toggle="tab"]');
    var mundur = el.querySelector('[data-rpd-geser="-1"]');
    var maju = el.querySelector('[data-rpd-geser="1"]');
    var kini = 0;
    function pindah(i) { bootstrap.Tab.getOrCreateInstance(tombol[i]).show(); }
    tombol.forEach(function (t, i) {
        t.addEventListener('show.bs.tab', function () {
            kini = i;
            tombol.forEach(function (x, j) {
                x.parentElement.classList.toggle('is-kini', j === i);
                x.parentElement.classList.toggle('is-lewat', j < i);
            });
            mundur.classList.toggle('invisible', i === 0);
            maju.textContent = i === tombol.length - 1 ? 'Selesai' : 'Lanjut';
            el.querySelector('[data-rpd-posisi]').textContent = 'Langkah ' + (i + 1) + ' dari ' + tombol.length;
        });
    });
    mundur.addEventListener('click', function () { if (kini > 0) { pindah(kini - 1); } });
    maju.addEventListener('click', function () { if (kini < tombol.length - 1) { pindah(kini + 1); } else { modal.hide(); } });
    // Dibuka lagi = mulai dari langkah 1.
    el.addEventListener('show.bs.modal', function () { pindah(0); });

    // Otomatis hanya pada kunjungan pertama, dan tidak menimpa modal lain.
    var KUNCI = 'dms.upload-roster.panduan';
    var otomatis = @json(! $gagalUpload && $tab !== 'safety' && ! session('success') && ! session('error'));
    try {
        if (otomatis && !localStorage.getItem(KUNCI)) {
            modal.show();
            localStorage.setItem(KUNCI, '1');
        }
    } catch (e) { /* penyimpanan diblokir browser: cukup lewat tombol Panduan */ }
});
</script>
