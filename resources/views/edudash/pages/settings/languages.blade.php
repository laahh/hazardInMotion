@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.settings.languages.breadcrumb')
    @include('edudash.components.settings.languages.languages-list')
@endsection

@section('overlays')
    <!-- Overlay -->
    <div class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 visibility-hidden opacity-0 duration-300"
         data-sidebar-close data-sidebar-overlay>
    </div>

    <!-- Sidebars -->
    @include('edudash.components.settings.languages.add-language-sidebar')
    @include('edudash.components.settings.languages.edit-language-sidebar')

    <!-- Modals -->
    @include('edudash.components.settings.languages.delete-language-modal')
@endsection
