<div class="edit-sidebar bg-white position-fixed end-0 top-0 h-100vh overflow-y-auto z-99 max-w-700-px w-100 translate-x-full duration-300" data-sidebar="edit" data-sidebar-class="active active-translate-0">
    <div class="px-20 py-12 border-bottom d-flex align-items-center justify-content-between gap-20">
        <h5 class="text-lg mb-0">Edit Class Room</h5>
        <button type="button" data-sidebar-close class="close-edit-sidebar text-danger-600 text-lg d-flex">
            <i class="ri-close-large-line"></i>
        </button>
    </div>
    <form action="#" class="d-flex flex-column p-20">
        <div class="row g-3">
            <div class="col-sm-12">
                <div class="">
                    <label for="roomNameEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Room Name</label>
                    <input type="text" class="form-control" id="roomNameEdit" placeholder="Enter Class Room name" data-field="roomNo">
                </div>
            </div>
             <div class="col-sm-12">
                <div class="">
                    <label for="roomCapacityEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Capacity</label>
                    <input type="text" class="form-control" id="roomCapacityEdit" placeholder="Enter room capacity" data-field="capacity">
                </div>
            </div>
            <div class="col-sm-12">
                <div class="">
                    <label for="roomStatusEdit" class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Status</label>
                    <select id="roomStatusEdit" class="form-control form-select" data-field="status">
                        <option value="" disabled>Select Status</option>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="col-12">
                <div class="d-flex align-items-center justify-content-center gap-3 mt-8">
                    <button type="button" class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-50 py-11 radius-8" data-sidebar-close>Cancel</button>
                    <button type="submit" class="btn btn-primary-600 border border-primary-600 text-md px-28 py-12 radius-8">Update</button>
                </div>
            </div>
        </div>
    </form>
</div>
