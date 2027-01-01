@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.program-safety.breadcrumb', ['judul' => 'Performance BeARC'])
    <div class="mt-24">
       @include('edudash.components.program-safety.belum-ada-isi', ['judul' => 'Performance BeARC'])
    </div>
@endsection
