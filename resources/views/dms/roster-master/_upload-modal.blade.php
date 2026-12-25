{{-- Modal Download template & Upload roster di halaman Upload Roster. --}}
<div class="modal fade" id="rupTemplateModal" tabindex="-1" aria-labelledby="rupTemplateModalJudul" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: min(720px, 96vw)">
    <div class="modal-content radius-12">
      <div class="modal-header py-16 px-24">
        <div>
          <div class="rov-kartu__judul" id="rupTemplateModalJudul">Download template</div>
          <p class="rov-kartu__sub" data-rup-sub="perusahaan" @if ($tab !== 'perusahaan') hidden @endif>Pilih perusahaan → SID, nama, jabatan &amp; site karyawan aktif langsung terisi.</p>
          <p class="rov-kartu__sub" data-rup-sub="safety" @if ($tab !== 'safety') hidden @endif>Personil Safety Operations terisi otomatis di sheet Roster; lokasi tugas &amp; yang dicek per tanggal (boleh beberapa, dipisah koma).</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body p-0">
    <div class="rup-tabs" role="tablist" aria-label="Jenis template">
      <button type="button" class="rup-tab" role="tab" id="rupTabPerusahaan" aria-controls="rupPanelPerusahaan" aria-selected="{{ $tab === 'perusahaan' ? 'true' : 'false' }}" data-rup-tab="perusahaan">
        <iconify-icon icon="solar:buildings-2-bold"></iconify-icon>Per perusahaan
      </button>
      <button type="button" class="rup-tab" role="tab" id="rupTabSafety" aria-controls="rupPanelSafety" aria-selected="{{ $tab === 'safety' ? 'true' : 'false' }}" data-rup-tab="safety">
        <iconify-icon icon="solar:shield-user-bold"></iconify-icon>Tim Safety
      </button>
    </div>
    <div class="rup-isi" role="tabpanel" id="rupPanelPerusahaan" aria-labelledby="rupTabPerusahaan" data-rup-panel="perusahaan" @if ($tab !== 'perusahaan') hidden @endif>
      <form action="{{ route('dms.master-roster.template', absolute: false) }}" method="GET" id="rmTemplate">
        <div class="mb-16">
          @if ($perusahaan === null)
            <label for="rmPt" class="rup-label">Perusahaan</label>
            <select id="rmPt" name="perusahaan" class="form-select" disabled>
              <option>Daftar perusahaan belum tersedia</option>
            </select>
            <span class="rup-bantu text-danger-600">
              Daftar perusahaan gagal diambil dari bep_vw_safety_karyawan_aktif{{ $perusahaanGalat ? ': '.\Illuminate\Support\Str::limit($perusahaanGalat, 160) : '.' }}
              <a href="{{ route('dms.master-roster.upload', ['segarkan_pt' => 1]) }}" class="fw-semibold text-primary-600 ms-4">Coba ambil lagi</a>
            </span>
            <span class="rup-bantu">Template tanpa perusahaan tetap bisa didownload.</span>
          @else
            <div class="rup-baris">
              <div>
                <label for="rmPt" class="rup-label">Perusahaan</label>
                <select id="rmPt" name="perusahaan" class="form-select">
                  <option value="">— Tanpa perusahaan (template kosong + contoh) —</option>
                  @foreach ($perusahaan as $p)
                    <option value="{{ $p['nama'] }}" data-site='@json($p['site'] ?? [])'>{{ $p['nama'] }} ({{ number_format($p['jumlah'], 0, ',', '.') }} karyawan)</option>
                  @endforeach
                </select>
              </div>
              <div>
                <label for="rmSite" class="rup-label">Site</label>
                <select id="rmSite" name="site" class="form-select" disabled>
                  <option value="">Semua site</option>
                </select>
              </div>
            </div>
          @endif
        </div>

        <div class="rup-bulan">
          <div>
            <label for="rmDari" class="rup-label">Dari bulan</label>
            <input type="month" id="rmDari" name="dari" value="{{ $bulanTemplate }}" class="form-control" required>
          </div>
          <div>
            <label for="rmSampai" class="rup-label">Sampai bulan</label>
            <input type="month" id="rmSampai" name="sampai" value="{{ $bulanTemplate }}" class="form-control" required>
          </div>
        </div>
        <div class="rup-cepat">
          <span>Cepat:</span>
          @foreach ([$tahunTemplate - 1, $tahunTemplate] as $th)
            <a href="{{ route('dms.master-roster.template', ['dari' => $th.'-01', 'sampai' => $th.'-12']) }}" data-rm-cepat>Setahun {{ $th }}</a>
          @endforeach
          <span>· maks {{ \App\Services\Dms\Roster\DmsRosterMasterService::MAKS_BULAN }} bulan per file</span>
        </div>
        <span class="rup-bantu text-danger-600" data-rm-galat hidden></span>

        <div class="rup-aksi">
          <div class="rup-kode" aria-label="Kode roster yang diisi per tanggal">
            <span>Kode per tanggal</span>
            @foreach (['D1–D13', 'N1–N7', 'OFF', 'CT', 'S', 'I'] as $kode)<b>{{ $kode }}</b>@endforeach
            <b title="Kegiatan on-site seperti training atau meeting site">KG</b>
            <span>KG = kegiatan on-site (training, meeting site)</span>
          </div>
          <button type="submit" class="btn btn-outline-primary-600 radius-8 d-inline-flex align-items-center gap-2">
            <iconify-icon icon="solar:file-download-bold"></iconify-icon>Download template
          </button>
        </div>
      </form>
    </div>

    {{-- Tab Tim Safety: personil dari file JSON personil OHS (config dms_roster.tim_safety). --}}
    <div class="rup-isi" role="tabpanel" id="rupPanelSafety" aria-labelledby="rupTabSafety" data-rup-panel="safety" @if ($tab !== 'safety') hidden @endif>
      <form action="{{ route('dms.master-roster.template-safety', absolute: false) }}" method="GET" id="rmTemplateSafety">
        @if ($timSafetySite === null)
          <span class="rup-bantu text-danger-600 mt-0">Personil Tim Safety belum bisa dibaca: {{ $timSafetyGalat }}</span>
        @else
          <div class="mb-16">
            <label for="rmSafetySite" class="rup-label">Site</label>
            <select id="rmSafetySite" name="site" class="form-select">
              <option value="">Semua site ({{ number_format(array_sum($timSafetySite), 0, ',', '.') }} personil)</option>
              @foreach ($timSafetySite as $nama => $jumlah)
                <option value="{{ $nama }}">{{ $nama }} ({{ number_format($jumlah, 0, ',', '.') }})</option>
              @endforeach
            </select>
            <div class="rup-site" aria-label="Personil per site">
              @foreach ($timSafetySite as $nama => $jumlah)
                <span>{{ $nama }} · {{ $jumlah }}</span>
              @endforeach
            </div>
          </div>

          <div class="rup-bulan">
            <div>
              <label for="rmSafetyDari" class="rup-label">Dari bulan</label>
              <input type="month" id="rmSafetyDari" name="dari" value="{{ $bulanTemplate }}" class="form-control" required>
            </div>
            <div>
              <label for="rmSafetySampai" class="rup-label">Sampai bulan</label>
              <input type="month" id="rmSafetySampai" name="sampai" value="{{ $bulanTemplate }}" class="form-control" required>
            </div>
          </div>
          <span class="rup-bantu text-danger-600" data-rm-galat hidden></span>

          <div class="rup-format" aria-label="Contoh isi Excel Tim Safety">
            <table>
              <thead><tr><th>Isi</th><th>01</th><th>02</th><th>03</th></tr></thead>
              <tbody>
                <tr><td class="rup-format__isi">Shift</td><td>D1</td><td>D2</td><td>OFF</td></tr>
                <tr><td class="rup-format__isi">Lokasi</td><td>Disposal, BMO 1</td><td>Jalan hauling</td><td></td></tr>
                <tr><td class="rup-format__isi">Yang dicek</td><td>Pemeriksaan APD, Housekeeping</td><td>Rambu &amp; tanggul</td><td></td></tr>
              </tbody>
            </table>
          </div>

          <div class="rup-aksi">
            <span class="text-xs text-secondary-light">
              @if (\App\Services\Dms\Roster\DmsRosterTimSafetyTemplate::adaMakro())
                File <b>.xlsm</b>: pilih beberapa lokasi dari dropdown di sel yang sama → otomatis jadi <b>Disposal, BMO 1</b>. Saat dibuka klik <i>Enable Content</i>; bila diblokir: klik kanan file → Properties → <i>Unblock</i>.
              @else
                Beberapa lokasi sehari: ketik di sel yang sama dipisah koma, mis. <b>Disposal, BMO 1</b>.
              @endif
            </span>
            <button type="submit" class="btn btn-outline-primary-600 radius-8 d-inline-flex align-items-center gap-2">
              <iconify-icon icon="solar:file-download-bold"></iconify-icon>Download template Tim Safety
            </button>
          </div>
        @endif
      </form>
    </div>
        </div>
    </div>
  </div>
</div>

<div class="modal fade" id="rupUploadModal" tabindex="-1" aria-labelledby="rupUploadModalJudul" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: min(720px, 96vw)">
    <div class="modal-content radius-12">
      <div class="modal-header py-16 px-24">
        <div>
          <div class="rov-kartu__judul" id="rupUploadModalJudul">Upload roster</div>
          <p class="rov-kartu__sub">Satu baris per karyawan, satu kolom per tanggal. Setelah upload, roster menunggu approval.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body p-0">
    <div class="rup-isi">
      @if ($gagalUpload)
        @include('dms.roster-master._alert')
      @endif
      <form action="{{ route('dms.master-roster.store', absolute: false) }}" method="POST" enctype="multipart/form-data" id="rmUpload">
        @csrf
        <div class="mb-16">
          <label for="rmJudul" class="rup-label">Judul roster <span class="text-danger-600">*</span></label>
          <input type="text" id="rmJudul" name="judul" value="{{ old('judul') }}" class="form-control" maxlength="150" required
                 placeholder="mis. Roster PAMA BMO 2 — November 2026">
        </div>
        <div class="mb-16">
          <span class="rup-label">File Excel <span class="text-danger-600">*</span></span>
          <div class="rup-drop" data-rup-drop>
            <input type="file" id="rmFile" name="file" accept=".xlsx,.xlsm,.xls" required aria-label="File Excel roster">
            <iconify-icon icon="solar:file-text-bold-duotone" class="rup-drop__ikon"></iconify-icon>
            <div class="rup-drop__judul" data-rup-nama>Klik atau seret file Excel ke sini</div>
            <div class="rup-drop__sub" data-rup-info>.xlsx / .xlsm / .xls · maks 10 MB · maks 1 tahun (366 hari) per file</div>
          </div>
        </div>
        <div>
          <label for="rmCatatan" class="rup-label">Catatan untuk approver <span class="fw-normal text-secondary-light">(opsional)</span></label>
          <textarea id="rmCatatan" name="catatan" rows="2" class="form-control" maxlength="1000"
                    placeholder="mis. roster site BMO 2 untuk November">{{ old('catatan') }}</textarea>
        </div>
        <div class="rup-aksi">
          <span class="text-xs text-secondary-light">Di-approve oleh user yang di-assign ke perusahaan ini.</span>
          <button type="submit" class="btn btn-primary-600 radius-8 d-inline-flex align-items-center gap-2" data-rup-kirim>
            <iconify-icon icon="solar:upload-bold"></iconify-icon><span>Upload roster</span>
          </button>
        </div>
      </form>
    </div>
        </div>
    </div>
  </div>
</div>
