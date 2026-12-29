@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.notice-board.breadcrumb')

    <div class="mt-24">
      @include('edudash.components.notice-board.notice-board-table')
    </div>
@endsection

@section('overlays')
    <!-- Add sidebar start -->
    <div class="my-sidebar bg-white position-fixed end-0 top-0 h-100vh overflow-y-auto z-99 max-w-700-px w-100 translate-x-full duration-300" data-sidebar="add">
      <div class="px-20 py-12 border-bottom d-flex align-items-center justify-content-between gap-20">
        <h5 class="text-lg mb-0">Add Notice</h5>
        <button type="button" class="close-my-sidebar text-danger-600 text-lg d-flex" data-sidebar-close>
          <i class="ri-close-large-line"></i>
        </button>
      </div>
      <form action="#" class="d-flex flex-column p-20">
        <div class="row g-3">
          <div class="col-sm-12">
            <div class="">
              <label for="myTitle" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Title</label>
              <input type="text" class="form-control" id="myTitle" placeholder="Enter title">
            </div>
          </div>
          <div class="col-sm-12">
            <div class="">
              <label for="date" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Date</label>
              <input type="date" class="form-control" id="date">
            </div>
          </div>
          <div class="col-sm-12">
            <div class="">
              <label for="description" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Description</label>
              <textarea class="form-control" id="description" placeholder="Enter Description"></textarea>
            </div>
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
        <h5 class="text-lg mb-0">Edit Notice </h5>
        <button type="button" class="close-edit-sidebar text-danger-600 text-lg d-flex" data-sidebar-close>
          <i class="ri-close-large-line"></i>
        </button>
      </div>
      <form action="#" class="d-flex flex-column p-20">
        <div class="row g-3">
          <div class="col-sm-12">
            <div class="">
              <label for="designationNameEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Designation Name</label>
              <input type="text" class="form-control" id="designationNameEdit" placeholder="Enter designation name" name="title" data-field="title">
            </div>
          </div>
          <div class="col-sm-12">
            <div class="">
              <label for="dateEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Date</label>
              <input type="date" class="form-control" id="dateEdit" name="date" data-field="date" data-format="date">
            </div>
          </div>
          <div class="col-sm-12">
            <div class="">
              <label for="descriptionEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Description</label>
              <textarea class="form-control" id="descriptionEdit" placeholder="Enter Description" name="description" data-field="description"></textarea>
            </div>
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
