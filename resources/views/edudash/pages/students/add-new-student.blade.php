@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.students.add-new-student.breadcrumb')

    <form action="#" class="mt-24">
      <div class="row gy-3">

        <!-- Personal Info -->
        <div class="col-lg-12">
          @include('edudash.components.students.add-new-student.personal-info')
        </div>

        <!-- Parent & Guardian Info -->
        <div class="col-lg-12">
          @include('edudash.components.students.add-new-student.parent-guardian-info')
        </div>

        <!-- Medical Details -->
        <div class="col-lg-12">
          @include('edudash.components.students.add-new-student.medical-details')
        </div>

        <!-- Bank Details -->
        <div class="col-lg-12">
          @include('edudash.components.students.add-new-student.bank-details')
        </div>

        <!-- Previous School Details -->
        <div class="col-xxl-6">
          @include('edudash.components.students.add-new-student.previous-school-details')
        </div>

        <!-- Address -->
        <div class="col-xxl-6">
          @include('edudash.components.students.add-new-student.address-details')
        </div>

        <!-- Hostel Details -->
        <div class="col-xxl-6">
          @include('edudash.components.students.add-new-student.hostel-details')
        </div>

        <!-- Upload Documents -->
        <div class="col-xxl-6">
          @include('edudash.components.students.add-new-student.upload-documents')
        </div>

        <!-- Student Details -->
        <div class="col-xl-12">
          @include('edudash.components.students.add-new-student.student-details')
        </div>

        <!-- Login Details -->
        <div class="col-xl-12">
          @include('edudash.components.students.add-new-student.login-details')
        </div>

        <!-- Action Buttons -->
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
