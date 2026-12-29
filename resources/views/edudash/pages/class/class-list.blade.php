@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.class.class-list.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.class.class-list.class-table')
    </div>
@endsection

@section('overlays')
    @include('edudash.components.class.class-list.add-class-sidebar')
    @include('edudash.components.class.class-list.edit-class-sidebar')

    <div class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 visibility-hidden opacity-0 duration-300" data-sidebar-close data-sidebar-overlay></div>
@endsection
