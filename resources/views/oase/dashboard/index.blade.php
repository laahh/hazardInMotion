@extends('layouts.masterOase')

@section('title', 'OASe Overview')
@section('content')
<x-oase-page-title title="OASe · Mini CA" pagetitle="Overview" />

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="row">
    <div class="col-sm-6 col-xl-4">
        <div class="card o-hidden border-0">
            <div class="bg-primary b-r-4 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="calendar"></i></div>
                    <div class="media-body"><span class="m-0">Total Event (scope saya)</span>
                        <h4 class="mb-0 counter">{{ $totalEvents }}</h4><i class="icon-bg" data-feather="calendar"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card o-hidden border-0">
            <div class="bg-secondary b-r-4 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="alert-triangle"></i></div>
                    <div class="media-body"><span class="m-0">Total Finding</span>
                        <h4 class="mb-0 counter">{{ $totalFindings }}</h4><i class="icon-bg" data-feather="alert-triangle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card o-hidden border-0">
            <div class="bg-danger b-r-4 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="alert-octagon"></i></div>
                    <div class="media-body"><span class="m-0">Critical Finding Belum Closed</span>
                        <h4 class="mb-0 counter">{{ $criticalOpen }}</h4><i class="icon-bg" data-feather="alert-octagon"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-7 box-col-7">
        <div class="card">
            <div class="card-header pb-0">
                <h5>Plan vs Actual per Week</h5>
            </div>
            <div class="card-body">
                <canvas id="planVsActualChart" height="110"></canvas>
            </div>
        </div>
    </div>
    <div class="col-xl-5 box-col-5">
        <div class="card">
            <div class="card-header pb-0">
                <h5>Risk Exposure</h5>
            </div>
            <div class="card-body">
                <canvas id="riskExposureChart" height="110"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-6 box-col-6">
        <div class="card">
            <div class="card-header pb-0">
                <h5>CAPA per Site</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordernone">
                        <thead>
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
    <div class="col-xl-6 box-col-6">
        <div class="card">
            <div class="card-header pb-0">
                <h5>Distribusi Klasifikasi</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordernone">
                        <thead>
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
