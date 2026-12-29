@php
    $mondayClasses ??= [
        ['className' => '1 (A)', 'subject' => 'Math', 'room' => '16', 'time' => '09:00 AM - 09:45 AM', 'headerClass' => 'bg-warning-100 text-warning-600'],
        ['className' => '2 (B)', 'subject' => 'English', 'room' => '10', 'time' => '09:50 AM - 10:35 AM', 'headerClass' => 'bg-info-100 text-info-600'],
        ['className' => '3 (A)', 'subject' => 'Science', 'room' => '22', 'time' => '10:40 AM - 11:25 AM', 'headerClass' => 'bg-success-100 text-success-600'],
        ['className' => '4 (C)', 'subject' => 'History', 'room' => '8', 'time' => '11:30 AM - 12:15 PM', 'headerClass' => 'bg-danger-100 text-danger-600'],
        ['className' => '5 (B)', 'subject' => 'CSE', 'room' => '25', 'time' => '12:20 PM - 01:05 PM', 'headerClass' => 'bg-primary-100 text-primary-600'],
    ];
    $tuesdayClasses ??= [
        ['className' => '1 (A)', 'subject' => 'Math', 'room' => '16', 'time' => '09:00 AM - 09:45 AM', 'headerClass' => 'bg-warning-100 text-warning-600'],
        ['className' => '2 (B)', 'subject' => 'English', 'room' => '10', 'time' => '09:50 AM - 10:35 AM', 'headerClass' => 'bg-info-100 text-info-600'],
        ['className' => '3 (A)', 'subject' => 'Science', 'room' => '22', 'time' => '10:40 AM - 11:25 AM', 'headerClass' => 'bg-success-100 text-success-600'],
        ['className' => '4 (C)', 'subject' => 'History', 'room' => '8', 'time' => '11:30 AM - 12:15 PM', 'headerClass' => 'bg-danger-100 text-danger-600'],
        ['className' => '5 (B)', 'subject' => 'CSE', 'room' => '25', 'time' => '12:20 PM - 01:05 PM', 'headerClass' => 'bg-primary-100 text-primary-600'],
    ];
    $wednesdayClasses ??= [
        ['className' => '1 (A)', 'subject' => 'Math', 'room' => '16', 'time' => '09:00 AM - 09:45 AM', 'headerClass' => 'bg-warning-100 text-warning-600'],
        ['className' => '2 (B)', 'subject' => 'English', 'room' => '10', 'time' => '09:50 AM - 10:35 AM', 'headerClass' => 'bg-info-100 text-info-600'],
        ['className' => '3 (A)', 'subject' => 'Science', 'room' => '22', 'time' => '10:40 AM - 11:25 AM', 'headerClass' => 'bg-success-100 text-success-600'],
        ['className' => '4 (C)', 'subject' => 'History', 'room' => '8', 'time' => '11:30 AM - 12:15 PM', 'headerClass' => 'bg-danger-100 text-danger-600'],
        ['className' => '5 (B)', 'subject' => 'CSE', 'room' => '25', 'time' => '12:20 PM - 01:05 PM', 'headerClass' => 'bg-primary-100 text-primary-600'],
    ];
    $thursdayClasses ??= [
        ['className' => '1 (A)', 'subject' => 'Math', 'room' => '16', 'time' => '09:00 AM - 09:45 AM', 'headerClass' => 'bg-warning-100 text-warning-600'],
        ['className' => '2 (B)', 'subject' => 'English', 'room' => '10', 'time' => '09:50 AM - 10:35 AM', 'headerClass' => 'bg-info-100 text-info-600'],
        ['className' => '3 (A)', 'subject' => 'Science', 'room' => '22', 'time' => '10:40 AM - 11:25 AM', 'headerClass' => 'bg-success-100 text-success-600'],
        ['className' => '4 (C)', 'subject' => 'History', 'room' => '8', 'time' => '11:30 AM - 12:15 PM', 'headerClass' => 'bg-danger-100 text-danger-600'],
        ['className' => '5 (B)', 'subject' => 'CSE', 'room' => '25', 'time' => '12:20 PM - 01:05 PM', 'headerClass' => 'bg-primary-100 text-primary-600'],
    ];
@endphp

<div class="shadow-1 radius-12 bg-base h-100 overflow-hidden">
  <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
    <h6 class="text-lg fw-semibold mb-0">Class Routine </h6>
  </div>
  <div class="card-body p-20 d-flex flex-column gap-20">
    <div class="overflow-x-auto d-flex scroll-sm pb-8">
      <!-- Monday -->
      <div class="d-flex gap-16 flex-shrink-0 flex-grow-1">
        <div class="flex-grow-1">
          <h6 class="text-md mb-8">Monday</h6>
          <div class="d-flex flex-column gap-16">
            @foreach ($mondayClasses as $cls)
                <div class="border radius-8 overflow-hidden">
                  <h6 class="text-sm fw-semibold py-10 px-16 text-center mb-0 {{ $cls['headerClass'] }}">
                    Class: {{ $cls['className'] }}
                  </h6>
                  <div class="px-10 py-16 d-flex flex-column gap-10">
                    <div class="d-flex align-items-center gap-8">
                      <span class="d-flex line-height-1 text-secondary-light text-lg">
                        <i class="ri-book-open-line"></i>
                      </span>
                      <div class="text-primary-light text-sm d-flex">
                        <span class="w-64-px flex-shrink-0"> Subject </span>
                        <span class="flex-grow-1">: {{ $cls['subject'] }}</span>
                      </div>
                    </div>
                    <div class="d-flex align-items-center gap-8">
                      <span class="d-flex line-height-1 text-secondary-light text-lg">
                        <i class="ri-building-4-line"></i>
                      </span>
                      <div class="text-primary-light text-sm d-flex">
                        <span class="w-64-px flex-shrink-0"> Room No </span>
                        <span class="flex-grow-1">: {{ $cls['room'] }}</span>
                      </div>
                    </div>
                    <div class="d-flex align-items-center gap-8">
                      <span class="d-flex line-height-1 text-secondary-light text-lg">
                        <i class="ri-time-line"></i>
                      </span>
                      <div class="text-primary-light text-sm d-flex">
                        <span class="flex-grow-1">{{ $cls['time'] }}</span>
                      </div>
                    </div>
                  </div>
                </div>
            @endforeach
          </div>
        </div>

        <!-- Tuesday -->
        <div class="flex-grow-1">
          <h6 class="text-md mb-8">Tuesday</h6>
          <div class="d-flex flex-column gap-16">
            @foreach ($tuesdayClasses as $cls)
                <div class="border radius-8 overflow-hidden">
                  <h6 class="text-sm fw-semibold py-10 px-16 text-center mb-0 {{ $cls['headerClass'] }}">
                    Class: {{ $cls['className'] }}
                  </h6>
                  <div class="px-10 py-16 d-flex flex-column gap-10">
                    <div class="d-flex align-items-center gap-8">
                      <span class="d-flex line-height-1 text-secondary-light text-lg">
                        <i class="ri-book-open-line"></i>
                      </span>
                      <div class="text-primary-light text-sm d-flex">
                        <span class="w-64-px flex-shrink-0"> Subject </span>
                        <span class="flex-grow-1">: {{ $cls['subject'] }}</span>
                      </div>
                    </div>
                    <div class="d-flex align-items-center gap-8">
                      <span class="d-flex line-height-1 text-secondary-light text-lg">
                        <i class="ri-building-4-line"></i>
                      </span>
                      <div class="text-primary-light text-sm d-flex">
                        <span class="w-64-px flex-shrink-0"> Room No </span>
                        <span class="flex-grow-1">: {{ $cls['room'] }}</span>
                      </div>
                    </div>
                    <div class="d-flex align-items-center gap-8">
                      <span class="d-flex line-height-1 text-secondary-light text-lg">
                        <i class="ri-time-line"></i>
                      </span>
                      <div class="text-primary-light text-sm d-flex">
                        <span class="flex-grow-1">{{ $cls['time'] }}</span>
                      </div>
                    </div>
                  </div>
                </div>
            @endforeach
          </div>
        </div>

        <!-- Wednesday -->
         <div class="flex-grow-1">
          <h6 class="text-md mb-8">Wednesday</h6>
          <div class="d-flex flex-column gap-16">
            @foreach ($wednesdayClasses as $cls)
                <div class="border radius-8 overflow-hidden">
                  <h6 class="text-sm fw-semibold py-10 px-16 text-center mb-0 {{ $cls['headerClass'] }}">
                    Class: {{ $cls['className'] }}
                  </h6>
                  <div class="px-10 py-16 d-flex flex-column gap-10">
                    <div class="d-flex align-items-center gap-8">
                      <span class="d-flex line-height-1 text-secondary-light text-lg">
                        <i class="ri-book-open-line"></i>
                      </span>
                      <div class="text-primary-light text-sm d-flex">
                        <span class="w-64-px flex-shrink-0"> Subject </span>
                        <span class="flex-grow-1">: {{ $cls['subject'] }}</span>
                      </div>
                    </div>
                    <div class="d-flex align-items-center gap-8">
                      <span class="d-flex line-height-1 text-secondary-light text-lg">
                        <i class="ri-building-4-line"></i>
                      </span>
                      <div class="text-primary-light text-sm d-flex">
                        <span class="w-64-px flex-shrink-0"> Room No </span>
                        <span class="flex-grow-1">: {{ $cls['room'] }}</span>
                      </div>
                    </div>
                    <div class="d-flex align-items-center gap-8">
                      <span class="d-flex line-height-1 text-secondary-light text-lg">
                        <i class="ri-time-line"></i>
                      </span>
                      <div class="text-primary-light text-sm d-flex">
                        <span class="flex-grow-1">{{ $cls['time'] }}</span>
                      </div>
                    </div>
                  </div>
                </div>
            @endforeach
          </div>
        </div>

         <!-- Thursday -->
         <div class="flex-grow-1">
          <h6 class="text-md mb-8">Thursday</h6>
          <div class="d-flex flex-column gap-16">
            @foreach ($thursdayClasses as $cls)
                <div class="border radius-8 overflow-hidden">
                  <h6 class="text-sm fw-semibold py-10 px-16 text-center mb-0 {{ $cls['headerClass'] }}">
                    Class: {{ $cls['className'] }}
                  </h6>
                  <div class="px-10 py-16 d-flex flex-column gap-10">
                    <div class="d-flex align-items-center gap-8">
                      <span class="d-flex line-height-1 text-secondary-light text-lg">
                        <i class="ri-book-open-line"></i>
                      </span>
                      <div class="text-primary-light text-sm d-flex">
                        <span class="w-64-px flex-shrink-0"> Subject </span>
                        <span class="flex-grow-1">: {{ $cls['subject'] }}</span>
                      </div>
                    </div>
                    <div class="d-flex align-items-center gap-8">
                      <span class="d-flex line-height-1 text-secondary-light text-lg">
                        <i class="ri-building-4-line"></i>
                      </span>
                      <div class="text-primary-light text-sm d-flex">
                        <span class="w-64-px flex-shrink-0"> Room No </span>
                        <span class="flex-grow-1">: {{ $cls['room'] }}</span>
                      </div>
                    </div>
                    <div class="d-flex align-items-center gap-8">
                      <span class="d-flex line-height-1 text-secondary-light text-lg">
                        <i class="ri-time-line"></i>
                      </span>
                      <div class="text-primary-light text-sm d-flex">
                        <span class="flex-grow-1">{{ $cls['time'] }}</span>
                      </div>
                    </div>
                  </div>
                </div>
            @endforeach
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
