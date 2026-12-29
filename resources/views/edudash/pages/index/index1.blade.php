@extends('edudash.layouts.app')

@php
    $widgets ??= [
        [
            'title' => 'Total Student',
            'count' => '20,000',
            'icon' => asset('edudash-assets/images/icons/dashboard-icon1.png'),
            'gradientBg' => 'gradient-bg-end-1',
            'iconColor' => 'bg-warning-600',
        ],
        ['title' => 'Total Student', 'count' => '20,000', 'icon' => asset('edudash-assets/images/icons/dashboard-icon2.png'), 'gradientBg' => 'gradient-bg-end-2', 'iconColor' => 'bg-blue-600'],
        [
            'title' => 'Total Student',
            'count' => '20,000',
            'icon' => asset('edudash-assets/images/icons/dashboard-icon3.png'),
            'gradientBg' => 'gradient-bg-end-3',
            'iconColor' => 'bg-purple-600',
        ],
        [
            'title' => 'Total Student',
            'count' => '20,000',
            'icon' => asset('edudash-assets/images/icons/dashboard-icon4.png'),
            'gradientBg' => 'gradient-bg-end-4',
            'iconColor' => 'bg-primary-600',
        ],
        [
            'title' => 'Total Student',
            'count' => '20,000',
            'icon' => asset('edudash-assets/images/icons/dashboard-icon5.png'),
            'gradientBg' => 'gradient-bg-end-5',
            'iconColor' => 'bg-success-600',
        ],
        ['title' => 'Total Student', 'count' => '20,000', 'icon' => asset('edudash-assets/images/icons/dashboard-icon6.png'), 'gradientBg' => 'gradient-bg-end-6', 'iconColor' => 'bg-cyan-600'],
    ];
@endphp

@section('content')
    <div class="breadcrumb d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
      <div class="">
        <h6 class="fw-semibold mb-0">Dashboard</h6>
        <p class="text-neutral-600 mt-4 mb-0">School -> Manage your school, track attendance, expense, and net worth.</p>
      </div>
    </div>

    <div class="mt-24">
      <div class="row gy-4">
        <div class="col-xxl-8">
          <div class="row gy-4">
            @foreach ($widgets as $widget)
                <div class="col-xxl-4 col-sm-6">
                  @include('edudash.components.index.index1.widget', [
                      'title' => $widget['title'],
                      'count' => $widget['count'],
                      'icon' => $widget['icon'],
                      'gradientBg' => $widget['gradientBg'],
                      'iconColor' => $widget['iconColor'],
                  ])
                </div>
            @endforeach
          </div>
        </div>
        <div class="col-xxl-4">
           @include('edudash.components.index.index1.stu-attendees')
        </div>

        <div class="col-12">
          <div class="row gy-4">
             <div class="col-xxl-8">
                <div class="row gy-4">
                   <div class="col-12">
                      @include('edudash.components.index.index1.revenue-static')
                   </div>
                   <div class="col-md-6">
                      @include('edudash.components.index.index1.notice-board')
                   </div>
                   <div class="col-md-6">
                      @include('edudash.components.index.index1.leave-requests')
                   </div>
                </div>
             </div>
             <div class="col-xxl-4">
                @include('edudash.components.index.index1.calendar')
             </div>
          </div>
        </div>

        <div class="col-xxl-4 col-lg-6">
           @include('edudash.components.index.index1.user-overview')
        </div>
        <div class="col-xxl-8 col-lg-6">
           @include('edudash.components.index.index1.income-vs-expense')
        </div>

        <div class="col-xxl-4 col-lg-6">
           @include('edudash.components.index.index1.top-teachers')
        </div>
        <div class="col-xxl-4 col-lg-6">
           @include('edudash.components.index.index1.new-admissions')
        </div>
        <div class="col-xxl-4">
           @include('edudash.components.index.index1.top-student')
        </div>
      </div>
    </div>
@endsection
