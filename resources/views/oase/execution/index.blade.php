@extends('layouts.masterOase')

@section('title', 'Execution Tracker')
@section('content')
<x-oase-page-title title="OASe · Mini CA" pagetitle="Execution Tracker" />

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="card">
    <div class="card-header pb-0">
        <h5>Event Assignment Saya</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Event ID</th>
                        <th>Site</th>
                        <th>Tema</th>
                        <th>Planned Date</th>
                        <th>Status</th>
                        <th width="140">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                    <tr>
                        <td><code>{{ $event->event_code }}</code></td>
                        <td>{{ $event->site }}</td>
                        <td>{{ $event->theme }}</td>
                        <td>{{ $event->planned_date->format('d M Y') }}</td>
                        <td><span class="badge badge-secondary">{{ $event->statusEnum()->label() }}</span></td>
                        <td>
                            <a href="{{ route('oase.execution.edit', $event) }}" class="btn btn-sm btn-primary">
                                {{ $event->status === 'planned' ? 'Execute' : 'Lihat / Edit' }}
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center text-muted">Tidak ada event yang ditugaskan ke Anda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $events->links() }}
    </div>
</div>
@endsection
