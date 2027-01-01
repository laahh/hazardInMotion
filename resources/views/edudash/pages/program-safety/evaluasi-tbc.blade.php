@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.program-safety.breadcrumb', ['judul' => 'Evaluasi TBC'])
    <div class="mt-24">
       @include('edudash.components.program-safety.belum-ada-isi', ['judul' => 'Evaluasi TBC'])
    </div>
@endsection
