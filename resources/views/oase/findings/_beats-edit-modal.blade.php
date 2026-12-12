{{--
    Modal "Edit Laporan Hazard/Inspeksi" di panel BEATS index Findings & CAPA —
    field & dropdown-nya SENGAJA sama persis dengan form "Tambah Laporan"
    (lihat oase.findings._beats-add-form), cuma actionnya PUT ke
    oase.beats.update dan setiap field di-prefill dari data $beats yang sudah
    ada, supaya assessor bisa mengubah draft BEATS tanpa pindah halaman ke
    Findings & CAPA show.blade.php (yang field-nya lebih terbatas).
--}}
@php
    $typeLabel = $beats->report_type === 'hazard' ? 'Hazard' : 'Inspeksi';
@endphp
<div class="modal fade" id="editBeats{{ $beats->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Laporan {{ $typeLabel }} &middot; {{ $beats->report_code }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('oase.beats.update', $beats) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="beats-form-grid js-beats-edit-panel">
                        <label>Perusahaan &middot; otomatis
                            <input type="text" value="{{ $beats->company }}" readonly>
                        </label>
                        <label class="position-relative">PIC (SID)
                            <input type="text" class="js-oase-pic-identity-search" autocomplete="off"
                                placeholder="Cari nama/SID karyawan&hellip;" value="{{ $beats->pic_nama }}">
                            <input type="hidden" name="pic_sid" class="js-oase-pic-identity-value" value="{{ $beats->pic_sid }}">
                            <ul class="list-group js-oase-pic-identity-results position-absolute w-100 shadow-sm"
                                style="z-index: 1000; display: none; max-height: 220px; overflow-y: auto; top: 100%;"></ul>
                        </label>
                        <label>Tools Pengamatan
                            <select name="tools_pengamatan" class="js-oase-tools-pengamatan">
                                <option value="">&mdash; Pilih &mdash;</option>
                                @if($beats->tools_pengamatan)
                                <option value="{{ $beats->tools_pengamatan }}" selected>{{ $beats->tools_pengamatan }}</option>
                                @endif
                            </select>
                        </label>
                        <label>Site &middot; otomatis
                            <input type="text" value="{{ $beats->site }}" readonly>
                        </label>

                        <label>Lokasi
                            <select name="lokasi" class="js-oase-lokasi" data-site="{{ $beats->site }}">
                                <option value="">&mdash; Pilih &mdash;</option>
                                @if($beats->lokasi)
                                <option value="{{ $beats->lokasi }}" selected>{{ $beats->lokasi }}</option>
                                @endif
                            </select>
                        </label>
                        <label>Detail Lokasi
                            <select name="detail_lokasi" class="js-oase-detail-lokasi">
                                <option value="">&mdash; Pilih Lokasi dulu &mdash;</option>
                                @if($beats->detail_lokasi)
                                <option value="{{ $beats->detail_lokasi }}" selected>{{ $beats->detail_lokasi }}</option>
                                @endif
                            </select>
                        </label>
                        <label>Area PJA BC
                            <select name="area_pja_bc" class="js-oase-area-pja-bc" data-site="{{ $beats->site }}">
                                <option value="">&mdash; Pilih &mdash;</option>
                                @if($beats->area_pja_bc)
                                <option value="{{ $beats->area_pja_bc }}" selected>{{ $beats->area_pja_bc }}</option>
                                @endif
                            </select>
                        </label>
                        <label>Area PJA Mitra Kerja
                            <select name="area_pja_mitra" class="js-oase-area-pja-mitra" data-site="{{ $beats->site }}">
                                <option value="">&mdash; Pilih &mdash;</option>
                                @if($beats->area_pja_mitra)
                                <option value="{{ $beats->area_pja_mitra }}" selected>{{ $beats->area_pja_mitra }}</option>
                                @endif
                            </select>
                        </label>

                        <label class="position-relative">Pelapor BEATS (SID)
                            <input type="text" class="js-oase-pelapor-search" autocomplete="off"
                                placeholder="Cari SID/nama pelapor&hellip;" value="{{ $beats->sid_pelapor }}">
                            <input type="hidden" name="sid_pelapor" class="js-oase-pelapor-value" value="{{ $beats->sid_pelapor }}">
                            <ul class="list-group js-oase-pelapor-results position-absolute w-100 shadow-sm"
                                style="z-index: 1000; display: none; max-height: 220px; overflow-y: auto; top: 100%;"></ul>
                        </label>
                        <label>Ketidaksesuaian
                            <select name="ketidaksesuaian" class="js-oase-ketidaksesuaian">
                                <option value="">&mdash; Pilih &mdash;</option>
                                @if($beats->ketidaksesuaian)
                                <option value="{{ $beats->ketidaksesuaian }}" selected>{{ $beats->ketidaksesuaian }}</option>
                                @endif
                            </select>
                        </label>
                        <label>Sub Ketidaksesuaian
                            <select name="sub_ketidaksesuaian" class="js-oase-sub-ketidaksesuaian">
                                <option value="">&mdash; Pilih Ketidaksesuaian dulu &mdash;</option>
                                @if($beats->sub_ketidaksesuaian)
                                <option value="{{ $beats->sub_ketidaksesuaian }}" selected>{{ $beats->sub_ketidaksesuaian }}</option>
                                @endif
                            </select>
                        </label>
                        <label>Quick Action
                            <select name="quick_action" class="js-oase-quick-action">
                                <option value="">&mdash; Pilih &mdash;</option>
                                @if($beats->quick_action)
                                <option value="{{ $beats->quick_action }}" selected>{{ $beats->quick_action }}</option>
                                @endif
                            </select>
                        </label>

                        <label>Keterangan Lokasi
                            <textarea name="keterangan_lokasi" maxlength="2000">{{ $beats->keterangan_lokasi }}</textarea>
                        </label>
                        <label class="beats-wide">Deskripsi Temuan
                            <textarea name="deskripsi_temuan" required>{{ $beats->deskripsi_temuan }}</textarea>
                        </label>

                        <label>Unggah Foto (opsional, maks. 500 KB)
                            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
                            @if($beats->foto_path)
                            <span class="small text-muted d-block mt-1">File saat ini: {{ basename($beats->foto_path) }}</span>
                            @endif
                        </label>
                        <label class="beats-checkbox">
                            <input type="checkbox" name="is_observasi_area_kritis" value="1" @checked($beats->is_observasi_area_kritis)> Observasi Area Kritis?
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
