<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Template EduDash versi Blade (resources/views/edudash, panduan: resources/views/edudash/README.md).
// Alamat sama dengan router.js di template asli, dengan awalan /edudash. Dimuat di dalam grup auth pada web.php.
Route::prefix('edudash')->name('edudash.')->group(function () {
    // Dashboard
    Route::view('/', 'edudash.pages.index.index1')->name('index');
    Route::view('/index-2', 'edudash.pages.index.index2')->name('index-2');
    Route::view('/index-3', 'edudash.pages.index.index3')->name('index-3');
    Route::view('/index-4', 'edudash.pages.index.index4')->name('index-4');
    Route::view('/index-5', 'edudash.pages.index.index5')->name('index-5');

    // Students
    Route::view('/add-new-student', 'edudash.pages.students.add-new-student')->name('add-new-student');
    Route::view('/student-list', 'edudash.pages.students.student-list')->name('student-list');
    Route::view('/suspended-student', 'edudash.pages.students.suspended-student')->name('suspended-student');
    Route::view('/student-category', 'edudash.pages.students.student-category')->name('student-category');
    Route::view('/edit-student', 'edudash.pages.students.edit-student')->name('edit-student');
    Route::view('/student-details', 'edudash.pages.students.student-details')->name('student-details');

    // Teachers
    Route::view('/add-new-teacher', 'edudash.pages.teachers.add-new-teacher')->name('add-new-teacher');
    Route::view('/teacher-list', 'edudash.pages.teachers.teacher-list')->name('teacher-list');
    Route::view('/edit-teacher', 'edudash.pages.teachers.edit-teacher')->name('edit-teacher');
    Route::view('/teacher-details', 'edudash.pages.teachers.teacher-details')->name('teacher-details');
    Route::view('/teacher-timetable', 'edudash.pages.teachers.teacher-timetable')->name('teacher-timetable');

    // Guardians
    Route::view('/add-new-guardian', 'edudash.pages.guardians.add-new-guardian')->name('add-new-guardian');
    Route::view('/guardian-list', 'edudash.pages.guardians.guardian-list')->name('guardian-list');
    Route::view('/edit-guardian', 'edudash.pages.guardians.edit-guardian')->name('edit-guardian');
    Route::view('/guardian-details', 'edudash.pages.guardians.guardian-details')->name('guardian-details');

    // Class
    Route::view('/section-list', 'edudash.pages.class.section-list')->name('section-list');
    Route::view('/subject-list', 'edudash.pages.class.subject-list')->name('subject-list');
    Route::view('/class-list', 'edudash.pages.class.class-list')->name('class-list');
    Route::view('/class-room-list', 'edudash.pages.class.class-room-list')->name('class-room-list');

    // Program Safety
    Route::view('/pengawasan-safety', 'edudash.pages.program-safety.pengawasan-safety')->name('pengawasan-safety');
    Route::view('/performance-bearc', 'edudash.pages.program-safety.performance-bearc')->name('performance-bearc');
    Route::view('/bewell', 'edudash.pages.program-safety.bewell')->name('bewell');
    Route::view('/evaluasi-investigasi', 'edudash.pages.program-safety.evaluasi-investigasi')->name('evaluasi-investigasi');
    Route::view('/evaluasi-tbc', 'edudash.pages.program-safety.evaluasi-tbc')->name('evaluasi-tbc');

    // Examination (contoh template, tidak ada di menu)
    Route::view('/exam', 'edudash.pages.examination.exam-list')->name('exam');
    Route::view('/exam-schedule', 'edudash.pages.examination.exam-schedule-list')->name('exam-schedule');
    Route::view('/exam-result', 'edudash.pages.examination.exam-result')->name('exam-result');

    // Fees
    Route::view('/fees-collect', 'edudash.pages.fees.fees-collection')->name('fees-collect');
    Route::view('/fees-type', 'edudash.pages.fees.fees-type')->name('fees-type');
    Route::view('/fees-group', 'edudash.pages.fees.fees-group')->name('fees-group');
    Route::view('/fees-discount', 'edudash.pages.fees.fees-discount')->name('fees-discount');

    // Attendance
    Route::view('/student-attendance', 'edudash.pages.attendance.student-attendance')->name('student-attendance');
    Route::view('/teacher-attendance', 'edudash.pages.attendance.teacher-attendance')->name('teacher-attendance');
    Route::view('/employee-attendance', 'edudash.pages.attendance.employee-attendance')->name('employee-attendance');

    // Leaves
    Route::view('/leave-types', 'edudash.pages.leaves.leave-types')->name('leave-types');
    Route::view('/leave-request', 'edudash.pages.leaves.leave-request')->name('leave-request');

    // Certificate
    Route::view('/certificate', 'edudash.pages.certificate.certificate')->name('certificate');

    // Library
    Route::view('/books-list', 'edudash.pages.library.books-list')->name('books-list');
    Route::view('/members-list', 'edudash.pages.library.members-list')->name('members-list');
    Route::view('/member-details', 'edudash.pages.library.member-details')->name('member-details');
    Route::view('/issue-return', 'edudash.pages.library.issue-return')->name('issue-return');

    // Accounts
    Route::view('/income-head', 'edudash.pages.accounts.income-head')->name('income-head');
    Route::view('/income-list', 'edudash.pages.accounts.income-list')->name('income-list');
    Route::view('/expense-head', 'edudash.pages.accounts.expense-head')->name('expense-head');
    Route::view('/expense-list', 'edudash.pages.accounts.expense-list')->name('expense-list');
    Route::view('/transaction', 'edudash.pages.accounts.transaction')->name('transaction');

    // HRM
    Route::view('/employee-list', 'edudash.pages.hrm.employee-list')->name('employee-list');
    Route::view('/employee-details', 'edudash.pages.hrm.employee-details')->name('employee-details');
    Route::view('/add-new-employee', 'edudash.pages.hrm.add-employee')->name('add-new-employee');
    Route::view('/payroll', 'edudash.pages.hrm.payroll')->name('payroll');
    Route::view('/designation', 'edudash.pages.hrm.designation')->name('designation');
    Route::view('/department', 'edudash.pages.hrm.department')->name('department');

    // Notice Board
    Route::view('/notice-board', 'edudash.pages.notice-board.notice-board')->name('notice-board');

    // Event
    Route::view('/event', 'edudash.pages.event.event')->name('event');

    // Message
    Route::view('/message', 'edudash.pages.message.message')->name('message');

    // Subscription Plan
    Route::view('/subscription-plan', 'edudash.pages.subscription-plan.subscription-plan')->name('subscription-plan');

    // Role Access
    Route::view('/role-access', 'edudash.pages.role-access.role-access')->name('role-access');

    // Assign Role
    Route::view('/assign-role-plan', 'edudash.pages.assign-role.assign-role')->name('assign-role-plan');

    // Settings
    Route::view('/general', 'edudash.pages.settings.general')->name('general');
    Route::view('/notification', 'edudash.pages.settings.notification')->name('notification');
    Route::view('/currencies', 'edudash.pages.settings.currencies')->name('currencies');
    Route::view('/languages', 'edudash.pages.settings.languages')->name('languages');

    // Authentication
    Route::view('/login', 'edudash.pages.authentication.login')->name('login');
    Route::view('/register', 'edudash.pages.authentication.register')->name('register');
});
