@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.program-safety.breadcrumb', ['judul' => 'Pengawasan Safety'])
    <div class="mt-24">
       @include('edudash.components.program-safety.belum-ada-isi', ['judul' => 'Pengawasan Safety'])
    </div>
@endsection
