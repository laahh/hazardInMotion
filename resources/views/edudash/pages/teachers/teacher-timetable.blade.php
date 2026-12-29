@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.teachers.teacher-timetable.breadcrumb')

    <div class="mt-24">
      <div class="card h-100">
        @include('edudash.components.teachers.teacher-timetable.timetable-controls')
        @include('edudash.components.teachers.teacher-timetable.timetable-grid')
      </div>
    </div>
@endsection
