@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.examination.exam-result.breadcrumb')
    <div class="mt-24">
       @include('edudash.components.examination.exam-result.exam-result-table')
    </div>
@endsection
