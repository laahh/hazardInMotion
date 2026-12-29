@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.role-access.breadcrumb')

    <div class="mt-24">
      @include('edudash.components.role-access.role-list')
    </div>
@endsection

@section('overlays')
    @include('edudash.components.role-access.role-add-sidebar')
    @include('edudash.components.role-access.role-edit-sidebar')

    <div class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 opacity-0 duration-300 visibility-hidden" data-sidebar-close data-sidebar-overlay data-sidebar-class="active !visibility-hidden"></div>
@endsection
