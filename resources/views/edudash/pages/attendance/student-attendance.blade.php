@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.attendance.student-attendance.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.attendance.student-attendance.student-attendance-table')
    </div>
@endsection
