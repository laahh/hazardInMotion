@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.index.index4.breadcrumb')

    <div class="mt-24">
      <!-- Stats Widgets -->
      @include('edudash.components.index.index4.stats-widgets')

      <div class="mt-16">
        <div class="row gy-4">
          <div class="col-xxl-8">
            <div class="row gy-4">
              <!-- Statistics Chart -->
              <div class="col-12">
                @include('edudash.components.index.index4.statistics-chart')
              </div>

              <!-- Today's Class / Leave Status -->
              <div class="col-md-6">
                @include('edudash.components.index.index4.parent-leave-status')
              </div>

              <!-- Notice Board -->
              <div class="col-md-6">
                @include('edudash.components.index.index4.notice-board')
              </div>

              <!-- Exam Results -->
              <div class="col-12">
                @include('edudash.components.index.index4.exam-results')
              </div>
            </div>
          </div>

          <div class="col-xxl-4">
            <div class="d-flex flex-column gap-24">
              <!-- My Kids -->
              @include('edudash.components.index.index4.my-kids')

              <!-- Upcoming Events -->
              @include('edudash.components.index.index4.upcoming-events')
            </div>
          </div>

        </div>
      </div>
    </div>
@endsection
