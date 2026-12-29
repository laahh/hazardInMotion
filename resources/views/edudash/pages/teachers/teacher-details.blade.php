@extends('edudash.layouts.app')

@php
    $tabs ??= [
        ['id' => 'teacherDetails', 'label' => 'Teacher Details', 'icon' => 'ri-group-line'],
        ['id' => 'classRoutine', 'label' => 'Class Routine', 'icon' => 'ri-file-edit-line'],
        ['id' => 'attendance', 'label' => 'Attendance', 'icon' => 'ri-calendar-check-line'],
        ['id' => 'leave', 'label' => 'Leave', 'icon' => 'ri-login-box-line'],
        ['id' => 'payroll', 'label' => 'Payroll', 'icon' => 'ri-money-dollar-box-line'],
        ['id' => 'library', 'label' => 'Library', 'icon' => 'ri-book-line'],
    ];
@endphp

@section('content')
    @include('edudash.components.teachers.teacher-details.breadcrumb')

    <div class="mt-24">
      @include('edudash.components.teachers.teacher-details.teacher-header')

      <div class="my-16">
        <ul class="nav nav-pills bordered-tab mb-3" role="tablist">
          @foreach ($tabs as $tab)
              <li class="nav-item" role="presentation">
                <button class="nav-link d-flex align-items-center gap-8 text-secondary-light fw-medium text-sm text-hover-primary-600 text-capitalize bg-transparent px-20 py-12 {{ $tab['id'] === 'teacherDetails' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-{{ $tab['id'] }}" type="button" role="tab">
                  <span class="d-flex tab-icon line-height-1 text-md">
                    <i class="{{ $tab['icon'] }}"></i>
                  </span>
                  {{ $tab['label'] }}
                </button>
              </li>
          @endforeach
        </ul>

        <div class="tab-content" id="pills-tabContent">
          <div class="tab-pane fade show active" id="tab-teacherDetails" role="tabpanel">
            @include('edudash.components.teachers.teacher-details.teacher-details-tab')
          </div>
          <div class="tab-pane fade" id="tab-classRoutine" role="tabpanel">
            @include('edudash.components.teachers.teacher-details.class-routine-tab')
          </div>
          <div class="tab-pane fade" id="tab-attendance" role="tabpanel">
            <div class="card h-100 p-20"><h6>Attendance Content Coming Soon</h6></div>
          </div>
          <div class="tab-pane fade" id="tab-leave" role="tabpanel">
            <div class="card h-100 p-20"><h6>Leave Content Coming Soon</h6></div>
          </div>
          <div class="tab-pane fade" id="tab-payroll" role="tabpanel">
            <div class="card h-100 p-20"><h6>Payroll Content Coming Soon</h6></div>
          </div>
          <div class="tab-pane fade" id="tab-library" role="tabpanel">
            <div class="card h-100 p-20"><h6>Library Content Coming Soon</h6></div>
          </div>
        </div>
      </div>
    </div>
@endsection
