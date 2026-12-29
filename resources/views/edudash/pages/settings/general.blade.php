@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.settings.general.breadcrumb')
    @include('edudash.components.settings.general.general-form')
@endsection

@section('overlays')
    <!-- Overlay for sidebars -->
    <div class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 visibility-hidden opacity-0 duration-300"></div>
@endsection
