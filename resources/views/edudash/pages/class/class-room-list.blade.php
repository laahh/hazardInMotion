@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.class.class-room-list.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.class.class-room-list.class-room-table')
    </div>
@endsection

@section('overlays')
    @include('edudash.components.class.class-room-list.add-class-room-sidebar')
    @include('edudash.components.class.class-room-list.edit-class-room-sidebar')

    <div class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 visibility-hidden opacity-0 duration-300" data-sidebar-close data-sidebar-overlay></div>
@endsection
