@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.students.student-category.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.students.student-category.student-category-table')
    </div>
@endsection

@section('overlays')
    @include('edudash.components.students.student-category.add-category-sidebar')
@endsection
