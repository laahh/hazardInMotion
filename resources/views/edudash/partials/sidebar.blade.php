@php
    // menandai menu halaman yang sedang dibuka
    $isRoute = fn ($name) => request()->routeIs('edudash.' . $name);
@endphp

<div class="overlay bg-black bg-opacity-50 w-100 h-100 position-fixed z-9 visibility-hidden opacity-0 duration-300"></div>
<aside class="sidebar" style="z-index: 999">
  <button type="button" class="sidebar-close-btn">
    <iconify-icon icon="radix-icons:cross-2"></iconify-icon>
  </button>
  <div class="">
    <div class="sidebar-logo d-flex align-items-center justify-content-between">
      <a href="{{ route('edudash.index') }}" class="">
        <img src="{{ asset('edudash-assets/images/logo.png') }}" alt="site logo" class="light-logo">
        <img src="{{ asset('edudash-assets/images/logo-light.png') }}" alt="site logo" class="dark-logo">
        <img src="{{ asset('edudash-assets/images/logo-icon.png') }}" alt="site logo" class="logo-icon">
      </a>
      <button type="button" class="text-xxl d-xl-flex d-none line-height-1 sidebar-toggle text-neutral-500"
        aria-label="Collapse Sidebar">
        <i class="ri-contract-left-line"></i>
      </button>
    </div>
  </div>
  <!-- User Info start -->
  <div class="mx-16 py-12">
    <div class="dropdown profile-dropdown">
      <button type="button"
        class="profile-dropdown__button d-flex align-items-center justify-content-between p-10 w-100 overflow-hidden bg-neutral-50 radius-12"
        data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">
        <span class="d-flex align-items-start gap-10">
          <img src="{{ asset('edudash-assets/images/thumbs/leave-request-img2.png') }}" alt="Thumbnail"
            class="w-40-px h-40-px rounded-circle object-fit-cover flex-shrink-0">
          <span class="profile-dropdown__contents">
            <span class="h6 mb-0 text-md d-block text-primary-light">Jone Copper</span>
            <span class="text-secondary-light text-sm mb-0 d-block">Admin</span>
          </span>
        </span>
        <span class="profile-dropdown__icon pe-8 text-xl d-flex line-height-1">
          <i class="ri-arrow-right-s-line"></i>
        </span>
      </button>
      <ul class="dropdown-menu dropdown-menu-lg-end border p-12">
        <li>
          <a href="{{ route('edudash.student-details') }}"
            class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6">
            <i class="ri-user-3-line"></i>
            My Profile
          </a>
        </li>
        <li>
          <a href="{{ route('edudash.general') }}"
            class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6">
            <i class="ri-settings-3-line"></i>
            Setting
          </a>
        </li>
        <li>
          <a href="{{ route('edudash.login') }}"
            class="dropdown-item rounded text-secondary-light bg-hover-neutral-200 text-hover-neutral-900 d-flex align-items-center gap-2 py-6">
            <i class="ri-shut-down-line"></i>
            Log Out
          </a>
        </li>
      </ul>
    </div>
  </div>
  <!-- User Info end -->
  <div class="sidebar-menu-area">
    <ul class="sidebar-menu" id="sidebar-menu">
      <li class="dropdown">
        <a href="javascript:void(0)">
          <i class="ri-home-4-line"></i>
          <span>Dashboard </span>
        </a>
        <ul class="sidebar-submenu">
          <li>
            <a href="{{ route('edudash.index') }}" @class(['router-link-active router-link-exact-active' => $isRoute('index')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              School
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.index-2') }}" @class(['router-link-active router-link-exact-active' => $isRoute('index-2')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Student
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.index-3') }}" @class(['router-link-active router-link-exact-active' => $isRoute('index-3')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Teacher
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.index-4') }}" @class(['router-link-active router-link-exact-active' => $isRoute('index-4')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Parent
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.index-5') }}" @class(['router-link-active router-link-exact-active' => $isRoute('index-5')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              LMS
            </a>
          </li>
        </ul>
      </li>
      <li class="dropdown">
        <a href="javascript:void(0)">
          <i class="ri-graduation-cap-line"></i>
          <span>Students</span>
        </a>
        <ul class="sidebar-submenu">
          <li>
            <a href="{{ route('edudash.add-new-student') }}" @class(['router-link-active router-link-exact-active' => $isRoute('add-new-student')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Add New Student
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.student-list') }}" @class(['router-link-active router-link-exact-active' => $isRoute('student-list')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Student List
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.suspended-student') }}" @class(['router-link-active router-link-exact-active' => $isRoute('suspended-student')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Suspend Student
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.student-category') }}" @class(['router-link-active router-link-exact-active' => $isRoute('student-category')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Student Categories
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.edit-student') }}" @class(['router-link-active router-link-exact-active' => $isRoute('edit-student')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Edit Student
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.student-details') }}" @class(['router-link-active router-link-exact-active' => $isRoute('student-details')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Student Details
            </a>
          </li>
        </ul>
      </li>
      <li class="dropdown">
        <a href="javascript:void(0)">
          <i class="ri-user-follow-line"></i>
          <span>Teachers</span>
        </a>
        <ul class="sidebar-submenu">
          <li>
            <a href="{{ route('edudash.add-new-teacher') }}" @class(['router-link-active router-link-exact-active' => $isRoute('add-new-teacher')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Add New Teacher
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.teacher-list') }}" @class(['router-link-active router-link-exact-active' => $isRoute('teacher-list')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Teacher List
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.edit-teacher') }}" @class(['router-link-active router-link-exact-active' => $isRoute('edit-teacher')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Edit Teacher
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.teacher-details') }}" @class(['router-link-active router-link-exact-active' => $isRoute('teacher-details')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Teacher Details
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.teacher-timetable') }}" @class(['router-link-active router-link-exact-active' => $isRoute('teacher-timetable')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Teacher Timetable
            </a>
          </li>
        </ul>
      </li>
      <li class="dropdown">
        <a href="javascript:void(0)">
          <i class="ri-account-circle-line"></i>
          <span>Guardian</span>
        </a>
        <ul class="sidebar-submenu">
          <li>
            <a href="{{ route('edudash.add-new-guardian') }}" @class(['router-link-active router-link-exact-active' => $isRoute('add-new-guardian')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Add New Guardians
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.guardian-list') }}" @class(['router-link-active router-link-exact-active' => $isRoute('guardian-list')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Guardians List
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.edit-guardian') }}" @class(['router-link-active router-link-exact-active' => $isRoute('edit-guardian')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Edit Guardian
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.guardian-details') }}" @class(['router-link-active router-link-exact-active' => $isRoute('guardian-details')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Guardian Details
            </a>
          </li>
        </ul>
      </li>
      <li class="dropdown">
        <a href="javascript:void(0)">
          <i class="ri-list-view"></i>
          <span>Classes</span>
        </a>
        <ul class="sidebar-submenu">
          <li>
            <a href="{{ route('edudash.section-list') }}" @class(['router-link-active router-link-exact-active' => $isRoute('section-list')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Section
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.subject-list') }}" @class(['router-link-active router-link-exact-active' => $isRoute('subject-list')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Subjects
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.class-list') }}" @class(['router-link-active router-link-exact-active' => $isRoute('class-list')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Class List
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.class-room-list') }}" @class(['router-link-active router-link-exact-active' => $isRoute('class-room-list')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Class Room
            </a>
          </li>
        </ul>
      </li>
      <li class="dropdown">
        <a href="javascript:void(0)">
          <i class="ri-shield-check-line"></i>
          <span>Program Safety</span>
        </a>
        <ul class="sidebar-submenu">
          <li>
            <a href="{{ route('edudash.pengawasan-safety') }}" @class(['router-link-active router-link-exact-active' => $isRoute('pengawasan-safety')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Pengawasan Safety
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.performance-bearc') }}" @class(['router-link-active router-link-exact-active' => $isRoute('performance-bearc')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Performance BeARC
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.bewell') }}" @class(['router-link-active router-link-exact-active' => $isRoute('bewell')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              BeWELL
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.evaluasi-investigasi') }}" @class(['router-link-active router-link-exact-active' => $isRoute('evaluasi-investigasi')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Evaluasi Investigasi
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.evaluasi-tbc') }}" @class(['router-link-active router-link-exact-active' => $isRoute('evaluasi-tbc')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Evaluasi TBC
            </a>
          </li>
        </ul>
      </li>
      <li class="dropdown">
        <a href="javascript:void(0)">
          <i class="ri-money-dollar-circle-line"></i>
          <span>Fees Collection</span>
        </a>
        <ul class="sidebar-submenu">
          <li>
            <a href="{{ route('edudash.fees-collect') }}" @class(['router-link-active router-link-exact-active' => $isRoute('fees-collect')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Fees Collect
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.fees-type') }}" @class(['router-link-active router-link-exact-active' => $isRoute('fees-type')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Fees Type
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.fees-group') }}" @class(['router-link-active router-link-exact-active' => $isRoute('fees-group')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Fees Group
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.fees-discount') }}" @class(['router-link-active router-link-exact-active' => $isRoute('fees-discount')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Fees Discount
            </a>
          </li>
        </ul>
      </li>
      <li class="dropdown">
        <a href="javascript:void(0)">
          <i class="ri-calendar-check-line"></i>
          <span>Attendance</span>
        </a>
        <ul class="sidebar-submenu">
          <li>
            <a href="{{ route('edudash.student-attendance') }}" @class(['router-link-active router-link-exact-active' => $isRoute('student-attendance')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Student Attendance
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.teacher-attendance') }}" @class(['router-link-active router-link-exact-active' => $isRoute('teacher-attendance')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Teacher Attendance
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.employee-attendance') }}" @class(['router-link-active router-link-exact-active' => $isRoute('employee-attendance')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Employee Attendance
            </a>
          </li>
        </ul>
      </li>
      <li class="dropdown">
        <a href="javascript:void(0)">
          <i class="ri-time-line"></i>
          <span>Leaves</span>
        </a>
        <ul class="sidebar-submenu">
          <li>
            <a href="{{ route('edudash.leave-types') }}" @class(['router-link-active router-link-exact-active' => $isRoute('leave-types')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Leave Types
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.leave-request') }}" @class(['router-link-active router-link-exact-active' => $isRoute('leave-request')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Leave Request
            </a>
          </li>
        </ul>
      </li>
      <li>
        <a href="{{ route('edudash.certificate') }}" @class(['router-link-active router-link-exact-active' => $isRoute('certificate')])>
          <i class="ri-home-4-line"></i>
          <span>Certificate </span>
        </a>
      </li>
      <li class="dropdown">
        <a href="javascript:void(0)">
          <i class="ri-book-2-line"></i>
          <span>Library</span>
        </a>
        <ul class="sidebar-submenu">
          <li>
            <a href="{{ route('edudash.books-list') }}" @class(['router-link-active router-link-exact-active' => $isRoute('books-list')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Books List
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.members-list') }}" @class(['router-link-active router-link-exact-active' => $isRoute('members-list')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Members List
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.member-details') }}" @class(['router-link-active router-link-exact-active' => $isRoute('member-details')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Members Details
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.issue-return') }}" @class(['router-link-active router-link-exact-active' => $isRoute('issue-return')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Issue Return
            </a>
          </li>
        </ul>
      </li>
      <li class="dropdown">
        <a href="javascript:void(0)">
          <i class="ri-money-dollar-circle-line"></i>
          <span>Accounts</span>
        </a>
        <ul class="sidebar-submenu">
          <li>
            <a href="{{ route('edudash.income-head') }}" @class(['router-link-active router-link-exact-active' => $isRoute('income-head')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Income Head
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.income-list') }}" @class(['router-link-active router-link-exact-active' => $isRoute('income-list')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Income List
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.expense-head') }}" @class(['router-link-active router-link-exact-active' => $isRoute('expense-head')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Expense Head
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.expense-list') }}" @class(['router-link-active router-link-exact-active' => $isRoute('expense-list')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Expense List
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.transaction') }}" @class(['router-link-active router-link-exact-active' => $isRoute('transaction')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Transaction
            </a>
          </li>
        </ul>
      </li>
      <li class="dropdown">
        <a href="javascript:void(0)">
          <i class="ri-user-settings-line"></i>
          <span>HRM</span>
        </a>
        <ul class="sidebar-submenu">
          <li>
            <a href="{{ route('edudash.employee-list') }}" @class(['router-link-active router-link-exact-active' => $isRoute('employee-list')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Employee List
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.employee-details') }}" @class(['router-link-active router-link-exact-active' => $isRoute('employee-details')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Employee Details
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.add-new-employee') }}" @class(['router-link-active router-link-exact-active' => $isRoute('add-new-employee')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Add New Employee
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.payroll') }}" @class(['router-link-active router-link-exact-active' => $isRoute('payroll')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Payroll
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.designation') }}" @class(['router-link-active router-link-exact-active' => $isRoute('designation')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Designation
            </a>
          </li>
          <li>
            <a href="{{ route('edudash.department') }}" @class(['router-link-active router-link-exact-active' => $isRoute('department')])>
              <i class="ri-circle-fill circle-icon w-auto"></i>
              Department
            </a>
          </li>
        </ul>
      </li>
      <li>
        <a href="{{ route('edudash.notice-board') }}" @class(['router-link-active router-link-exact-active' => $isRoute('notice-board')])>
          <i class="ri-booklet-line"></i>
          <span>Notice Board </span>
        </a>
      </li>
      <li>
        <a href="{{ route('edudash.event') }}" @class(['router-link-active router-link-exact-active' => $isRoute('event')])>
          <i class="ri-calendar-event-line"></i>
          <span>Event </span>
        </a>
      </li>
      <li>
        <a href="{{ route('edudash.message') }}" @class(['router-link-active router-link-exact-active' => $isRoute('message')])>
          <i class="ri-message-2-line"></i>
          <span>Message </span>
        </a>
      </li>
      <li>
        <a href="{{ route('edudash.subscription-plan') }}" @class(['router-link-active router-link-exact-active' => $isRoute('subscription-plan')])>
          <i class="ri-price-tag-3-line"></i>
          <span>Subscription Plan </span>
        </a>
      </li>
      <li>
        <a href="{{ route('edudash.role-access') }}" @class(['router-link-active router-link-exact-active' => $isRoute('role-access')])>
          <i class="ri-macbook-line"></i>
          <span>Role & Access</span>
        </a>
      </li>
       <li class="dropdown">
      <a href="javascript:void(0)">
        <i class="ri-shield-check-line"></i>
        <span>Authentication</span>
      </a>
      <ul class="sidebar-submenu">
        <li>
          <a href="{{ route('edudash.login') }}" @class(['router-link-active router-link-exact-active' => $isRoute('login')])><i class="ri-circle-fill circle-icon text-primary-600 w-auto"></i> Login</a>
        </li>
        <li>
          <a href="{{ route('edudash.register') }}" @class(['router-link-active router-link-exact-active' => $isRoute('register')])><i class="ri-circle-fill circle-icon text-warning-main w-auto"></i> Register</a>
        </li>
      </ul>
    </li>
    <li>
      <a href="{{ route('edudash.assign-role-plan') }}" @class(['router-link-active router-link-exact-active' => $isRoute('assign-role-plan')])>
        <i class="ri-user-follow-line"></i>
        <span>Assign Role</span>
      </a>
    </li>
    <li class="dropdown">
      <a href="javascript:void(0)">
        <i class="ri-user-settings-line"></i>
        <span>Settings</span>
      </a>
      <ul class="sidebar-submenu">
        <li>
          <a href="{{ route('edudash.general') }}" @class(['router-link-active router-link-exact-active' => $isRoute('general')])>
            <i class="ri-circle-fill circle-icon w-auto"></i>
            General
          </a>
        </li>
        <li>
          <a href="{{ route('edudash.notification') }}" @class(['router-link-active router-link-exact-active' => $isRoute('notification')])>
            <i class="ri-circle-fill circle-icon w-auto"></i>
            Notification
          </a>
        </li>
        <li>
          <a href="{{ route('edudash.currencies') }}" @class(['router-link-active router-link-exact-active' => $isRoute('currencies')])>
            <i class="ri-circle-fill circle-icon w-auto"></i>
            Currencies
          </a>
        </li>
        <li>
          <a href="{{ route('edudash.languages') }}" @class(['router-link-active router-link-exact-active' => $isRoute('languages')])>
            <i class="ri-circle-fill circle-icon w-auto"></i>
            Languages
          </a>
        </li>
      </ul>
    </li>
    </ul>
  </div>
</aside>
