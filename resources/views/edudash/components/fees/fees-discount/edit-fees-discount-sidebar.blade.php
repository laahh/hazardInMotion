<div class="edit-sidebar bg-white position-fixed end-0 top-0 h-100vh overflow-y-auto z-99 max-w-700-px w-100 translate-x-full duration-300" data-sidebar="edit" data-sidebar-class="active-translate-0 active">
    <div class="px-20 py-12 border-bottom d-flex align-items-center justify-content-between gap-20">
        <h5 class="text-lg mb-0">Edit Fees Discount</h5>
        <button type="button" class="close-edit-sidebar text-danger-600 text-lg d-flex" data-sidebar-close>
            <i class="ri-close-large-line"></i>
        </button>
    </div>
    <form data-sidebar-submit data-required-message="Please fill all fields" class="d-flex flex-column p-20">
        <div class="row g-3">
           <div class="col-sm-12">
                <div class="">
                    <label for="editGroupName" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Group
                        Name
                    </label>
                    <input type="text" class="form-control" id="editGroupName" placeholder="Enter Group Name" name="name" data-field="name">
                </div>
            </div>
            <div class="col-sm-6">
                <div class="">
                    <label for="editDiscountType"
                        class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Discount Type</label>
                    <select id="editDiscountType" class="form-control form-select" name="type" data-field="type">
                        <option value="" disabled selected>Select Type</option>
                        <option value="Percentage">Percentage</option>
                    </select>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="">
                    <label for="editDiscountValue"
                        class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Discount Value </label>
                    <input type="text" class="form-control" id="editDiscountValue" placeholder="Ex: 10%" name="value" data-field="value">
                </div>
            </div>
            <div class="col-sm-12">
                <div class="">
                    <label for="editDiscountStatus" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Status
                    </label>
                    <select id="editDiscountStatus" class="form-control form-select" name="status" data-field="status">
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
                        class="btn btn-primary-600 border border-primary-600 text-md px-28 py-12 radius-8">
                        Update
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
