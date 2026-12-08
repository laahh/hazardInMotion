{{--
    Form "Tambah Laporan Hazard/Inspeksi" di panel BEATS index Findings & CAPA.
    Field & alur mengikuti laporan hazard ISC (app/Actions/Isc/IscHazardReportStoreAction.php,
    resources/views/isc/maps/index.blade.php) — Perusahaan/PIC/Site/Pelapor otomatis
    dari finding & user login, sisanya diisi pelapor saat menambah draft.
--}}
@php
    $typeLabel = $type === 'hazard' ? 'Hazard' : 'Inspeksi';
    $panelId = 'add' . ucfirst($type) . $finding->id;
@endphp
<div class="collapse mt-3" id="{{ $panelId }}">
    <div class="border rounded-3 p-3 bg-white">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <strong>Tambah Laporan {{ $typeLabel }}</strong>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#{{ $panelId }}">&times;</button>
        </div>
        <form method="POST" action="{{ route('oase.beats.store', $finding) }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="report_type" value="{{ $type }}">

            <div class="row g-2 mb-2">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Perusahaan &middot; otomatis</label>
                    <input type="text" class="form-control form-control-sm bg-light" value="{{ $finding->company }}" disabled>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">PIC &middot; otomatis</label>
                    <input type="text" class="form-control form-control-sm bg-light" value="{{ $finding->owner ?: $finding->assessor_name }}" disabled>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Tools Pengamatan</label>
                    <select name="tools_pengamatan" class="form-select form-select-sm">
                        <option value="">&mdash; Pilih &mdash;</option>
                        <option value="Post Event - BeSigma">Post Event - BeSigma</option>
                        <option value="Real Time">Real Time</option>
                        <option value="Pengawasan Langsung">Pengawasan Langsung</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Site &middot; otomatis</label>
                    <input type="text" class="form-control form-control-sm bg-light" value="{{ $finding->site }}" disabled>
                </div>
            </div>

            <div class="row g-2 mb-2">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Lokasi</label>
                    <input type="text" name="lokasi" class="form-control form-control-sm" maxlength="255">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Detail Lokasi</label>
                    <input type="text" name="detail_lokasi" class="form-control form-control-sm" maxlength="255">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Area PJA BC</label>
                    <input type="text" name="area_pja_bc" class="form-control form-control-sm" maxlength="255">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Area PJA Mitra Kerja</label>
                    <input type="text" name="area_pja_mitra" class="form-control form-control-sm" maxlength="255">
                </div>
            </div>

            <div class="row g-2 mb-2">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Pelapor &middot; otomatis</label>
                    <input type="text" class="form-control form-control-sm bg-light" value="{{ auth()->user()->id }} &middot; {{ ucfirst(auth()->user()->role ?? 'User') }} &middot; {{ auth()->user()->name }}" disabled>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Ketidaksesuaian</label>
                    <input type="text" name="ketidaksesuaian" class="form-control form-control-sm" maxlength="255">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Sub Ketidaksesuaian</label>
                    <input type="text" name="sub_ketidaksesuaian" class="form-control form-control-sm" maxlength="255">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Quick Action</label>
                    <select name="quick_action" class="form-select form-select-sm">
                        <option value="">&mdash; Pilih &mdash;</option>
                        <option value="Atur kecepatan dan jarak">Atur kecepatan dan jarak</option>
                        <option value="Coaching">Coaching</option>
                        <option value="Fatigue Test">Fatigue Test</option>
                        <option value="Komunikasi 2 arah">Komunikasi 2 arah</option>
                        <option value="Parkir Fatigue">Parkir Fatigue</option>
                        <option value="Pekerjaan dilanjutkan setelah perbaikan langsung.">Pekerjaan dilanjutkan setelah perbaikan langsung.</option>
                        <option value="STOP Pekerjaan">STOP Pekerjaan</option>
                        <option value="STOP pekerjaan sampai temuan diperbaiki">STOP pekerjaan sampai temuan diperbaiki</option>
                        <option value="Tidak diperlukan intervensi">Tidak diperlukan intervensi</option>
                    </select>
                </div>
            </div>

            <div class="row g-2 mb-2">
                <div class="col-md-6">
                    <label class="form-label small mb-1">Keterangan Lokasi</label>
                    <textarea name="keterangan_lokasi" class="form-control form-control-sm" rows="2" maxlength="2000"></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label small mb-1">Deskripsi Temuan</label>
                    <textarea name="deskripsi_temuan" class="form-control form-control-sm" rows="2">{{ $finding->description }}</textarea>
                </div>
            </div>

            <div class="row g-2 align-items-end mb-2">
                <div class="col-md-6">
                    <label class="form-label small mb-1">Unggah Foto (opsional, maks. 500 KB)</label>
                    <input type="file" name="foto" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="col-md-6 form-check">
                    <input type="checkbox" name="is_observasi_area_kritis" value="1" class="form-check-input" id="critical-area-{{ $panelId }}">
                    <label class="form-check-label small" for="critical-area-{{ $panelId }}">Observasi Area Kritis?</label>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                <span class="small text-muted">Draft lokal &middot; belum dilaporkan</span>
                <button type="submit" class="btn btn-sm btn-warning">Save Draft</button>
            </div>
        </form>
    </div>
</div>
