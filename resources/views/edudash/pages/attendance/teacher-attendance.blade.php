@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.attendance.teacher-attendance.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.attendance.teacher-attendance.teacher-attendance-table')
    </div>
@endsection
