<div class="breadcrumb d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
    <div class="">
        <h1 class="fw-semibold mb-4 h6 text-primary-light">Add New Guardian</h1>
        <div class="">
            <a href="{{ route('edudash.index') }}" class="text-secondary-light hover-text-primary hover-underline">Dashboard </a><a href="{{ route('edudash.guardian-list') }}" class="text-secondary-light hover-text-primary hover-underline d-none"> /
                guardian</a><span class="text-secondary-light">/ Add New Guardian</span>
        </div>
    </div>
    <a href="{{ route('edudash.add-new-guardian') }}" class="btn btn-primary-600 d-flex align-items-center gap-6 d-none">
        <span class="d-flex text-md">
            <i class="ri-add-large-line"></i>
        </span>
        Add Guardian
    </a>
</div>
