@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.students.suspended-student.breadcrumb')
    <div class="mt-24">
      @include('edudash.components.students.suspended-student.suspended-student-table')
    </div>
@endsection

@section('overlays')
    @include('edudash.components.students.suspended-student.suspend-modal')
@endsection
