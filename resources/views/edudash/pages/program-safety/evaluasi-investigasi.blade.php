@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.program-safety.breadcrumb', ['judul' => 'Evaluasi Investigasi'])
    <div class="mt-24">
       @include('edudash.components.program-safety.belum-ada-isi', ['judul' => 'Evaluasi Investigasi'])
    </div>
@endsection
