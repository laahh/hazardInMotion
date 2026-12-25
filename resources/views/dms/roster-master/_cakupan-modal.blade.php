{{-- Modal cakupan per site & detail karyawan. --}}
{{-- Modal "Cakupan per site": dirakit di browser dari data-site tiap baris tabel di atas. --}}
<div class="modal fade" id="roSiteModal" tabindex="-1" aria-labelledby="roSiteModalJudul" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: min(1100px, 96vw)">
    <div class="modal-content radius-12">
      <div class="modal-header py-16 px-24">
        <div>
          <h6 class="modal-title fw-semibold mb-0" id="roSiteModalJudul">Cakupan roster per site</h6>
          <div class="text-secondary-light text-sm mt-4" data-site-konteks></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body px-24 py-16" data-site-isi></div>
    </div>
  </div>
</div>

{{-- Modal detail "Kurang": isinya dimuat dari RosterMasterController::overviewKurang. --}}
<div class="modal fade" id="roCakModal" tabindex="-1" aria-labelledby="roCakModalJudul" aria-hidden="true"
     data-url="{{ route('dms.master-roster.overview.kurang', absolute: false) }}">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: min(1400px, 96vw)">
    <div class="modal-content radius-12">
      <div class="modal-header py-16 px-24">
        <h6 class="modal-title fw-semibold mb-0" id="roCakModalJudul">Karyawan aktif vs roster</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body px-24 py-16" data-cak-modal-isi>
        <div class="ro-memuat">Memuat…</div>
      </div>
    </div>
  </div>
</div>
