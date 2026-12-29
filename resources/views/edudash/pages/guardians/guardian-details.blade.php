@extends('edudash.layouts.app')

@php
    $guardian ??= [
        'id' => 'AD1256589',
        'name' => 'Marvin McKinney',
        'image' => asset('edudash-assets/images/thumbs/teacher-details-img.png'),
        'type' => 'Father',
        'phone' => '+1 21541214',
        'occupation' => 'N/A',
        'address' => '8502 Preston Rd. Inglewood, Maine 98380',
        'joinDate' => '10 Nov 2006',
        'email' => 'guardian@example.com',
        'password' => '15445@#AC',
    ];
    $students ??= [
        ['name' => 'Robert Fox', 'image' => asset('edudash-assets/images/thumbs/guardian-img1.png'), 'relation' => 'Father', 'phone' => '+19854 65642', 'email' => 'father@example.com'],
        ['name' => 'Brooklyn Simmons', 'image' => asset('edudash-assets/images/thumbs/guardian-img2.png'), 'relation' => 'Mother', 'phone' => '+19854 65642', 'email' => 'mother@example.com'],
    ];
@endphp

@section('content')
    @include('edudash.components.guardians.guardian-details.breadcrumb')

    <div class="mt-24">
        @include('edudash.components.guardians.guardian-details.guardian-info-card')
    </div>

    <div class="mt-16">
        @include('edudash.components.guardians.guardian-details.guardian-students')
    </div>
@endsection

@section('main-overlays')
    @include('edudash.components.guardians.guardian-details.login-details-sidebar')
@endsection
