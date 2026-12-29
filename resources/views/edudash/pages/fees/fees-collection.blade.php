@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.fees.fees-collection.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.fees.fees-collection.fees-collection-table')
    </div>
@endsection

@section('overlays')
    @include('edudash.components.fees.fees-collection.collect-fees-sidebar')
    @include('edudash.components.fees.fees-collection.payslip-modal')
@endsection
