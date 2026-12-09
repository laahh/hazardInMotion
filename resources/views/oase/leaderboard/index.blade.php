@extends('layouts.masterOase')

@section('title', 'Leaderboard')
@section('content')
<x-oase-page-title title="OASe · Mini CA" pagetitle="Leaderboard" />

<div class="card panel-card">
    <div class="card-header pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5>Risk-based Weighted Performance Score</h5>
        <div class="btn-group btn-group-sm">
            @foreach(['week' => 'Mingguan', 'month' => 'Bulanan', 'year' => 'Tahunan'] as $value => $label)
            <a href="{{ route('oase.leaderboard', ['period' => $value]) }}"
               class="btn btn-outline-primary {{ $period === $value ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <div class="card-body">
        <p class="text-muted small">
            Completion 20% · On Schedule 10% · Frequency 10% · Closing on Time 20% ·
            Critical Intervention 25% · Converted to BEATS 15%. Target sementara 2 event/minggu (prorata);
            bobot belum dikalibrasi (lihat roadmap).
        </p>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Assessor</th>
                        <th>Score</th>
                        <th>Weight Coverage</th>
                        <th>Completion</th>
                        <th>On Schedule</th>
                        <th>Frequency</th>
                        <th>Closing on Time</th>
                        <th>Critical Intervention</th>
                        <th>Converted to BEATS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $i => $row)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td class="fw-bold">{{ $row['assessor'] }}</td>
                        <td><span class="badge badge-primary">{{ round($row['result']->score, 1) }}%</span></td>
                        <td>{{ round($row['result']->weightCoverage * 100) }}%</td>
                        @foreach(['completion', 'on_schedule', 'frequency', 'closing_on_time', 'critical_intervention', 'converted_to_beats'] as $key)
                        @php $b = $row['result']->breakdown[$key]; @endphp
                        <td class="small {{ $b['applicable'] ? '' : 'text-muted' }}">
                            {{ $b['numerator'] }}/{{ $b['denominator'] }}
                        </td>
                        @endforeach
                    </tr>
                    @empty
                    <tr><td colspan="10" class="text-center text-muted">Tidak ada assessor dengan aktivitas pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
