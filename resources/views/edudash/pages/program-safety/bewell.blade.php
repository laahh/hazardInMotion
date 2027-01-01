@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.program-safety.breadcrumb', ['judul' => 'BeWELL'])
    <div class="mt-24">
       @include('edudash.components.program-safety.belum-ada-isi', ['judul' => 'BeWELL'])
    </div>
@endsection
