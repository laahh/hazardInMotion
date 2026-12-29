@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.fees.fees-type.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.fees.fees-type.fees-type-table')
    </div>
@endsection

@section('overlays')
    @include('edudash.components.fees.fees-type.add-fees-type-sidebar')
    @include('edudash.components.fees.fees-type.edit-fees-type-sidebar')
    @include('edudash.components.fees.fees-type.delete-fees-type-modal')
@endsection
