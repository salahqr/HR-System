<?php

use Illuminate\Support\Facades\Route;

Route::name('terviq.')->group(function () {
    Route::view('/', 'landing')->name('home');
    Route::view('/landing-original', 'landing')->name('landing.original');
    Route::view('/login', 'auth.login')->name('login');
    Route::view('/admin/login', 'auth.admin-login')->name('admin.login');
    Route::view('/login/admin', 'auth.login', ['loginRole' => 'admin'])->name('login.admin');
    Route::view('/login/hr', 'auth.login', ['loginRole' => 'hr'])->name('login.hr');
    Route::view('/login/employee', 'auth.login', ['loginRole' => 'employee'])->name('login.employee');
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::view('/reset-password', 'auth.reset-password')->name('password.reset');

    Route::prefix('hr')->name('hr.')->group(function () {
        Route::view('/dashboard', 'hr.dashboard')->name('dashboard');
    });

    Route::prefix('employee')->name('employee.')->group(function () {
    Route::view('/dashboard', 'employee.dashboard')->name('dashboard');
    Route::view('/appraisals', 'employee.appraisals')->name('appraisals');
    Route::view('/projects', 'employee.Projects')->name('projects');
    Route::view('/profile',   'employee.Profile')->name('profile');
});

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::view('/dashboard', 'admin.dashboard')->name('dashboard');
        Route::view('/users', 'admin.users')->name('users.index');
        Route::get('/users/create', fn () => redirect()->route('terviq.admin.users.index', ['create' => 1]))->name('users.create');
        Route::view('/users/{id}', 'admin.user-profile')->name('users.show');
        Route::view('/departments', 'admin.departments')->name('departments.index');
        Route::view('/holidays', 'admin.holidays')->name('holidays.index');
        Route::view('/appraisals', 'admin.appraisals')->name('appraisals.index');
        Route::view('/salaries', 'admin.salaries')->name('salaries.index');
        Route::view('/attendance', 'admin.attendance')->name('attendance.index');
        Route::view('/leave-requests', 'admin.leave-requests')->name('leave-requests.index');
        Route::view('/projects', 'admin.projects')->name('projects.index');
        Route::view('/projects/{id}', 'admin.project-show')->name('projects.show');
        Route::view('/discipline', 'admin.discipline')->name('discipline.index');
    });
});

Route::fallback(function () {
    if (request()->expectsJson()) {
        return response()->json(['message' => 'Not found.'], 404);
    }

    return response()->view('errors.404', [], 404);
})->name('terviq.not-found');
