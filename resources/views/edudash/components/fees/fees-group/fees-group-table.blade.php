@php
    $feesGroups ??= [
        ['id' => 1, 'name' => 'Class 1 (A) Fees', 'feesType' => 'May month fees, Admission fees, Exam fees', 'status' => 'Active'],
        ['id' => 2, 'name' => 'Class 2 (A) Fees', 'feesType' => 'May month fees, Admission fees, Exam fees', 'status' => 'Inactive'],
        ['id' => 3, 'name' => 'Class 3 (A) Fees', 'feesType' => 'May month fees, Admission fees, Exam fees', 'status' => 'Active'],
        ['id' => 4, 'name' => 'Class 4 (A) Fees', 'feesType' => 'May month fees, Admission fees, Exam fees', 'status' => 'Inactive'],
        ['id' => 5, 'name' => 'Class 5 (A) Fees', 'feesType' => 'May month fees, Admission fees, Exam fees', 'status' => 'Active'],
        ['id' => 6, 'name' => 'Class 6 (A) Fees', 'feesType' => 'May month fees, Admission fees, Exam fees', 'status' => 'Inactive'],
        ['id' => 7, 'name' => 'Class 7 (A) Fees', 'feesType' => 'May month fees, Admission fees, Exam fees', 'status' => 'Active'],
        ['id' => 8, 'name' => 'Class 8 (A) Fees', 'feesType' => 'May month fees, Admission fees, Exam fees', 'status' => 'Inactive'],
        ['id' => 9, 'name' => 'Class 9 (A) Fees', 'feesType' => 'May month fees, Admission fees, Exam fees', 'status' => 'Active'],
        ['id' => 10, 'name' => 'Class 10 (A) Fees', 'feesType' => 'May month fees, Admission fees, Exam fees', 'status' => 'Inactive'],
        ['id' => 11, 'name' => 'Class 11 (A) Fees', 'feesType' => 'May month fees, Admission fees, Exam fees', 'status' => 'Active'],
        ['id' => 12, 'name' => 'Class 12 (A) Fees', 'feesType' => 'May month fees, Admission fees, Exam fees', 'status' => 'Inactive'],
    ];
    $getStatusClass = fn ($status) => match ($status) {
        'Active' => 'bg-success-100 text-success-600',
        default => 'bg-danger-100 text-danger-600',
    };
@endphp

<div class="card h-100">
    <div class="card-body p-0 dataTable-wrapper">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-16 px-20 py-12 border-bottom border-neutral-200">
            <div class="d-flex flex-wrap align-items-center gap-16">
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
                                class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-10"
                                data-bs-toggle="modal" data-bs-target="#exampleModalView">
                                <i class="ri-file-3-line"></i>
                                PDF
                            </button>
                        </li>
                        <li>
                            <button type="button"
                                class="dropdown-item px-16 py-8 rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-10"
                                data-bs-toggle="modal" data-bs-target="#exampleModalEdit">
                                <i class="ri-file-excel-line"></i>
                                Excel
                            </button>
                        </li>
                    </ul>
                </div>
                <form class="navbar-search dt-search m-0">
                    <input type="text" class="dt-input bg-transparent radius-4" aria-controls="dataTable"
                        name="search" placeholder="Search...">
                    <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
                </form>
            </div>
            <div class="d-flex align-items-center gap-8 text-secondary-light">
                <span class="">Rows per page:</span>
                <div class="dt-length">
                    <select name="dataTable_length" aria-controls="dataTable"
                        class="dt-input form-control form-select">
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
                <table class="table bordered-table mb-0 data-table" id="dataTable" data-datatable data-nonsortable="4">
                    <thead>
                        <tr>
                            <th scope="col">
                                <div class="form-check style-check d-flex align-items-center">
                                    <input class="form-check-input" type="checkbox" data-select-all>
                                    <label class="form-check-label">S.L</label>
                                </div>
                            </th>
                            <th scope="col">Group Name</th>
                            <th scope="col">Fees Type</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($feesGroups as $index => $group)
                            <tr>
                                <td>
                                    <div class="form-check style-check d-flex align-items-center">
                                        <input class="form-check-input" type="checkbox" data-select-item value="{{ $group['id'] }}">
                                        <label class="form-check-label">{{ $index + 1 < 10 ? '0' . ($index + 1) : $index + 1 }}</label>
                                    </div>
                                </td>
                                <td>{{ $group['name'] }}</td>
                                <td>{{ $group['feesType'] }}</td>
                                <td>
                                    <span class="px-24 py-4 radius-4 fw-medium text-sm {{ $getStatusClass($group['status']) }}">
                                        {{ $group['status'] }}
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="text-primary-light text-xl"
                                            data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">
                                            <iconify-icon icon="tabler:dots-vertical"></iconify-icon>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-lg-end border p-12">
                                            <li>
                                                <button type="button"
                                                    class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6"
                                                    data-sidebar-open="edit" data-item="{{ json_encode($group) }}">
                                                    <i class="ri-edit-2-line"></i>
                                                    Edit
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button"
                                                    class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6"
                                                    data-bs-toggle="modal" data-bs-target="#deleteFeesGroupModal">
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
