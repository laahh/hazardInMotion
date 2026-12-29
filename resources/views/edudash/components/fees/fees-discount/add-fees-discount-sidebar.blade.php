<div class="my-sidebar bg-white position-fixed end-0 top-0 h-100vh overflow-y-auto z-99 max-w-700-px w-100 translate-x-full duration-300" data-sidebar="add" data-sidebar-class="active-translate-0 active" data-sidebar-reset>
    <div class="px-20 py-12 border-bottom d-flex align-items-center justify-content-between gap-20">
        <h5 class="text-lg mb-0">Add New Fees Discount</h5>
        <button type="button" class="close-my-sidebar text-danger-600 text-lg d-flex" data-sidebar-close>
            <i class="ri-close-large-line"></i>
        </button>
    </div>
    <form data-sidebar-submit data-required-message="Please fill all fields" class="d-flex flex-column p-20">
        <div class="row g-3">
            <div class="col-sm-12">
                <div class="">
                    <label for="groupName" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Group
                        Name
                    </label>
                    <input type="text" class="form-control" id="groupName" placeholder="Enter Group Name" name="name">
                </div>
            </div>
            <div class="col-sm-6">
                <div class="">
                    <label for="discountType"
                        class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Discount Type</label>
                    <select id="discountType" class="form-control form-select" name="type">
                        <option value="" disabled selected>Select Type</option>
                        <option value="Percentage">Percentage</option>
                    </select>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="">
                    <label for="discountValue"
                        class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Discount Value </label>
                    <input type="text" class="form-control" id="discountValue" placeholder="Ex: 10%" name="value">
                </div>
            </div>
            <div class="col-sm-12">
                <div class="">
                    <label for="discountStatus" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Status
                    </label>
                    <select id="discountStatus" class="form-control form-select" name="status">
                        <option value="" disabled selected>Select Status</option>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="col-12">
                <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
                    <button type="button"
                        class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-50 py-11 radius-8"
                        data-sidebar-close>
                        Cancel
                    </button>
                    <button type="submit"
                        class="btn btn-primary-600 border border-primary-600 text-md px-28 py-12 radius-8 max-w-156-px w-100">
                        Save
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
