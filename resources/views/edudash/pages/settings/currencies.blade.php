@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.settings.currencies.breadcrumb')
    @include('edudash.components.settings.currencies.currencies-list')
@endsection

@section('overlays')
    <!-- Overlay -->
    <div class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 visibility-hidden opacity-0 duration-300"
         data-sidebar-close data-sidebar-overlay>
    </div>

    <!-- Sidebars -->
    @include('edudash.components.settings.currencies.add-currency-sidebar')
    @include('edudash.components.settings.currencies.edit-currency-sidebar')

    <!-- Modals -->
    @include('edudash.components.settings.currencies.delete-currency-modal')
@endsection
