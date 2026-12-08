@extends('layouts.masterHando')

@section('title', 'OASe Overview')
@section('content')
<x-hando-page-title title="OASe · Mini CA" pagetitle="Overview" />

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small">Total Event (scope saya)</div>
                <div class="fs-3 fw-bold">{{ $totalEvents }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small">Total Finding</div>
                <div class="fs-3 fw-bold">{{ $totalFindings }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small">Critical Finding Belum Closed</div>
                <div class="fs-3 fw-bold text-danger">{{ $criticalOpen }}</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Plan vs Actual per Week</h6>
                <canvas id="planVsActualChart" height="110"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Risk Exposure</h6>
                <canvas id="riskExposureChart" height="110"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="fw-bold mb-3">CAPA per Site</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light">
                            <tr><th>Site</th><th>Open</th><th>In Progress</th><th>Closed</th></tr>
                        </thead>
                        <tbody>
                            @forelse($capaPerSite as $site => $row)
                            <tr>
                                <td>{{ $site }}</td>
                                <td>{{ $row['open'] }}</td>
                                <td>{{ $row['in_progress'] }}</td>
                                <td>{{ $row['closed'] }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="text-center text-muted">Belum ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Distribusi Klasifikasi</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light">
                            <tr><th>Klasifikasi</th><th>Jumlah</th></tr>
                        </thead>
                        <tbody>
                            @forelse($classificationDistribution as $criteria => $count)
                            <tr>
                                <td>{{ $criteria ?: '(tanpa klasifikasi)' }}</td>
                                <td>{{ $count }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="2" class="text-center text-muted">Belum ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
@php
    // @json() Blade meledak kalau ada koma mentah di dalam ekspresinya (lihat
    // Illuminate\View\Compilers\Concerns\CompilesJson::compileJson, yang
    // explode(',') tanpa sadar nesting) — jadi warna dihitung dulu di sini,
    // bukan lewat match() langsung di dalam @json().
    $riskColorMap = ['Red' => '#dc3545', 'Yellow' => '#f4a313', 'Blue' => '#24695c'];
    $riskColors = $riskExposure->keys()->map(fn ($risk) => $riskColorMap[$risk] ?? '#51bb25');
@endphp
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script>
    new Chart(document.getElementById('planVsActualChart'), {
        type: 'bar',
        data: {
            labels: @json($planVsActual->pluck('week')->map(fn($w) => 'W' . $w)),
            datasets: [
                { label: 'Plan', data: @json($planVsActual->pluck('plan')), backgroundColor: '#c6c9ca' },
                { label: 'Actual', data: @json($planVsActual->pluck('actual')), backgroundColor: '#f4a313' },
            ],
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
    });

    new Chart(document.getElementById('riskExposureChart'), {
        type: 'doughnut',
        data: {
            labels: @json($riskExposure->keys()),
            datasets: [{
                data: @json($riskExposure->values()),
                backgroundColor: @json($riskColors),
            }],
        },
        options: { responsive: true },
    });
</script>
@endsection
