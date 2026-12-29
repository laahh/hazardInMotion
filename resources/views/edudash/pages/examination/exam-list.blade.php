@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.examination.exam.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.examination.exam.exam-table')
    </div>
@endsection

@section('overlays')
    @include('edudash.components.examination.exam.add-exam-sidebar')
    @include('edudash.components.examination.exam.edit-exam-sidebar')

    <div class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 visibility-hidden opacity-0 duration-300" data-sidebar-close data-sidebar-overlay></div>
@endsection
