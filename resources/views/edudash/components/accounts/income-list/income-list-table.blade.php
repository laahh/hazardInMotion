@php
    $incomeList ??= [
        [
            'id' => 1,
            'invoice' => '1001',
            'name' => 'Tuition Fees',
            'description' => 'Monthly tuition fee collection',
            'incomeHead' => 'Tuition',
            'paymentType' => 'Cash',
            'amount' => '1,500',
            'date' => '05 Jan 2024',
            'selected' => false,
        ],
        [
            'id' => 2,
            'invoice' => '1002',
            'name' => 'Sports Fund',
            'description' => 'Football tournament registration fees',
            'incomeHead' => 'Sports',
            'paymentType' => 'Online',
            'amount' => '420',
            'date' => '12 Jan 2024',
            'selected' => false,
        ],
        [
            'id' => 3,
            'invoice' => '1003',
            'name' => 'Exam Fees',
            'description' => 'Mid-term exam fee collection',
            'incomeHead' => 'Examination',
            'paymentType' => 'Bank Transfer',
            'amount' => '1,200',
            'date' => '20 Jan 2024',
            'selected' => false,
        ],
        [
            'id' => 4,
            'invoice' => '1004',
            'name' => 'Admission',
            'description' => 'New student admission fees',
            'incomeHead' => 'Admission',
            'paymentType' => 'Cheque',
            'amount' => '2,500',
            'date' => '03 Feb 2024',
            'selected' => false,
        ],
        [
            'id' => 5,
            'invoice' => '1005',
            'name' => 'Science Lab',
            'description' => 'Lab maintenance fund collection',
            'incomeHead' => 'Laboratory',
            'paymentType' => 'Cash',
            'amount' => '780',
            'date' => '14 Feb 2024',
            'selected' => false,
        ],
        [
            'id' => 6,
            'invoice' => '1006',
            'name' => 'Donation',
            'description' => 'Alumni donation for scholarship',
            'incomeHead' => 'Donation',
            'paymentType' => 'Online',
            'amount' => '5,000',
            'date' => '28 Feb 2024',
            'selected' => false,
        ],
        [
            'id' => 7,
            'invoice' => '1007',
            'name' => 'Library Sale',
            'description' => 'Sale of old library books',
            'incomeHead' => 'Library',
            'paymentType' => 'Cash',
            'amount' => '350',
            'date' => '03 Mar 2024',
            'selected' => false,
        ],
        [
            'id' => 8,
            'invoice' => '1008',
            'name' => 'Transport Fees',
            'description' => 'Monthly bus service collection',
            'incomeHead' => 'Transport',
            'paymentType' => 'Cash',
            'amount' => '980',
            'date' => '12 Mar 2024',
            'selected' => false,
        ],
        [
            'id' => 9,
            'invoice' => '1009',
            'name' => 'Event Income',
            'description' => 'Annual cultural program tickets',
            'incomeHead' => 'Event',
            'paymentType' => 'Online',
            'amount' => '2,300',
            'date' => '22 Mar 2024',
            'selected' => false,
        ],
        [
            'id' => 10,
            'invoice' => '1010',
            'name' => 'Miscellaneous',
            'description' => 'Other small income sources',
            'incomeHead' => 'General',
            'paymentType' => 'Cash',
            'amount' => '250',
            'date' => '30 Mar 2024',
            'selected' => false,
        ],
    ];
@endphp

<div class="card h-100">
  <div class="card-body p-0 dataTable-wrapper">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-16 px-20 py-12 border-bottom border-neutral-200">
      <div class="d-flex flex-wrap align-items-center gap-16">
        <!-- Export Dropdown -->
        <div class="dropdown">
          <button type="button"
            class="px-12 py-5-px border border-neutral-300 radius-8 d-flex align-items-center gap-20"
            data-bs-toggle="dropdown" aria-expanded="false">
            <span class="d-flex align-items-center gap-1 text-secondary-light text-sm">
              <i class="ri-file-upload-line text-md line-height-1"></i>
              Export
            </span>
            <span class="">
              <i class="ri-arrow-down-s-line"></i>
            </span>
          </button>
          <ul class="dropdown-menu p-12 border bg-base shadow">
            <li>
              <button type="button"
                class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-10">
                <i class="ri-file-3-line"></i>
                PDF
              </button>
            </li>
            <li>
              <button type="button"
                class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-10">
                <i class="ri-file-excel-line"></i>
                Excel
              </button>
            </li>
          </ul>
        </div>

        <!-- Search -->
        <form class="navbar-search dt-search m-0">
          <input type="text" class="dt-input bg-transparent radius-4" aria-controls="dataTable"
            name="search" placeholder="Search...">
          <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
        </form>
      </div>

      <div class="d-flex align-items-center gap-8 text-secondary-light">
        <span class="">Rows per page:</span>
        <div class="dt-length">
          <select name="dataTable_length" aria-controls="dataTable" class="dt-input form-control form-select">
            <option value="5">5</option>
            <option value="10" selected>10</option>
            <option value="25">25</option>
            <option value="50">50</option>
            <option value="100">100</option>
          </select>
        </div>
      </div>
    </div>

    <div class="p-0">
      <div class="table-responsive">
        <table class="table bordered-table mb-0 data-table" id="dataTable" data-datatable data-nonsortable="0,8">
          <thead>
            <tr>
              <th scope="col">
                <div class="form-check style-check d-flex align-items-center">
                  <input class="form-check-input" type="checkbox" data-select-all>
                  <label class="form-check-label">S.L</label>
                </div>
              </th>
              <th scope="col">Invoice</th>
              <th scope="col">Name</th>
              <th scope="col">Description</th>
              <th scope="col">Income Head</th>
              <th scope="col">Payment Type</th>
              <th scope="col">Amount</th>
              <th scope="col">Date</th>
              <th scope="col">Action</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($incomeList as $index => $income)
                <tr>
                  <td>
                    <div class="form-check style-check d-flex align-items-center">
                      <input class="form-check-input" type="checkbox" data-select-item>
                      <label class="form-check-label">{{ $index + 1 < 10 ? '0' . ($index + 1) : $index + 1 }}</label>
                    </div>
                  </td>
                  <td>{{ $income['invoice'] }}</td>
                  <td>{{ $income['name'] }}</td>
                  <td>{{ $income['description'] }}</td>
                  <td>{{ $income['incomeHead'] }}</td>
                  <td>{{ $income['paymentType'] }}</td>
                  <td>${{ $income['amount'] }}</td>
                  <td>{{ $income['date'] }}</td>
                  <td>
                    <div class="btn-group">
                      <button type="button" class="text-primary-light text-xl" data-bs-toggle="dropdown"
                        data-bs-display="static" aria-expanded="false">
                        <iconify-icon icon="tabler:dots-vertical"></iconify-icon>
                      </button>
                      <ul class="dropdown-menu dropdown-menu-lg-end border p-12">
                        <li>
                          <button type="button"
                            class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6"
                            data-sidebar-open="edit" data-item="{{ json_encode($income) }}">
                            <i class="ri-edit-2-line"></i>
                            Edit
                          </button>
                        </li>
                        <li>
                          <button
                            class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6"
                            type="button" data-delete-open="#deleteModal">
                            <i class="ri-delete-bin-6-line"></i>
                            Delete
                          </button>
                        </li>
                      </ul>
                    </div>
                  </td>
                </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog modal-dialog-centered max-w-340-px">
    <div class="modal-content radius-16 bg-base">
      <div class="modal-body pt-32 px-36 pb-24 text-center">
        <span class="mb-16 fs-1 line-height-1 text-danger">
          <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
        </span>
        <h6 class="text-lg fw-semibold text-primary-light mb-0">Are you sure you want to delete this income?</h6>
        <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
          <button type="reset"
            class="flex-grow-1 border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-24 py-11 radius-8"
            data-bs-dismiss="modal">
            Cancel
          </button>
          <button type="button"
            class="flex-grow-1 btn btn-primary-600 border border-primary-600 text-md px-16 py-12 radius-8"
            data-bs-dismiss="modal" data-delete-confirm>
            Yes, Delete
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
