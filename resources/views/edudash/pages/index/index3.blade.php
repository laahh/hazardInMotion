@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.index.index3.breadcrumb')

    <div class="mt-24">
      <div class="row gy-4">
        <!-- Teacher Profile & Stats -->
        <div class="col-xxl-7">
          @include('edudash.components.index.index3.teacher-profile')
        </div>

        <!-- Attendance Stats -->
        <div class="col-xxl-5">
          @include('edudash.components.index.index3.attendance-stats')
        </div>

        <!-- Notice Board -->
        <div class="col-xxl-4 col-lg-6">
          @include('edudash.components.index.index3.notice-board')
        </div>

        <!-- Upcoming Events -->
        <div class="col-xxl-4 col-lg-6">
          @include('edudash.components.index.index3.upcoming-events')
        </div>

        <!-- Calendar -->
        <div class="col-xxl-4 col-lg-6">
          @include('edudash.components.index.index3.calendar')
        </div>

        <!-- Student Marks -->
        <div class="col-xxl-8">
          @include('edudash.components.index.index3.student-marks')
        </div>

        <!-- Leave Status -->
        <div class="col-xxl-4">
          @include('edudash.components.index.index3.leave-status')
        </div>

      </div>
    </div>
@endsection
