@extends('edudash.layouts.app')

@php
    $plans ??= [
        [
            'title' => 'Basic',
            'subtitle' => 'For individuals',
            'price' => 99,
            'description' => 'Lorem ipsum dolor sit amet doloroli sitiol conse ctetur adipiscing elit.',
            'icon' => asset('edudash-assets/images/icons/price-icon1.png'),
            'isPopular' => false,
            'features' => ['All analytics features', 'Up to 250,000 tracked visits', 'Normal support', 'Up to 3 team members'],
        ],
        [
            'title' => 'Pro',
            'subtitle' => 'For startups',
            'price' => 199,
            'description' => 'Lorem ipsum dolor sit amet doloroli sitiol conse ctetur adipiscing elit.',
            'icon' => asset('edudash-assets/images/icons/price-icon2.png'),
            'isPopular' => true,
            'features' => ['All analytics features', 'Up to 250,000 tracked visits', 'Normal support', 'Up to 3 team members'],
        ],
        [
            'title' => 'Enterprise',
            'subtitle' => 'For big companies',
            'price' => 399,
            'description' => 'Lorem ipsum dolor sit amet doloroli sitiol conse ctetur adipiscing elit.',
            'icon' => asset('edudash-assets/images/icons/price-icon3.png'),
            'isPopular' => false,
            'features' => ['All analytics features', 'Up to 250,000 tracked visits', 'Normal support', 'Up to 3 team members'],
        ],
    ];
@endphp

@section('content')
    @include('edudash.components.subscription-plan.breadcrumb')

    <div class="mt-24">
      <div class="card h-100 p-0 radius-12 overflow-hidden mt-24">
        <div class="card-body p-40">
          <div class="row justify-content-center">
            <div class="col-xxl-10">
              <div class="text-center">
                <h4 class="mb-0">Simple, Transparent Pricing</h4>
              </div>

              <div class="pricing-tab">
                <div class="form-switch switch-primary d-flex align-items-center gap-3 mt-28 justify-content-center">
                  <label class="form-check-label line-height-1 fw-medium text-secondary-light" for="yes">Monthly</label>
                  <input
                    class="form-check-input choose-plan-input"
                    type="checkbox"
                    role="switch"
                    id="yes"
                    data-plan-switch
                  >
                  <label class="form-check-label line-height-1 fw-medium text-secondary-light" for="yes">Annually</label>
                </div>
              </div>

              <div class="row gy-4">
                @foreach ($plans as $plan)
                    <div class="col-xxl-4 col-sm-6">
                      <div
                        class="pricing-plan position-relative radius-24 overflow-hidden border {{ $plan['isPopular'] ? 'bg-primary-600 text-white z-1 featured-item' : 'bg-base' }}"
                      >
                        @if (!empty($plan['isPopular']))
                            <img src="{{ asset('edudash-assets/images/icons/pricing-shape.png') }}" alt="Image" class="position-absolute end-0 top-10 z-n1">
                        @endif
                        @if (!empty($plan['isPopular']))
                            <span class="bg-white bg-opacity-25 text-white radius-24 py-8 px-24 text-sm position-absolute end-0 top-0 z-1 rounded-start-top-0 rounded-end-bottom-0">Popular</span>
                        @endif

                        <div class="d-flex align-items-center gap-16">
                          <span
                            class="w-72-px h-72-px d-flex justify-content-center align-items-center radius-16 {{ $plan['isPopular'] ? 'bg-base' : 'bg-primary-50' }}"
                          >
                            <img src="{{ $plan['icon'] }}" alt="Image">
                          </span>
                          <div class="">
                            <span class="fw-medium text-md {{ $plan['isPopular'] ? 'text-white' : 'text-secondary-light' }}">{{ $plan['subtitle'] }}</span>
                            <h6 class="mb-0 {{ $plan['isPopular'] ? 'text-white' : '' }}">{{ $plan['title'] }}</h6>
                          </div>
                        </div>

                        <p class="mt-16 mb-0 mb-28 {{ $plan['isPopular'] ? 'text-white' : 'text-secondary-light' }}">{{ $plan['description'] }}</p>

                        <h3 class="mb-24 {{ $plan['isPopular'] ? 'text-white' : '' }}">
                          $<span class="price-range" data-monthly="{{ $plan['price'] }}" data-annually="{{ $plan['price'] * 10 }}">{{ $plan['price'] }}</span><span class="fw-medium text-md {{ $plan['isPopular'] ? 'text-white' : 'text-secondary-light' }}" data-monthly="/monthly" data-annually="/yearly">/monthly</span>
                        </h3>

                        <span class="mb-20 fw-medium">What's included</span>
                        <ul>
                          @foreach ($plan['features'] as $feature)
                              <li class="d-flex align-items-center gap-16 mb-16">
                                <span
                                  class="w-24-px h-24-px d-flex justify-content-center align-items-center rounded-circle {{ $plan['isPopular'] ? 'bg-white text-primary-600' : 'bg-primary-600' }}"
                                >
                                  <iconify-icon icon="iconamoon:check-light" class="text-lg {{ !$plan['isPopular'] ? 'text-white' : '' }}"></iconify-icon>
                                </span>
                                <span class="text-lg {{ $plan['isPopular'] ? 'text-white' : 'text-secondary-light' }}">{{ $feature }}</span>
                              </li>
                          @endforeach
                        </ul>

                        <button
                          type="button"
                          class="text-center text-sm btn-sm px-12 py-10 w-100 radius-8 mt-28 {{ $plan['isPopular'] ? 'bg-white text-primary-600 border border-white' : 'bg-primary-600 bg-hover-primary-700 text-white border border-primary-600' }}"
                          data-bs-toggle="modal" data-bs-target="#exampleModal"
                        >
                          Get started
                        </button>
                      </div>
                    </div>
                @endforeach
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const planSwitch = document.querySelector('[data-plan-switch]');
            planSwitch.addEventListener('change', () => {
                document.querySelectorAll('[data-monthly]').forEach((el) => {
                    el.textContent = planSwitch.checked ? el.dataset.annually : el.dataset.monthly;
                });
            });
        })();
    </script>
@endpush
