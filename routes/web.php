<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\FaultAssignmentController;
use App\Http\Controllers\FaultController;
use App\Http\Controllers\FaultStatusController;
use App\Http\Controllers\FaultTypeController;
use App\Http\Controllers\LabController;
use App\Http\Controllers\LifecycleController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MaintenanceCompletionController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\MaintenanceStartController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('locale/{locale}', LocaleController::class)
    ->whereIn('locale', config('app.supported_locales'))
    ->name('locale.switch');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('labs', LabController::class);
    Route::resource('departments', DepartmentController::class)->except('show');
    Route::resource('devices', DeviceController::class);
    Route::resource('fault-types', FaultTypeController::class)->except('show');
    Route::resource('users', UserController::class)->except('show');

    Route::resource('faults', FaultController::class);
    Route::patch('faults/{fault}/assignment', [FaultAssignmentController::class, 'update'])->name('faults.assignment.update');
    Route::patch('faults/{fault}/status', [FaultStatusController::class, 'update'])->name('faults.status.update');

    Route::resource('maintenances', MaintenanceController::class);
    Route::patch('maintenances/{maintenance}/start', [MaintenanceStartController::class, 'update'])->name('maintenances.start');
    Route::post('maintenances/{maintenance}/completion', [MaintenanceCompletionController::class, 'store'])->name('maintenances.completion.store');

    Route::post('faults/{fault}/comments', [CommentController::class, 'storeForFault'])->name('faults.comments.store');
    Route::post('maintenances/{maintenance}/comments', [CommentController::class, 'storeForMaintenance'])->name('maintenances.comments.store');
    Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::patch('notifications/{notification}', [NotificationController::class, 'update'])->name('notifications.update');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('lifecycle', [LifecycleController::class, 'index'])->name('lifecycle.index');

    Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
    Route::patch('account', [AccountController::class, 'update'])->name('account.update');
    Route::put('account/password', [AccountPasswordController::class, 'update'])->name('account.password.update');
    Route::delete('account', [AccountController::class, 'destroy'])->name('account.destroy');

    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
});
