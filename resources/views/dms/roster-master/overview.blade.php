@extends('dms.layouts.app')

@section('title', 'Overview Roster')

@section('css')
{{-- Tombol "Lihat …" & panel collapse sama dengan tabel Scorecard Ringkasan Roster. --}}
<link rel="stylesheet" href="{{ asset('dms-assets/roster-compliance/roster-overview.css') }}?v=18">
@include('dms.roster-master._grid-css')
@include('dms.roster-master._ui-css')
@include('dms.roster-master._overview-css')
@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
  <div>
    <h6 class="fw-semibold mb-0">Overview Roster</h6>
    <p class="text-sm text-secondary-light mb-0 mt-4">Cakupan &amp; status roster kerja per perusahaan, per {{ now()->locale('id')->translatedFormat('d F Y') }}.</p>
  </div>
  <ul class="d-flex align-items-center gap-2">
    <li class="fw-medium">
      <a href="{{ route('dms.index') }}" class="d-flex align-items-center gap-1 hover-text-primary">
        <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>DMS
      </a>
    </li>
    <li>-</li>
    <li class="fw-medium">Master Roster</li>
    <li>-</li>
    <li class="fw-medium">Overview Roster</li>
  </ul>
</div>

{{-- Sub-menu Overview: Roster / People / Org chart / Time off. Tab selain Roster dimuat lewat AJAX saat dibuka. --}}
<nav class="ovt-tabs mb-24" role="tablist" aria-label="Sub-menu Overview Roster">
  <button type="button" class="ovt-tab is-aktif" role="tab" aria-selected="true" data-ovt-tab="roster"><iconify-icon icon="solar:calendar-mark-bold"></iconify-icon>Roster</button>
  <button type="button" class="ovt-tab" role="tab" aria-selected="false" data-ovt-tab="people" data-url="{{ route('dms.master-roster.overview.people') }}"><iconify-icon icon="solar:users-group-rounded-bold"></iconify-icon>People</button>
  <button type="button" class="ovt-tab" role="tab" aria-selected="false" data-ovt-tab="org" data-url="{{ route('dms.master-roster.overview.org') }}"><iconify-icon icon="solar:structure-bold"></iconify-icon>Org chart</button>
  <button type="button" class="ovt-tab" role="tab" aria-selected="false" data-ovt-tab="time-off" data-url="{{ route('dms.master-roster.overview.time-off') }}"><iconify-icon icon="solar:calendar-minimalistic-bold"></iconify-icon>Time off</button>
</nav>

<div data-ovt-panel="roster">
  @include('dms.roster-master._cakupan')
</div>

<div data-ovt-panel="people" hidden></div>
<div data-ovt-panel="org" hidden></div>
<div data-ovt-panel="time-off" hidden></div>
@endsection

@section('page-scripts')
@include('dms.roster-master._overview-js-daftar')
@include('dms.roster-master._overview-js-submenu')
@include('dms.roster-master._overview-js-cakupan')
@include('dms.roster-master._overview-js-kurang')
@include('dms.roster-master._overview-js-panel')
@endsection
