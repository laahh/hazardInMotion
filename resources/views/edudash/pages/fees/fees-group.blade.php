@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.fees.fees-group.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.fees.fees-group.fees-group-table')
    </div>
@endsection

@section('overlays')
    @include('edudash.components.fees.fees-group.add-fees-group-sidebar')
    @include('edudash.components.fees.fees-group.edit-fees-group-sidebar')
    @include('edudash.components.fees.fees-group.delete-fees-group-modal')
@endsection
