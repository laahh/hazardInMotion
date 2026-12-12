{{--
    Form "Tambah Laporan Hazard/Inspeksi" di panel BEATS index Findings & CAPA.
    Desain grid & urutan field mengikuti prototipe resmi OASe (public/theme-viho/index.html,
    fungsi addBeats()/.beats-grid) — Perusahaan/Site otomatis dari finding; PIC & Pelapor
    dibuat dapat dicari dari data karyawan (pengembangan di luar prototipe, atas permintaan
    eksplisit), sisanya diisi pelapor saat menambah draft.

    Pelapor BEATS (SID) sengaja dipisah dari identitas user login aplikasi ini —
    konsep auto-input ke BEATS (lihat OaseBeatsController::resolvePelapor()) perlu
    SID pelapor yang sesungguhnya untuk resolve kredensial login BEATS-nya,
    yang bisa jadi berbeda orang dari yang sedang login ke aplikasi ini.
--}}
@php
    $typeLabel = $type === 'hazard' ? 'Hazard' : 'Inspeksi';
    $panelId = 'add' . ucfirst($type) . $finding->id;
@endphp
<div class="collapse mt-3" id="{{ $panelId }}">
    <div class="beats-form-card">
        <div class="beats-form-head">
            <strong>Tambah Laporan {{ $typeLabel }}</strong>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#{{ $panelId }}">&times;</button>
        </div>
        <form method="POST" action="{{ route('oase.beats.store', $finding) }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="report_type" value="{{ $type }}">

            <div class="beats-form-grid">
                <label>Perusahaan &middot; otomatis
                    <input type="text" value="{{ $finding->company }}" readonly>
                </label>
                <label class="position-relative">PIC (SID)
                    <input type="text" class="js-oase-pic-identity-search" autocomplete="off"
                        placeholder="Cari nama/SID karyawan&hellip;"
                        value="{{ $finding->owner ?: $finding->assessor_name }}">
                    <input type="hidden" name="pic_sid" class="js-oase-pic-identity-value">
                    <ul class="list-group js-oase-pic-identity-results position-absolute w-100 shadow-sm"
                        style="z-index: 1000; display: none; max-height: 220px; overflow-y: auto; top: 100%;"></ul>
                </label>
                <label>Tools Pengamatan
                    <select name="tools_pengamatan" class="js-oase-tools-pengamatan">
                        <option value="">&mdash; Pilih &mdash;</option>
                    </select>
                </label>
                <label>Site &middot; otomatis
                    <input type="text" value="{{ $finding->site }}" readonly>
                </label>

                <label>Lokasi
                    <select name="lokasi" class="js-oase-lokasi" data-site="{{ $finding->site }}">
                        <option value="">&mdash; Pilih &mdash;</option>
                    </select>
                </label>
                <label>Detail Lokasi
                    <select name="detail_lokasi" class="js-oase-detail-lokasi" disabled>
                        <option value="">&mdash; Pilih Lokasi dulu &mdash;</option>
                    </select>
                </label>
                <label>Area PJA BC
                    <select name="area_pja_bc" class="js-oase-area-pja-bc" data-site="{{ $finding->site }}">
                        <option value="">&mdash; Pilih &mdash;</option>
                    </select>
                </label>
                <label>Area PJA Mitra Kerja
                    <select name="area_pja_mitra" class="js-oase-area-pja-mitra" data-site="{{ $finding->site }}">
                        <option value="">&mdash; Pilih &mdash;</option>
                    </select>
                </label>

                <label class="position-relative">Pelapor BEATS (SID)
                    {{--
                        Default-nya SID user yang sedang login (dicocokkan by
                        nama, lihat OaseFindingController::byEvent()) —
                        assessor yang sama dengan pelapor tidak perlu cari
                        manual lagi; tetap bisa diganti lewat pencarian kalau
                        pelapor sebenarnya orang lain.
                    --}}
                    <input type="text" class="js-oase-pelapor-search" autocomplete="off"
                        placeholder="Cari SID/nama pelapor&hellip;" value="{{ $defaultPelapor['label'] ?? '' }}">
                    <input type="hidden" name="sid_pelapor" class="js-oase-pelapor-value" value="{{ $defaultPelapor['value'] ?? '' }}">
                    <ul class="list-group js-oase-pelapor-results position-absolute w-100 shadow-sm"
                        style="z-index: 1000; display: none; max-height: 220px; overflow-y: auto; top: 100%;"></ul>
                </label>
                <label>Ketidaksesuaian
                    <select name="ketidaksesuaian" class="js-oase-ketidaksesuaian">
                        <option value="">&mdash; Pilih &mdash;</option>
                    </select>
                </label>
                <label>Sub Ketidaksesuaian
                    <select name="sub_ketidaksesuaian" class="js-oase-sub-ketidaksesuaian" disabled>
                        <option value="">&mdash; Pilih Ketidaksesuaian dulu &mdash;</option>
                    </select>
                </label>
                <label>Quick Action
                    <select name="quick_action" class="js-oase-quick-action">
                        <option value="">&mdash; Pilih &mdash;</option>
                    </select>
                </label>

                <label>Keterangan Lokasi
                    <textarea name="keterangan_lokasi" maxlength="2000"></textarea>
                </label>
                <label class="beats-wide">Deskripsi Temuan
                    <textarea name="deskripsi_temuan" required>{{ $finding->description }}</textarea>
                </label>

                <label>Unggah Foto (opsional, maks. 500 KB)
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
                </label>
                <label class="beats-checkbox">
                    <input type="checkbox" name="is_observasi_area_kritis" value="1"> Observasi Area Kritis?
                </label>
            </div>

            <div class="beats-form-foot">
                <span class="small text-muted">Draft lokal &middot; belum dilaporkan</span>
                <button type="submit" class="btn btn-sm btn-warning">Save Draft</button>
            </div>
        </form>
    </div>
</div>
