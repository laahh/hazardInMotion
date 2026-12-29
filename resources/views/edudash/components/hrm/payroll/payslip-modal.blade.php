@php
    $schoolName ??= 'School Name';
    $schoolAddress ??= 'Smithbroand, Unit 4, Holler Tower, San Diego';
    $invoiceNo ??= '#5695';
    $employeeName ??= 'Jon Dan';
    $phone ??= '+112515474';
    $month ??= 'January 2025';
    $paymentDate ??= '15 Jan 2025';
    $baseSalary ??= 2000;
    $overtimePay ??= 1000;
    $bonuses ??= 2000;
    $grossSalary ??= 5000;
    $total ??= 5000;
    $paymentType ??= 'Bank';
@endphp

<div class="modal fade" id="payslipModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog modal-dialog-centered max-w-600-px">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-body p-24">
        <div class="text-center">
          <h6 class="mb-0">{{ $schoolName }}</h6>
          <p class="text-secondary-light">{{ $schoolAddress }}</p>
        </div>

        <div class="d-flex align-items-center justify-content-between gap-20 flex-wrap mt-24">
          <div class="d-flex flex-column">
            <div class="text-sm fw-medium d-flex">
              <span class="text-primary-light w-110-px text-start">Invoice No</span>
              <span class="text-primary-light">: {{ $invoiceNo }}</span>
            </div>
            <div class="text-sm fw-medium d-flex">
              <span class="text-primary-light w-110-px text-start">Employee Name</span>
              <span class="text-primary-light">: <span data-text="employeeName">{{ $employeeName }}</span></span>
            </div>
            <div class="text-sm fw-medium d-flex">
              <span class="text-primary-light w-110-px text-start">Phone</span>
              <span class="text-primary-light">: {{ $phone }}</span>
            </div>
          </div>
          <div class="d-flex flex-column">
            <div class="text-sm fw-medium d-flex">
              <span class="text-primary-light text-start">Payslip</span>
            </div>
            <div class="text-sm fw-medium d-flex">
              <span class="text-secondary-light text-start">Month: {{ $month }}</span>
            </div>
            <div class="text-sm fw-medium d-flex">
              <span class="text-secondary-light text-start">Payment: {{ $paymentDate }}</span>
            </div>
          </div>
        </div>

        <ul class="border mt-24 radius-8 overflow-hidden">
          <li class="py-10 px-20 d-flex align-items-center justify-content-between gap-20 bg-neutral-50 border-bottom">
            <span class="text-primary-light fw-semibold">Name</span>
            <span class="text-primary-light fw-semibold">Amount</span>
          </li>
          <li class="py-10 px-20 d-flex align-items-center justify-content-between gap-20 border-bottom">
            <span class="text-primary-light">Base Salary</span>
            <span class="text-primary-light">$<span data-text="baseSalary">{{ number_format($baseSalary) }}</span></span>
          </li>
          <li class="py-10 px-20 d-flex align-items-center justify-content-between gap-20 border-bottom">
            <span class="text-primary-light">Overtime Pay</span>
            <span class="text-primary-light">$<span data-text="overtimePay">{{ number_format($overtimePay) }}</span></span>
          </li>
          <li class="py-10 px-20 d-flex align-items-center justify-content-between gap-20 border-bottom">
            <span class="text-primary-light">Bonuses</span>
            <span class="text-primary-light">$<span data-text="bonuses">{{ number_format($bonuses) }}</span></span>
          </li>
          <li class="py-10 px-20 d-flex align-items-center justify-content-between gap-20 border-bottom">
            <span class="text-primary-light">Gross Salary</span>
            <span class="text-primary-light">$<span data-text="grossSalary">{{ number_format($grossSalary) }}</span></span>
          </li>
          <li class="py-10 px-20 d-flex align-items-center justify-content-between gap-20 bg-neutral-50">
            <span class="text-primary-light fw-semibold text-lg">Total</span>
            <span class="text-primary-light fw-semibold text-lg">$<span data-text="total">{{ number_format($total) }}</span></span>
          </li>
        </ul>

        <div class="pt-28 ms-16 text-start">
          <p class="text-primary-light fw-medium mb-0">Payment type: <span data-text="paymentType">{{ $paymentType }}</span></p>
        </div>

        <div class="text-center mt-100-px">
          <h6 class="text-xl mb-4">Thanks</h6>
          <p class="text-secondary-light text-sm mb-0">
            If you need further assistance, please feel free to contact HR at
            <span class="fw-semibold text-primary-light">{{ $schoolName }}</span>
          </p>
        </div>

        <div class="text-center mt-100-px">
          <p class="text-secondary-light text-sm mb-0">
            Made by <span class="fw-semibold">Wowtheme7.</span>
          </p>
        </div>
      </div>
    </div>
  </div>
</div>
