@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.students.student-list.breadcrumb')
    <div class="mt-24">
      @include('edudash.components.students.student-list.student-table')
    </div>
@endsection

@section('overlays')
    @include('edudash.components.students.student-list.delete-modal')
@endsection
