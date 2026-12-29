@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.teachers.edit-teacher.breadcrumb')
    <form action="#" class="mt-24">
      <div class="row gy-3">
        <div class="col-lg-12">
          @include('edudash.components.teachers.edit-teacher.personal-info')
        </div>
        <div class="col-lg-12">
          @include('edudash.components.teachers.edit-teacher.medical-details')
        </div>
        <div class="col-lg-12">
          @include('edudash.components.teachers.edit-teacher.bank-details')
        </div>
        <div class="col-xxl-12">
          @include('edudash.components.teachers.edit-teacher.upload-documents')
        </div>
        <div class="col-xxl-6">
          @include('edudash.components.teachers.edit-teacher.previous-school-details')
        </div>
        <div class="col-xxl-6">
          @include('edudash.components.teachers.edit-teacher.address-details')
        </div>
        <div class="col-xl-12">
          @include('edudash.components.teachers.edit-teacher.teacher-bio')
        </div>
        <div class="col-xl-12">
          @include('edudash.components.teachers.edit-teacher.social-links')
        </div>
        <div class="col-xl-12">
          @include('edudash.components.teachers.edit-teacher.login-details')
        </div>
        <div class="col-12">
          <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
            <button type="reset"
              class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-50 py-11 radius-8">
              Reset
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
