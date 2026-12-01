<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConcernAdminController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'active', 'maintenance'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/maintenance-log', [ReportController::class, 'index'])->name('log');

    // notification bell
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.json');
    Route::get('/notifications/go/{id}', [NotificationController::class, 'go'])->whereNumber('id')->name('notifications.go');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readall');

    // my account
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::post('/account/avatar', [AccountController::class, 'avatar'])->name('account.avatar');
    Route::post('/account/avatar/remove', [AccountController::class, 'avatarRemove'])->name('account.avatar.remove');
    Route::post('/account/role', [AccountController::class, 'role'])->name('account.role');
    Route::post('/account/password', [AccountController::class, 'password'])->name('account.password');

    // the welcome tour is shown once per account; this remembers that it was shown (the tour itself is in public/js/fx-tour.js)
    Route::post('/tutorial/done', function (\Illuminate\Http\Request $request) {
        \App\Services\TutorialState::markSeen(auth()->user(), (string) $request->input('page', 'dashboard'));
        return response()->json(['ok' => true]);
    })->middleware('role:user,staff')->name('tutorial.done');

    // students and faculty file reports
    Route::middleware('role:user')->group(function () {
        Route::get('/report-issue', [ReportController::class, 'create'])->name('report.create');
        Route::post('/report-issue', [ReportController::class, 'store'])->name('report.store');
        Route::post('/report-issue/many', [ReportController::class, 'storeMany'])->name('report.storeMany');
    });

    // maintenance staff and admin work on tasks
    Route::post('/task-action', [TaskController::class, 'action'])->middleware('role:admin,staff')->name('task.action');

    Route::post('/update-status', [TaskController::class, 'updateStatus'])->middleware('role:admin')->name('task.status');

    // printable report (with audit trail) and CSV export of the Maintenance Log: admins only
    Route::middleware('role:admin')->group(function () {
        Route::get('/maintenance-log/print', [ReportController::class, 'printReport'])->name('log.print');
        Route::get('/maintenance-log/export', [ReportController::class, 'exportCsv'])->name('log.export');
        Route::get('/analytics/print', [DashboardController::class, 'printAnalytics'])->name('analytics.print');
    });

    // Facilities (buildings, floors, rooms, concern types): both the ICTC and the GSO admin
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/facilities', [FacilityController::class, 'index'])->name('admin.facilities');
        Route::get('/admin/facilities/concerns', [ConcernAdminController::class, 'index'])->name('admin.concerns');
        Route::post('/admin/facilities/concerns/save', [ConcernAdminController::class, 'save'])->name('admin.concerns.save');
        Route::post('/admin/facilities/concerns/rooms', [ConcernAdminController::class, 'rooms'])->name('admin.concerns.rooms');
        Route::post('/admin/facilities/concerns/{kind}/{id}/toggle', [ConcernAdminController::class, 'toggle'])
            ->whereIn('kind', ['type', 'item'])->whereNumber('id')->name('admin.concerns.toggle');
        Route::post('/admin/facilities/concerns/{kind}/{id}/delete', [ConcernAdminController::class, 'delete'])
            ->whereIn('kind', ['type', 'item'])->whereNumber('id')->name('admin.concerns.delete');
        Route::get('/admin/facilities/building/{id}', [FacilityController::class, 'show'])->whereNumber('id')->name('admin.facilities.building');
        Route::post('/admin/facilities/save', [FacilityController::class, 'save'])->name('admin.facilities.save');
        Route::post('/admin/facilities/{kind}/{id}/toggle', [FacilityController::class, 'toggle'])
            ->whereIn('kind', ['building', 'floor', 'room'])->whereNumber('id')->name('admin.facilities.toggle');
        Route::post('/admin/facilities/{kind}/{id}/delete', [FacilityController::class, 'delete'])
            ->whereIn('kind', ['building', 'floor', 'room'])->whereNumber('id')->name('admin.facilities.delete');
    });

    // User and Maintenance Staff accounts: ICTC admin only
    Route::middleware('role:accounts')->group(function () {
        // maintenance mode
        Route::get('/admin/maintenance', [MaintenanceController::class, 'index'])->name('admin.maintenance');
        Route::post('/admin/maintenance', [MaintenanceController::class, 'save'])->name('admin.maintenance.save');
        Route::get('/admin/maintenance/preview', [MaintenanceController::class, 'preview'])->name('admin.maintenance.preview');
        // data backup and restore
        Route::get('/admin/backup', [BackupController::class, 'index'])->name('admin.backup');
        Route::get('/admin/backup/download', [BackupController::class, 'download'])->name('admin.backup.download');
        Route::get('/admin/backup/file/{name}', [BackupController::class, 'file'])->name('admin.backup.file');
        Route::post('/admin/backup/restore', [BackupController::class, 'restore'])->name('admin.backup.restore');
        Route::get('/admin/accounts/{type}', [AdminAccountController::class, 'index'])
            ->whereIn('type', ['user', 'staff'])->name('admin.accounts');
        Route::post('/admin/accounts/{type}', [AdminAccountController::class, 'save'])
            ->whereIn('type', ['user', 'staff'])->name('admin.accounts.save');
        Route::get('/admin/accounts/{type}/template', [AdminAccountController::class, 'template'])
            ->whereIn('type', ['user', 'staff'])->name('admin.accounts.template');
        Route::post('/admin/accounts/{type}/import', [AdminAccountController::class, 'import'])
            ->whereIn('type', ['user', 'staff'])->name('admin.accounts.import');
        Route::get('/admin/accounts/{type}/passwords/{token}', [AdminAccountController::class, 'credentials'])
            ->whereIn('type', ['user', 'staff'])->name('admin.accounts.passwords');
        Route::post('/admin/accounts/{type}/{id}/toggle', [AdminAccountController::class, 'toggle'])
            ->whereIn('type', ['user', 'staff'])->whereNumber('id')->name('admin.accounts.toggle');

    });
});