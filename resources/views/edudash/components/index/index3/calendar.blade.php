<div class="card h-100">
  <div class="card-body p-0">
    <div
      class="d-flex flex-wrap align-items-center justify-content-between px-20 py-16 border-bottom border-neutral-200">
      <h6 class="text-lg mb-0">Calendar</h6>
    </div>
    <div class="p-20">
      <div class="calendar style-big" data-calendar>
        <div class="calendar__header">
          <button type="button" class="calendar__arrow left" data-calendar-prev>
            <i class="ri-arrow-left-s-line"></i>
          </button>
          <p class="display text-md text-secondary-light fw-semibold mb-0" data-calendar-title></p>
          <button type="button" class="calendar__arrow right" data-calendar-next>
            <i class="ri-arrow-right-s-line"></i>
          </button>
        </div>

        <div class="calendar__week week">
          <div class="calendar__week-text">Su</div>
          <div class="calendar__week-text">Mo</div>
          <div class="calendar__week-text">Tu</div>
          <div class="calendar__week-text">We</div>
          <div class="calendar__week-text">Th</div>
          <div class="calendar__week-text">Fr</div>
          <div class="calendar__week-text">Sa</div>
        </div>
        <div class="days" data-calendar-days></div>
      </div>
    </div>
  </div>
</div>

@push('styles')
    <style>
        .calendar__week,
        .days {
          display: grid;
          grid-template-columns: repeat(7, 1fr);
          text-align: center;
          justify-items: center;
          align-items: center;
        }

        .days div {
          width: 35px;
          height: 35px;
          display: flex;
          align-items: center;
          justify-content: center;
          font-size: 14px;
          cursor: pointer;
          border-radius: 50%;
          margin: 5px 0;
        }

        .days div:hover:not(.current-date):not(:empty) {
          background-color: var(--neutral-200);
          color: var(--primary-600);
        }

        .current-date {
          background-color: var(--primary-600);
          color: white;
          border-radius: 50%;
        }
    </style>
@endpush
