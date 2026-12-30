@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.index.index5.breadcrumb')

    <div class="mt-24">
      <div class="row gy-4">

        <!-- Widgets (Stats) -->
        <div class="col-12">
          <div class="bg-base rounded-3 p-20">
             @include('edudash.components.index.index5.weekly-safety-stats')
          </div>
        </div>

        <!-- Site Spotlight -->
        <div class="col-12">
          @include('edudash.components.index.index5.site-spotlight')
        </div>

        <!-- Earning Statistic -->
        <div class="col-12">
          @include('edudash.components.index.index5.earning-statistic')
        </div>

        <!-- Calendar -->
        <div class="col-xxl-5">
          @include('edudash.components.index.index5.calendar')
        </div>

        <!-- Upcoming Sessions -->
        <div class="col-xxl-7">
          @include('edudash.components.index.index5.upcoming-sessions')
        </div>

        <!-- User Activity -->
        <div class="col-xl-6 col-xxl-4 col-lg-6">
          @include('edudash.components.index.index5.user-activity')
        </div>

        <!-- Top Student -->
        <div class="col-xxl-4 col-lg-6">
          @include('edudash.components.index.index5.top-student')
        </div>

        <!-- Top Instructor -->
        <div class="col-xxl-4">
          @include('edudash.components.index.index5.top-instructor')
        </div>

        <!-- Recent Enrolled Courses -->
        <div class="col-xxl-8">
          @include('edudash.components.index.index5.recent-enrolled-courses')
        </div>

        <!-- Course Activity -->
        <div class="col-xxl-4">
          @include('edudash.components.index.index5.course-activity')
        </div>

      </div>
    </div>
@endsection
