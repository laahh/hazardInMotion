@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.library.books-list.breadcrumb')

    <div class="mt-24">
      @include('edudash.components.library.books-list.books-table')
    </div>
@endsection

@section('overlays')
    <!-- Add Sidebar -->
    <div class="my-sidebar bg-white position-fixed end-0 top-0 h-100vh overflow-y-auto z-99 max-w-700-px w-100 translate-x-full duration-300" data-sidebar="add">
      <div class="px-20 py-12 border-bottom d-flex align-items-center justify-content-between gap-20">
        <h5 class="text-lg mb-0">Add Book</h5>
        <button type="button" class="text-danger-600 text-lg d-flex" data-sidebar-close>
          <i class="ri-close-large-line"></i>
        </button>
      </div>
      <form data-sidebar-submit class="d-flex flex-column p-20">
        <div class="row g-3">
          <div class="col-sm-12">
            <div class="">
              <label for="bookName" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Book Name</label>
              <input type="text" class="form-control" id="bookName" placeholder="Enter Book Name" name="bookName">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="publisher" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Publisher</label>
              <input type="text" class="form-control" id="publisher" placeholder="Enter Publisher" name="publisher">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="author" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Author</label>
              <input type="text" class="form-control" id="author" placeholder="Enter Author" name="author">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="number" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Number</label>
              <input type="number" class="form-control" id="number" placeholder="Enter Number" name="number">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="subject" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Subject</label>
              <input type="text" class="form-control" id="subject" placeholder="Enter Subject" name="subject">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="rackNo" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Rack No</label>
              <input type="text" class="form-control" id="rackNo" placeholder="Enter Rack No" name="rackNo">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="enterQty" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Qty</label>
              <input type="text" class="form-control" id="enterQty" placeholder="Enter Qty" name="qty">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="available" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Available</label>
              <input type="text" class="form-control" id="available" placeholder="Enter Available" name="available">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="price" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Price</label>
              <input type="text" class="form-control" id="price" placeholder="Enter Price" name="price">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="postDate" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Post Date</label>
              <input type="date" class="form-control" id="postDate" name="postDate">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="status" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Status</label>
              <select id="status" class="form-control form-select" name="status">
                <option value="" disabled selected>Select Status</option>
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
              </select>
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

    <!-- Edit Sidebar -->
    <div class="edit-sidebar bg-white position-fixed end-0 top-0 h-100vh overflow-y-auto z-99 max-w-700-px w-100 translate-x-full duration-300" data-sidebar="edit">
      <div class="px-20 py-12 border-bottom d-flex align-items-center justify-content-between gap-20">
        <h5 class="text-lg mb-0">Edit Book</h5>
        <button type="button" class="text-danger-600 text-lg d-flex" data-sidebar-close>
          <i class="ri-close-large-line"></i>
        </button>
      </div>
      <form data-sidebar-submit class="d-flex flex-column p-20">
        <div class="row g-3">
          <div class="col-sm-12">
            <div class="">
              <label for="bookNameEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Book Name</label>
              <input type="text" class="form-control" id="bookNameEdit" placeholder="Enter Book Name" name="bookName" data-field="bookName">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="publisherEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Publisher</label>
              <input type="text" class="form-control" id="publisherEdit" placeholder="Enter Publisher" name="publisher" data-field="publisher">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="authorEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Author</label>
              <input type="text" class="form-control" id="authorEdit" placeholder="Enter Author" name="author" data-field="author">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="numberEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Number</label>
              <input type="number" class="form-control" id="numberEdit" placeholder="Enter Number" name="number" data-field="number">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="subjectEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Subject</label>
              <input type="text" class="form-control" id="subjectEdit" placeholder="Enter Subject" name="subject" data-field="subject">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="rackNoEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Rack No</label>
              <input type="text" class="form-control" id="rackNoEdit" placeholder="Enter Rack No" name="rackNo" data-field="rackNo">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="enterQtyEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Qty</label>
              <input type="text" class="form-control" id="enterQtyEdit" placeholder="Enter Qty" name="qty" data-field="qty">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="availableEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Available</label>
              <input type="text" class="form-control" id="availableEdit" placeholder="Enter Available" name="available" data-field="available">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="priceEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Price</label>
              <input type="text" class="form-control" id="priceEdit" placeholder="Enter Price" name="price" data-field="price">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="postDateEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Post Date</label>
              <input type="date" class="form-control" id="postDateEdit" name="postDate" data-field="postDate">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="statusEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Status</label>
              <select id="statusEdit" class="form-control form-select" name="status" data-field="status">
                <option value="" disabled selected>Select Status</option>
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
              </select>
            </div>
          </div>
          <div class="col-12">
            <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
              <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-50 py-11 radius-8" data-sidebar-close>
                Cancel
              </button>
              <button type="submit" class="btn btn-primary-600 border border-primary-600 text-md px-28 py-12 radius-8">
                Update
              </button>
            </div>
          </div>
        </div>
      </form>
    </div>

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
