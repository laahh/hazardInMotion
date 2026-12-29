@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.attendance.employee-attendance.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.attendance.employee-attendance.employee-attendance-table')
    </div>
@endsection
