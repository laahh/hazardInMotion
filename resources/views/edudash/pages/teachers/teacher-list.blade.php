@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.teachers.teacher-list.breadcrumb')
    @include('edudash.components.teachers.teacher-list.teacher-table')
@endsection

@section('overlays')
    @include('edudash.components.teachers.teacher-list.delete-modal')
@endsection
