@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.guardians.guardian-list.breadcrumb')

    <div class="mt-24">
      @include('edudash.components.guardians.guardian-list.guardian-table')
    </div>
@endsection
