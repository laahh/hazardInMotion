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
                <div class="col-md-3 position-relative">
                    <label class="form-label small mb-1">PIC</label>
                    <input type="text" class="form-control form-control-sm js-oase-pic-search" autocomplete="off"
                        placeholder="Cari nama/SID karyawan&hellip;"
                        value="{{ $finding->owner ?: $finding->assessor_name }}">
                    <input type="hidden" name="pic" class="js-oase-pic-value" value="{{ $finding->owner ?: $finding->assessor_name }}">
                    <ul class="list-group js-oase-pic-results position-absolute w-100 shadow-sm"
                        style="z-index: 1000; display: none; max-height: 220px; overflow-y: auto;"></ul>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Tools Pengamatan</label>
                    <select name="tools_pengamatan" class="form-select form-select-sm js-oase-tools-pengamatan">
                        <option value="">&mdash; Pilih &mdash;</option>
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
                    <select name="lokasi" class="form-select form-select-sm js-oase-lokasi" data-site="{{ $finding->site }}">
                        <option value="">&mdash; Pilih &mdash;</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Detail Lokasi</label>
                    <select name="detail_lokasi" class="form-select form-select-sm js-oase-detail-lokasi" disabled>
                        <option value="">&mdash; Pilih Lokasi dulu &mdash;</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Area PJA BC</label>
                    <select name="area_pja_bc" class="form-select form-select-sm js-oase-area-pja-bc" data-site="{{ $finding->site }}">
                        <option value="">&mdash; Pilih &mdash;</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Area PJA Mitra Kerja</label>
                    <select name="area_pja_mitra" class="form-select form-select-sm js-oase-area-pja-mitra" data-site="{{ $finding->site }}">
                        <option value="">&mdash; Pilih &mdash;</option>
                    </select>
                </div>
            </div>

            <div class="row g-2 mb-2">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Pelapor &middot; otomatis</label>
                    <input type="text" class="form-control form-control-sm bg-light" value="{{ auth()->user()->id }} &middot; {{ ucfirst(auth()->user()->role ?? 'User') }} &middot; {{ auth()->user()->name }}" disabled>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Ketidaksesuaian</label>
                    <select name="ketidaksesuaian" class="form-select form-select-sm js-oase-ketidaksesuaian">
                        <option value="">&mdash; Pilih &mdash;</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Sub Ketidaksesuaian</label>
                    <select name="sub_ketidaksesuaian" class="form-select form-select-sm js-oase-sub-ketidaksesuaian" disabled>
                        <option value="">&mdash; Pilih Ketidaksesuaian dulu &mdash;</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Quick Action</label>
                    <select name="quick_action" class="form-select form-select-sm js-oase-quick-action">
                        <option value="">&mdash; Pilih &mdash;</option>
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
