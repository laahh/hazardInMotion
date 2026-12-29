<div class="card h-100">
  <div class="card-body">
    <div class="p-20">
      <div class="calendar" data-calendar>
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
        <div class="days" data-calendar-days data-day-class="calendar__day" data-today-class="today"></div>
      </div>
    </div>
  </div>
</div>

@push('styles')
    <style>
        .calendar__day {
            width: 100%;
            text-align: center;
            padding: 10px 0;
            cursor: pointer;
            font-size: 14px;
            color: #6c757d;
        }
        .calendar__day:hover {
            background-color: #f8f9fa;
            border-radius: 50%;
            color: #0d6efd;
        }
        .calendar__day.today {
            background-color: #0d6efd;
            color: white;
            border-radius: 50%;
        }
        .days {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
        }
    </style>
@endpush
