@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.students.edit-student.breadcrumb')

    <form action="#" class="mt-24">
      <div class="row gy-3">
        <div class="col-lg-12">
          @include('edudash.components.students.edit-student.personal-info')
        </div>
        <div class="col-lg-12">
          @include('edudash.components.students.edit-student.parent-guardian-info')
        </div>
        <div class="col-lg-12">
          @include('edudash.components.students.edit-student.medical-details')
        </div>
        <div class="col-lg-12">
          @include('edudash.components.students.edit-student.bank-details')
        </div>
        <div class="col-xxl-6">
          @include('edudash.components.students.edit-student.previous-school-details')
        </div>
        <div class="col-xxl-6">
          @include('edudash.components.students.edit-student.address-details')
        </div>
        <div class="col-xxl-6">
          @include('edudash.components.students.edit-student.hostel-details')
        </div>
        <div class="col-xxl-6">
          @include('edudash.components.students.edit-student.upload-documents')
        </div>
        <div class="col-xl-12">
          @include('edudash.components.students.edit-student.student-details')
        </div>
        <div class="col-xl-12">
          @include('edudash.components.students.edit-student.login-details')
        </div>
        <div class="col-12">
          <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
            <button type="reset"
              class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-50 py-11 radius-8">
              Cancel
            </button>
            <button type="submit"
              class="btn btn-primary-600 border border-primary-600 text-md px-28 py-12 radius-8">
              Save Changes
            </button>
          </div>
        </div>
      </div>
    </form>
@endsection
