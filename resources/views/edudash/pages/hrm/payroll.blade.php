@extends('edudash.layouts.app')

@section('content')
    @include('edudash.components.hrm.payroll.breadcrumb')

    <div class="mt-24">
      @include('edudash.components.hrm.payroll.payroll-table')
    </div>
@endsection

@section('overlays')
    <!-- Payment Sidebar -->
    @include('edudash.components.hrm.payroll.payment-sidebar')

    <!-- Overlay -->
    <div
      class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 duration-300 visibility-hidden opacity-0"
      data-sidebar-close data-sidebar-overlay="payment" data-sidebar-class="active !visibility-hidden !opacity-0"
    ></div>

    <!-- Payslip Modal -->
    @include('edudash.components.hrm.payroll.payslip-modal')
@endsection

@push('styles')
    <style>
        .overlay.active {
          visibility: visible !important;
          opacity: 1 !important;
        }

        .my-sidebar.active-translate-0 {
          transform: translateX(0) !important;
        }
    </style>
@endpush
