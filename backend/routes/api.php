<?php

use App\Http\Controllers\{
    AuthController,
    UserController,
    DepartmentController,
    WebhookController,
    AttendanceController,
    DashboardController,
    LeaveRequestController,
    StrikeController,
    WarningController,
    HolidayController,
    AppraisalController,
    SalaryController,
};
use Illuminate\Support\Facades\Route;

Route::get('/healthz', fn () => response()->json(['status' => 'ok']));

/* ---------- Auth ---------- */
Route::prefix('auth')->controller(AuthController::class)->group(function () {
    Route::post('/login', 'login');
    Route::post('/admin/login', 'adminLogin');
    Route::post('/refresh', 'refresh');
    Route::post('/forgot-password', 'forgotPassword');
    Route::post('/reset-password', 'resetPassword');

    Route::middleware('jwt')->group(function () {
        Route::get('/nme', 'me');
        Route::post('/first-login-password', 'firstLoginPassword');
        Route::post('/logout', 'logout');
    });
});

/* ---------- Users ---------- */
Route::prefix('user')
    ->controller(UserController::class)
    ->middleware('jwt')
    ->group(function () {
        Route::get('/users', 'getUsers');
        Route::get('/users/{id}', 'getSpecificUser');
        Route::post('/users', 'createUser');
        Route::put('/users/{user}', 'updateUser');
    });

Route::post(
    '/users/{user}/password-reset-email',
    [AuthController::class, 'sendAdminPasswordReset']
)->middleware(['jwt', 'role:admin']);

/* ---------- Departments ---------- */
Route::prefix('departments')
    ->controller(DepartmentController::class)
    ->middleware('jwt')
    ->group(function () {
        Route::get('/', 'getDepartment');
        Route::get('/my', 'getMyDepartment');        // keep above {department}
        Route::get('/{department}', 'getSpecificDepartment');
        Route::post('/', 'createDepartment');
        Route::put('/{department}', 'updateDepartment');
    });

/* ---------- Holidays ---------- */
Route::prefix('holidays')->controller(HolidayController::class)->middleware('jwt')->group(function () {
    Route::get('/', 'index');
    Route::post('/', 'store');
    Route::put('/{holiday}', 'update');
    Route::patch('/{holiday}/archive', 'archive');
    Route::patch('/{holiday}/restore', 'restore');
});

/* ---------- Performance appraisals ---------- */
Route::prefix('appraisals')->controller(AppraisalController::class)->middleware('jwt')->group(function () {
    Route::get('/', 'index');
    Route::get('/my', 'my');
    Route::post('/', 'store');
    Route::put('/{appraisal}', 'update');
});

/* ---------- Salary ---------- */
Route::controller(SalaryController::class)->middleware('jwt')->group(function () {
    Route::get('/salaries', 'index');
    Route::get('/users/{user}/salary-history', 'history');
    Route::post('/users/{user}/salary-changes', 'store');
});

/* ---------- Projects ---------- */
Route::controller(\App\Http\Controllers\ProjectController::class)
    ->middleware('jwt')
    ->group(function () {
        Route::get('/projects/my', 'my');
        Route::get('/projects', 'index');
        Route::post('/projects', 'store');
        Route::get('/projects/{project}', 'show');
        Route::put('/projects/{project}', 'update');
        Route::patch('/projects/{project}/status', 'updateStatus');
        Route::patch('/projects/{project}/archive', 'archive');
        Route::patch('/projects/{project}/restore', 'restore');
        Route::post('/projects/{project}/members', 'addMember');
        Route::delete('/projects/{project}/members/{user}', 'removeMember');
    });

/* ---------- Tasks ---------- */
Route::controller(\App\Http\Controllers\TaskController::class)
    ->middleware('jwt')
    ->group(function () {
        Route::get('/tasks/my', 'my');
        Route::get('/projects/{project}/tasks', 'index');
        Route::post('/projects/{project}/tasks', 'store');
        Route::put('/tasks/{task}', 'update');
        Route::patch('/tasks/{task}/status', 'updateStatus');
        Route::patch('/tasks/{task}/archive', 'archive');
    });

/* ---------- Private project/task attachments ---------- */
Route::controller(\App\Http\Controllers\WorkAttachmentController::class)
    ->middleware('jwt')
    ->group(function () {
        Route::post('/projects/{project}/attachments', 'storeProject');
        Route::delete('/projects/{project}/attachments/{attachment}', 'deleteProject');
        Route::get('/projects/{project}/attachments/{attachment}/download', 'downloadProject');
        Route::get('/projects/{project}/attachments/{attachment}/preview', 'previewProject');

        Route::post('/tasks/{task}/attachments', 'storeTask');
        Route::delete('/tasks/{task}/attachments/{attachment}', 'deleteTask');
        Route::get('/tasks/{task}/attachments/{attachment}/download', 'downloadTask');
        Route::get('/tasks/{task}/attachments/{attachment}/preview', 'previewTask');
    });

/* ---------- Signed face-service callbacks / public attendance scan ---------- */
Route::post('/webhooks/faceRecognition', [WebhookController::class, 'faceRecognition'])
    ->middleware('signature');

Route::post('/attendance/recognize', [AttendanceController::class, 'recognize'])
    ->middleware('signature');
Route::post('/attendance/scan-public', [AttendanceController::class, 'scanPublic'])
    ->middleware('throttle:8,1');

/* ---------- Attendance ---------- */

Route::controller(AttendanceController::class)
    ->middleware('jwt')
    ->group(function () {
        Route::get('/attendance/me/today', 'getMyToday');
        Route::get('/users/{user}/attendance', 'getUserAttendance');
    Route::post('/users/{user}/face-profile', 'enrollFace');

        Route::middleware('role:admin,hr')->group(function () {
            Route::get('/attendance', 'getAttendance');
            Route::put('/attendance/{attendance}', 'updateManual');

            Route::post(
                '/users/{user}/face-profile/reset',
                'resetFaceEnrollment'
            );
        });
    });


/* ---------- Leave requests ---------- */
Route::prefix('leave-requests')
    ->controller(LeaveRequestController::class)
    ->middleware('jwt')
    ->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{id}', 'show');
        Route::put('/{id}', 'update');                // owner edits own
        Route::put('/{id}/cancel', 'cancel');         // owner

        Route::put('/{id}/decision', 'decide')        // HR/admin
            ->middleware('role:admin,hr');

        Route::get('/users/{userId}/leave-requests', 'employeeHistory');                // owner edits own

    });

/* ---------- Warnings ---------- */
Route::prefix('warnings')
    ->controller(WarningController::class)
    ->middleware('jwt')
    ->group(function () {
        Route::get('/my', 'my');                      // keep above {warning} routes
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::patch('/{warning}/revoke', 'revoke');
    });

/* ---------- Strikes ---------- */
Route::prefix('strikes')
    ->controller(StrikeController::class)
    ->middleware('jwt')
    ->group(function () {
        Route::get('/my', 'my');
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::patch('/{strike}/revoke', 'revoke');
    });

    
Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
    ->middleware(['jwt', 'role:admin']);

Route::get('/hr/reports/hr-summary', [DashboardController::class, 'hrSummary'])
    ->middleware(['jwt', 'role:admin,hr']);
Route::get('/employee/dashboard', [DashboardController::class, 'employee'])
    ->middleware('jwt');
Route::get('/employee/access', [DashboardController::class, 'employeeAccess'])
    ->middleware('jwt');
