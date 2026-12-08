<div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
    <div class="flex-grow-1">
        <h4 class="fs-18 fw-semibold m-0">{{ $attributes['pagetitle'] }}</h4>
    </div>

    <div class="text-end">
        <ol class="breadcrumb m-0 py-0">
            <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">{{ $attributes['title'] }}</a></li>
            <li class="breadcrumb-item active">{{ $attributes['pagetitle'] }}</li>
        </ol>
    </div>
</div>
