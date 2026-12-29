@extends('edudash.layouts.app')

@php
    $labels ??= [
        ['id' => 'Personal', 'text' => 'Personal', 'colorClass' => 'bg-success-600', 'checkClass' => 'checked-success'],
        ['id' => 'Business', 'text' => 'Business', 'colorClass' => 'bg-primary-600', 'checkClass' => 'checked-primary'],
        ['id' => 'Family', 'text' => 'Family', 'colorClass' => 'bg-warning-600', 'checkClass' => 'checked-warning'],
        ['id' => 'Important', 'text' => 'Important', 'colorClass' => 'bg-lilac-600', 'checkClass' => 'checked-secondary'],
        ['id' => 'Holiday', 'text' => 'Holiday', 'colorClass' => 'bg-danger-600', 'checkClass' => 'checked-danger'],
    ];
@endphp

@section('content')
    @include('edudash.components.event.breadcrumb')

    <div class="mt-24">
      <div class="row gy-4">
        <div class="col-xxl-3 col-lg-4">
          @include('edudash.components.event.event-list')
        </div>
        <div class="col-xxl-9 col-lg-8">
          @include('edudash.components.event.calendar-card')
        </div>
      </div>
    </div>
@endsection

@section('overlays')
    <!-- Add sidebar start -->
    <div class="my-sidebar bg-white position-fixed end-0 top-0 h-100vh overflow-y-auto z-99 max-w-700-px w-100 translate-x-full duration-300" data-sidebar="add">
      <div class="px-20 py-12 border-bottom d-flex align-items-center justify-content-between gap-20">
        <h5 class="text-lg mb-0">Add New Event</h5>
        <button type="button" class="close-my-sidebar text-danger-600 text-lg d-flex" data-sidebar-close>
          <i class="ri-close-large-line"></i>
        </button>
      </div>
      <form action="#" class="p-20">
        <div class="row g-3">
          <div class="col-12">
            <label for="eventTitle" class="form-label fw-semibold text-primary-light text-sm mb-8">Event Title :</label>
            <input type="text" class="form-control radius-8" id="eventTitle" placeholder="Enter Event Title">
          </div>
          <div class="col-md-6">
            <label for="startDate" class="form-label fw-semibold text-primary-light text-sm mb-8">Start Date</label>
            <div class="position-relative">
              <input class="form-control radius-8 bg-base flatpickr-input" id="startDate" type="text" placeholder="03/12/2024, 10:30 AM" readonly="readonly">
              <span class="position-absolute end-0 top-50 translate-middle-y me-12 line-height-1">
                <iconify-icon icon="solar:calendar-linear" class="icon text-lg"></iconify-icon>
              </span>
            </div>
          </div>
          <div class="col-md-6">
            <label for="endDate" class="form-label fw-semibold text-primary-light text-sm mb-8">End Date </label>
            <div class="position-relative">
              <input class="form-control radius-8 bg-base flatpickr-input" id="endDate" type="text" placeholder="03/12/2024, 2:30 PM" readonly="readonly">
              <span class="position-absolute end-0 top-50 translate-middle-y me-12 line-height-1">
                <iconify-icon icon="solar:calendar-linear" class="icon text-lg"></iconify-icon>
              </span>
            </div>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Label </label>
            <div class="d-flex align-items-center flex-wrap gap-28">
              @foreach ($labels as $label)
                  <div class="form-check d-flex align-items-center gap-2 {{ $label['checkClass'] }}">
                    <input class="form-check-input" type="radio" name="label" id="{{ $label['id'] }}">
                    <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="{{ $label['id'] }}">
                      <span class="w-8-px h-8-px rounded-circle {{ $label['colorClass'] }}"></span>
                      {{ $label['text'] }}
                    </label>
                  </div>
              @endforeach
            </div>
          </div>

          <div class="col-12">
            <label for="desc" class="form-label fw-semibold text-primary-light text-sm mb-8">Description</label>
            <textarea class="form-control" id="desc" rows="4" cols="50" placeholder="Write some text"></textarea>
          </div>

          <div class="col-12">
            <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
              <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-50 py-11 radius-8" data-sidebar-close>
                Cancel
              </button>
              <button type="submit" class="btn btn-primary-600 border border-primary-600 text-md px-28 py-12 radius-8 max-w-156-px w-100">
                Save
              </button>
            </div>
          </div>
        </div>
      </form>
    </div>
    <!-- Add sidebar end -->

    <!-- Edit sidebar start -->
    <div class="edit-sidebar bg-white position-fixed end-0 top-0 h-100vh overflow-y-auto z-99 max-w-700-px w-100 translate-x-full duration-300" data-sidebar="edit">
      <div class="px-20 py-12 border-bottom d-flex align-items-center justify-content-between gap-20">
        <h5 class="text-lg mb-0">Edit Event </h5>
        <button type="button" class="close-edit-sidebar text-danger-600 text-lg d-flex" data-sidebar-close>
          <i class="ri-close-large-line"></i>
        </button>
      </div>
      <form action="#" class="p-20">
        <div class="row g-3">
          <div class="col-12">
            <label for="eventTitleEdit" class="form-label fw-semibold text-primary-light text-sm mb-8">Event Title :</label>
            <input type="text" class="form-control radius-8" id="eventTitleEdit" placeholder="Enter Event Title" name="title" data-field="title">
          </div>
          <!-- Date inputs omitted for brevity, similar structure to add form -->
           <div class="col-md-6">
            <label for="startDateEdit" class="form-label fw-semibold text-primary-light text-sm mb-8">Start Date</label>
            <div class="position-relative">
              <input class="form-control radius-8 bg-base flatpickr-input" id="startDateEdit" type="text" placeholder="03/12/2024, 10:30 AM" readonly="readonly">
              <span class="position-absolute end-0 top-50 translate-middle-y me-12 line-height-1">
                <iconify-icon icon="solar:calendar-linear" class="icon text-lg"></iconify-icon>
              </span>
            </div>
          </div>
           <div class="col-md-6">
            <label for="endDateEdit" class="form-label fw-semibold text-primary-light text-sm mb-8">End Date </label>
            <div class="position-relative">
              <input class="form-control radius-8 bg-base flatpickr-input" id="endDateEdit" type="text" placeholder="03/12/2024, 2:30 PM" readonly="readonly">
              <span class="position-absolute end-0 top-50 translate-middle-y me-12 line-height-1">
                <iconify-icon icon="solar:calendar-linear" class="icon text-lg"></iconify-icon>
              </span>
            </div>
          </div>

           <div class="col-12">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Label </label>
            <div class="d-flex align-items-center flex-wrap gap-28">
              @foreach ($labels as $label)
                  <div class="form-check d-flex align-items-center gap-2 {{ $label['checkClass'] }}">
                    <input class="form-check-input" type="radio" name="labelEdit" id="{{ $label['id'] . 'Edit' }}" value="{{ $label['text'] }}" data-field="label">
                    <label class="form-check-label line-height-1 fw-medium text-secondary-light text-sm d-flex align-items-center gap-1" for="{{ $label['id'] . 'Edit' }}">
                      <span class="w-8-px h-8-px rounded-circle {{ $label['colorClass'] }}"></span>
                      {{ $label['text'] }}
                    </label>
                  </div>
              @endforeach
            </div>
          </div>

          <div class="col-12">
            <label for="descEdit" class="form-label fw-semibold text-primary-light text-sm mb-8">Description</label>
            <textarea class="form-control" id="descEdit" rows="4" cols="50" placeholder="Write some text" name="description" data-field="description"></textarea>
          </div>

          <div class="col-12">
            <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
              <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-50 py-11 radius-8" data-sidebar-close>
                Cancel
              </button>
              <button type="submit" class="btn btn-primary-600 border border-primary-600 text-md px-28 py-12 radius-8 max-w-156-px w-100">
                Update
              </button>
            </div>
          </div>
        </div>
      </form>
    </div>
    <!-- Edit sidebar end -->

    <!-- Modal View Event -->
    <div class="modal fade" id="exampleModalView" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog modal-dialog-centered">
            <div class="modal-content radius-16 bg-base">
                <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                    <span class="modal-title fs-5 d-block" id="exampleModalViewLabel">View Details</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-24">
                    <div class="mb-12">
                        <span class="text-secondary-light txt-sm fw-medium">Title</span>
                        <h6 class="text-primary-light fw-semibold text-md mb-0 mt-4"><span data-text="title"></span></h6>
                    </div>
                    <div class="mb-12">
                        <span class="text-secondary-light txt-sm fw-medium">Start Date</span>
                        <h6 class="text-primary-light fw-semibold text-md mb-0 mt-4"><span data-text="date"></span>, 10:30AM</h6>
                    </div>
                    <div class="mb-12">
                        <span class="text-secondary-light txt-sm fw-medium">End Date</span>
                        <h6 class="text-primary-light fw-semibold text-md mb-0 mt-4"><span data-text="date"></span>, 2:30AM</h6>
                    </div>
                    <div class="mb-12">
                        <span class="text-secondary-light txt-sm fw-medium">Description</span>
                        <h6 class="text-primary-light fw-semibold text-md mb-0 mt-4"><span data-text="description"></span></h6>
                    </div>
                    <div class="mb-12">
                        <span class="text-secondary-light txt-sm fw-medium">Label</span>
                        <h6 class="text-primary-light fw-semibold text-md mb-0 mt-4 d-flex align-items-center gap-2">
                            <span class="w-8-px h-8-px rounded-circle" data-class="colorClass"></span>
                            <span data-text="label"></span>
                        </h6>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Overlay -->
    <div class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 visibility-hidden opacity-0 duration-300" data-sidebar-close data-sidebar-overlay></div>
@endsection

@push('styles')
    <style>
        .my-sidebar.active,
        .edit-sidebar.active {
          transform: translateX(0);
        }

        .overlay.active {
          visibility: visible;
          opacity: 1;
        }
    </style>
@endpush

@push('scripts')
    <script>
        (function () {
            if (typeof flatpickr !== 'undefined') {
                flatpickr(".flatpickr-input", {
                    enableTime: true,
                    dateFormat: "d/m/Y H:i",
                });
            }
        })();
    </script>
@endpush
