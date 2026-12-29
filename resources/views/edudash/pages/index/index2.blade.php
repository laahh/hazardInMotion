@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.index.index2.breadcrumb')

    <div class="mt-24">
      <div class="row gy-4">
        <!-- Student Profile & Stats -->
        <div class="col-xxl-4">
          @include('edudash.components.index.index2.student-profile')
        </div>

        <!-- Attendance Chart -->
        <div class="col-xxl-4 col-lg-6">
          @include('edudash.components.index.index2.attendance-chart')
        </div>

        <!-- Today's Class -->
        <div class="col-xxl-4 col-lg-6">
          @include('edudash.components.index.index2.todays-class')
        </div>

        <!-- Exam Results -->
        <div class="col-xxl-8">
          @include('edudash.components.index.index2.exam-results')
        </div>

        <!-- Calendar -->
        <div class="col-xxl-4 col-lg-6">
          @include('edudash.components.index.index2.calendar')
        </div>

        <!-- Leave Status -->
        <div class="col-xxl-4 col-lg-6">
          @include('edudash.components.index.index2.leave-status')
        </div>

        <!-- Notice Board -->
        <div class="col-xxl-4 col-lg-6">
          @include('edudash.components.index.index2.notice-board')
        </div>

        <!-- Upcoming Events -->
        <div class="col-xxl-4 col-lg-6">
          @include('edudash.components.index.index2.upcoming-events')
        </div>
      </div>
    </div>
@endsection
