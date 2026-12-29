<div class="breadcrumb d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
    <div class="">
        <h1 class="fw-semibold mb-4 h6 text-primary-light">Edit Guardian</h1>
        <div class="">
            <a href="{{ route('edudash.index') }}" class="text-secondary-light hover-text-primary hover-underline">Dashboard </a><a href="{{ route('edudash.guardian-list') }}" class="text-secondary-light hover-text-primary hover-underline"> /
                guardian</a><span class="text-secondary-light">/ Edit Guardian</span>
        </div>
    </div>
    <!-- Button is hidden in HTML but keeping it here as per HTML possibly enabled later -->
    <a href="{{ route('edudash.add-new-guardian') }}" class="btn btn-primary-600 d-flex align-items-center gap-6 d-none">
        <span class="d-flex text-md">
            <i class="ri-add-large-line"></i>
        </span>
        Edit Guardian
    </a>
</div>
