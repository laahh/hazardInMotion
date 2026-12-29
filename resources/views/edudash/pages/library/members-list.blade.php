@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.library.members-list.breadcrumb')

    <div class="mt-24">
      @include('edudash.components.library.members-list.members-table')
    </div>
@endsection

@section('overlays')
    <!-- Add Sidebar -->
    <div class="my-sidebar bg-white position-fixed end-0 top-0 h-100vh overflow-y-auto z-99 max-w-700-px w-100 translate-x-full duration-300" data-sidebar="add">
      <div class="px-20 py-12 border-bottom d-flex align-items-center justify-content-between gap-20">
        <h5 class="text-lg mb-0">Add Member</h5>
        <button type="button" class="text-danger-600 text-lg d-flex" data-sidebar-close>
          <i class="ri-close-large-line"></i>
        </button>
      </div>
      <form data-sidebar-submit class="d-flex flex-column p-20">
        <div class="row g-3">
          <div class="col-sm-6">
            <div class="">
              <label for="libraryCardNo" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Library Card No</label>
              <input type="text" class="form-control" id="libraryCardNo" placeholder="Enter Library Card No" name="cardNo">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="memberClass" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Class</label>
              <input type="text" class="form-control" id="memberClass" placeholder="Enter Class" name="class">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="memberSection" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Section</label>
              <input type="text" class="form-control" id="memberSection" placeholder="Enter Section" name="section">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="memberStudent" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Student</label>
              <select id="memberStudent" class="form-control form-select" name="student">
                <option value="" disabled selected>Select Student</option>
                <option value="Regular">Regular</option>
                <option value="Irregular">Irregular</option>
              </select>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="memberEmail" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Email</label>
              <input type="email" class="form-control" id="memberEmail" placeholder="Enter Email" name="email">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="phoneNumber" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Phone Number</label>
              <input type="tel" class="form-control" id="phoneNumber" placeholder="Enter Phone Number" name="phoneNumber">
            </div>
          </div>
          <div class="col-sm-12">
            <div class="">
              <label for="joinDate" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Join Date</label>
              <input type="date" class="form-control" id="joinDate" name="joinDate">
            </div>
          </div>
          <div class="col-sm-12">
            <div class="">
              <h6 class="text-lg mt-16">Book Issue</h6>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="selectSubject" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Select Subject</label>
              <select id="selectSubject" class="form-control form-select" name="subject">
                <option value="" disabled selected>Select a Subject</option>
                <option value="Mathematics">Mathematics</option>
                <option value="Science">Science</option>
                <option value="English">English</option>
              </select>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="selectBook" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Book</label>
              <select id="selectBook" class="form-control form-select" name="book">
                <option value="" disabled selected>Select a book</option>
                <option value="English">English</option>
                <option value="Mathematics">Mathematics</option>
              </select>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="issueDate" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Issue Date</label>
              <input type="date" class="form-control" id="issueDate" name="issueDate">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="returnDate" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Return Date</label>
              <input type="date" class="form-control" id="returnDate" name="returnDate">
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
        <h5 class="text-lg mb-0">Edit Member</h5>
        <button type="button" class="text-danger-600 text-lg d-flex" data-sidebar-close>
          <i class="ri-close-large-line"></i>
        </button>
      </div>
      <form data-sidebar-submit class="d-flex flex-column p-20">
        <div class="row g-3">
          <div class="col-sm-6">
            <div class="">
              <label for="libraryCardNoEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Library Card No</label>
              <input type="text" class="form-control" id="libraryCardNoEdit" placeholder="Enter Library Card No" name="cardNo" data-field="cardNo">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="memberClassEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Class</label>
              <input type="text" class="form-control" id="memberClassEdit" placeholder="Enter Class" name="class" data-field="class">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="memberSectionEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Section</label>
              <input type="text" class="form-control" id="memberSectionEdit" placeholder="Enter Section" name="section" data-field="section">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="memberStudentEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Student</label>
              <select id="memberStudentEdit" class="form-control form-select" name="student" data-field="student">
                <option value="" disabled selected>Select Student</option>
                <option value="Regular">Regular</option>
                <option value="Irregular">Irregular</option>
              </select>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="memberEmailEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Email</label>
              <input type="email" class="form-control" id="memberEmailEdit" placeholder="Enter Email" name="email" data-field="email">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="phoneNumberEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Phone Number</label>
              <input type="tel" class="form-control" id="phoneNumberEdit" placeholder="Enter Phone Number" name="phoneNumber" data-field="phoneNumber">
            </div>
          </div>
          <div class="col-sm-12">
            <div class="">
              <label for="joinDateEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Join Date</label>
              <input type="date" class="form-control" id="joinDateEdit" name="joinDate" data-field="joinDate">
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

    <!-- Issue Book Sidebar -->
    <div class="issue-book-sidebar bg-white position-fixed end-0 top-0 h-100vh overflow-y-auto z-99 max-w-700-px w-100 translate-x-full duration-300" data-sidebar="issue-book">
      <div class="px-20 py-12 border-bottom d-flex align-items-center justify-content-between gap-20">
        <h5 class="text-lg mb-0">Issue Book</h5>
        <button type="button" class="text-danger-600 text-lg d-flex" data-sidebar-close>
          <i class="ri-close-large-line"></i>
        </button>
      </div>
      <form data-sidebar-submit class="d-flex flex-column p-20">
        <div class="row g-3">
          <div class="col-sm-12">
            <div class="">
              <label for="issueSubject" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Select Subject</label>
              <select id="issueSubject" class="form-control form-select" name="subject">
                <option value="" disabled selected>Select a Subject</option>
                <option value="Mathematics">Mathematics</option>
                <option value="Science">Science</option>
                <option value="English">English</option>
              </select>
            </div>
          </div>
          <div class="col-sm-12">
            <div class="">
              <label for="issueBook" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Book</label>
              <select id="issueBook" class="form-control form-select" name="book">
                <option value="" disabled selected>Select a book</option>
                <option value="English">English</option>
                <option value="Mathematics">Mathematics</option>
              </select>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="issueBookDate" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Issue Date</label>
              <input type="date" class="form-control" id="issueBookDate" name="issueDate">
            </div>
          </div>
          <div class="col-sm-6">
            <div class="">
              <label for="issueReturnDate" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Return Date</label>
              <input type="date" class="form-control" id="issueReturnDate" name="returnDate">
            </div>
          </div>
          <div class="col-12">
            <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
              <button type="reset" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-50 py-11 radius-8" data-sidebar-close>
                Cancel
              </button>
              <button type="submit" class="btn btn-primary-600 border border-primary-600 text-md px-28 py-12 radius-8">
                Issue Book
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
        .edit-sidebar.active,
        .issue-book-sidebar.active {
          transform: translateX(0);
        }

        .overlay.active {
          visibility: visible;
          opacity: 1;
        }
    </style>
@endpush
