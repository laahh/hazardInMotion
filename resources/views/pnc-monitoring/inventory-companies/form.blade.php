@extends('pnc-monitoring.layouts.app')

@section('title', $mode === 'create' ? 'Tambah Perusahaan' : 'Edit Perusahaan')

@section('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
<style>
  .repeat-section .card-header { background-color: var(--bs-tertiary-bg, #F8F9FA); }
  .repeat-row-box {
    border: 1px solid var(--neutral-200, #E9EAEB);
    border-radius: 8px;
    padding: 10px 12px;
    margin-bottom: 8px;
    background-color: #fff;
  }
  .repeat-row-box:hover { border-color: var(--primary-200, #C2D6FE); }
  .repeat-empty-hint {
    border: 1px dashed var(--neutral-300, #D5D7DA);
    border-radius: 8px;
    padding: 14px;
    text-align: center;
  }
</style>
@endsection

@section('content')
<div class="card shadow-none border mb-24">
  <div class="card-header">
    <h6 class="mb-0">{{ $mode === 'create' ? 'Tambah Perusahaan' : 'Edit Perusahaan: '.$row->name }}</h6>
  </div>
  <div class="card-body">
    <form method="POST" action="{{ $mode === 'create' ? route('pnc-monitoring.inventory-companies.store') : route('pnc-monitoring.inventory-companies.update', $row) }}">
      @csrf
      @if ($mode === 'edit')
        @method('PUT')
      @endif
      <div class="row g-3">
        <div class="col-md-8">
          <label class="form-label" for="name">Nama *</label>
          @php $selectedName = old('name', $row->name); @endphp
          <select name="name" id="name" class="form-select js-select2-tags" data-placeholder="Cari atau ketik nama perusahaan baru..." required>
            <option value=""></option>
            @if (filled($selectedName) && ! $companyNames->contains($selectedName))
              <option value="{{ $selectedName }}" selected>{{ $selectedName }}</option>
            @endif
            @foreach ($companyNames as $n)
              <option value="{{ $n }}" @selected($selectedName === $n)>{{ $n }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label" for="type">Tipe</label>
          <input type="text" name="type" id="type" class="form-control" placeholder="Company / Rental / Contractor" value="{{ old('type', $row->type) }}">
        </div>
      </div>

      @php $companyTools = $row->relationLoaded('tools') ? $row->tools : collect(); @endphp
      <div class="card border shadow-none repeat-section mt-24">
        <div class="card-header d-flex align-items-center justify-content-between gap-2">
          <div class="d-flex align-items-center gap-2">
            <i class="ri-tools-line text-primary-600"></i>
            <div>
              <h6 class="mb-0">Alat yang Dimiliki &amp; PIC Wajib Inspeksi</h6>
              <p class="text-secondary-light text-xs mb-0">Jenis alat yang dipegang perusahaan ini, jumlah itemnya, dan siapa yang wajib melakukan inspeksi untuk jenis alat tersebut.</p>
            </div>
          </div>
          <button type="button" class="btn btn-outline-primary-600 btn-sm" data-repeat-add="tools">
            <i class="ri-add-line"></i> Tambah Baris
          </button>
        </div>
        <div class="card-body">
          <div id="rows-tools">
            @foreach ($companyTools as $item)
              <div class="row g-2 align-items-center repeat-row-box repeat-row">
                <div class="col-md-5">
                  <select name="tools[][tool_master_id]" class="form-select form-select-sm js-select2-tool" data-placeholder="Cari alat...">
                    <option value="">Pilih alat...</option>
                    @foreach ($toolMasters->groupBy(fn ($tm) => $tm->category?->name ?? 'Lainnya') as $categoryName => $group)
                      <optgroup label="{{ $categoryName }}">
                        @foreach ($group as $tm)
                          <option value="{{ $tm->tool_master_id }}" @selected($item->tool_master_id === $tm->tool_master_id)>{{ $tm->standard_name }}</option>
                        @endforeach
                      </optgroup>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-2">
                  <input type="number" min="1" name="tools[][quantity]" class="form-control form-control-sm" placeholder="Jumlah" value="{{ $item->quantity }}">
                </div>
                <div class="col-md-4">
                  <select name="tools[][inspector_pengguna_id]" class="form-select form-select-sm js-select2-tool" data-placeholder="Cari PIC wajib inspeksi...">
                    <option value="">Pilih PIC...</option>
                    @foreach ($inspeksiPengguna as $p)
                      <option value="{{ $p->id }}" @selected($item->inspector_pengguna_id === $p->id)>{{ $p->displayLabel() }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-auto">
                  <button type="button" class="btn btn-outline-danger-600 btn-icon btn-sm" data-repeat-remove title="Hapus baris">
                    <i class="ri-delete-bin-6-line"></i>
                  </button>
                </div>
              </div>
            @endforeach
          </div>
          <p class="repeat-empty-hint text-secondary-light text-sm mb-0" data-empty-for="tools" @style(['display: none' => $companyTools->isNotEmpty()])>
            Belum ada alat — klik "Tambah Baris" untuk menambahkan.
          </p>
        </div>
        <template id="tpl-tools">
          <div class="row g-2 align-items-center repeat-row-box repeat-row">
            <div class="col-md-5">
              <select name="tools[][tool_master_id]" class="form-select form-select-sm js-select2-tool" data-placeholder="Cari alat...">
                <option value="">Pilih alat...</option>
                @foreach ($toolMasters->groupBy(fn ($tm) => $tm->category?->name ?? 'Lainnya') as $categoryName => $group)
                  <optgroup label="{{ $categoryName }}">
                    @foreach ($group as $tm)
                      <option value="{{ $tm->tool_master_id }}">{{ $tm->standard_name }}</option>
                    @endforeach
                  </optgroup>
                @endforeach
              </select>
            </div>
            <div class="col-md-2">
              <input type="number" min="1" name="tools[][quantity]" class="form-control form-control-sm" placeholder="Jumlah" value="1">
            </div>
            <div class="col-md-4">
              <select name="tools[][inspector_pengguna_id]" class="form-select form-select-sm js-select2-tool" data-placeholder="Cari PIC wajib inspeksi...">
                <option value="">Pilih PIC...</option>
                @foreach ($inspeksiPengguna as $p)
                  <option value="{{ $p->id }}">{{ $p->displayLabel() }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-auto">
              <button type="button" class="btn btn-outline-danger-600 btn-icon btn-sm" data-repeat-remove title="Hapus baris">
                <i class="ri-delete-bin-6-line"></i>
              </button>
            </div>
          </div>
        </template>
      </div>

      <div class="mt-24 d-flex gap-2">
        <button type="submit" class="btn btn-primary-600">Simpan</button>
        <a href="{{ route('pnc-monitoring.inventory-companies.index') }}" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
(() => {
  function refreshEmptyHint(key) {
    const container = document.getElementById('rows-' + key);
    const hint = document.querySelector('[data-empty-for="' + key + '"]');
    if (container && hint) {
      hint.style.display = container.children.length === 0 ? '' : 'none';
    }
  }

  function initSelect2(scope) {
    if (typeof window.jQuery === 'undefined' || typeof window.jQuery.fn.select2 === 'undefined') {
      setTimeout(() => initSelect2(scope), 100);
      return;
    }
    const $ = window.jQuery;
    $(scope).find('.js-select2-tags').each(function () {
      if ($(this).hasClass('select2-hidden-accessible')) return;
      $(this).select2({
        theme: 'bootstrap-5',
        width: '100%',
        tags: true,
        allowClear: true,
        placeholder: $(this).data('placeholder') || '',
        language: { noResults: function () { return 'Tidak ada hasil — tekan Enter untuk memakai nama ini.'; } },
      });
    });
    $(scope).find('.js-select2-tool').each(function () {
      if ($(this).hasClass('select2-hidden-accessible')) return;
      $(this).select2({
        theme: 'bootstrap-5',
        width: '100%',
        allowClear: true,
        placeholder: $(this).data('placeholder') || '',
        language: { noResults: function () { return 'Tidak ada alat ditemukan'; } },
      });
    });
  }

  document.addEventListener('DOMContentLoaded', () => initSelect2(document));

  document.addEventListener('click', (e) => {
    const addBtn = e.target.closest('[data-repeat-add]');
    if (addBtn) {
      const key = addBtn.getAttribute('data-repeat-add');
      const tpl = document.getElementById('tpl-' + key);
      const container = document.getElementById('rows-' + key);
      if (tpl && container) {
        const clone = tpl.content.cloneNode(true);
        container.appendChild(clone);
        refreshEmptyHint(key);
        initSelect2(container.lastElementChild);
      }
      return;
    }
    const removeBtn = e.target.closest('[data-repeat-remove]');
    if (removeBtn) {
      const container = removeBtn.closest('[id^="rows-"]');
      removeBtn.closest('.repeat-row')?.remove();
      if (container) {
        refreshEmptyHint(container.id.replace('rows-', ''));
      }
    }
  });
})();
</script>
@endsection
