@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.examination.exam-schedule.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.examination.exam-schedule.exam-schedule-table')
    </div>
@endsection

@section('overlays')
    @include('edudash.components.examination.exam-schedule.add-exam-schedule-sidebar')
    @include('edudash.components.examination.exam-schedule.edit-exam-schedule-sidebar')

    <div class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 visibility-hidden opacity-0 duration-300" data-sidebar-close data-sidebar-overlay></div>
@endsection
