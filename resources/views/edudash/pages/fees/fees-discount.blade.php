@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.fees.fees-discount.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.fees.fees-discount.fees-discount-table')
    </div>
@endsection

@section('overlays')
    @include('edudash.components.fees.fees-discount.add-fees-discount-sidebar')
    @include('edudash.components.fees.fees-discount.edit-fees-discount-sidebar')
    @include('edudash.components.fees.fees-discount.delete-fees-discount-modal')
@endsection
