<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\ItemReportModerationController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemReportController;
use App\Http\Controllers\ItemReportPhotoController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RequestAttachmentController;
use App\Http\Controllers\RequestCommentController;
use App\Http\Controllers\ServiceRequestController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('admin/reports', [ReportController::class, 'index'])->name('admin.reports.index');
    Route::get('admin/reports/export', [ReportController::class, 'export'])->name('admin.reports.export');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('admin/departments', [DepartmentController::class, 'index'])->name('admin.departments.index');
    Route::post('admin/departments', [DepartmentController::class, 'store'])->name('admin.departments.store');
    Route::put('admin/departments/{department}', [DepartmentController::class, 'update'])->name('admin.departments.update');
    Route::post('admin/departments/{department}/toggle-active', [DepartmentController::class, 'toggleActive'])->name('admin.departments.toggle-active');

    Route::get('admin/categories', [CategoryController::class, 'index'])->name('admin.categories.index');
    Route::post('admin/categories', [CategoryController::class, 'store'])->name('admin.categories.store');
    Route::put('admin/categories/{category}', [CategoryController::class, 'update'])->name('admin.categories.update');
    Route::post('admin/categories/{category}/toggle-active', [CategoryController::class, 'toggleActive'])->name('admin.categories.toggle-active');

    Route::get('admin/locations', [LocationController::class, 'index'])->name('admin.locations.index');
    Route::post('admin/locations', [LocationController::class, 'store'])->name('admin.locations.store');
    Route::put('admin/locations/{location}', [LocationController::class, 'update'])->name('admin.locations.update');
    Route::post('admin/locations/{location}/toggle-active', [LocationController::class, 'toggleActive'])->name('admin.locations.toggle-active');

    Route::get('admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::post('admin/users', [UserController::class, 'store'])->name('admin.users.store');
    Route::put('admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
    Route::post('admin/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('admin.users.toggle-active');

    Route::get('admin/lost-found', [ItemReportModerationController::class, 'index'])->name('admin.lost-found.index');
    Route::post('admin/lost-found/{itemReport}/hide', [ItemReportModerationController::class, 'hide'])->name('admin.lost-found.hide');
    Route::post('admin/lost-found/{itemReport}/restore', [ItemReportModerationController::class, 'restore'])->name('admin.lost-found.restore');

    Route::get('lost-found', [ItemReportController::class, 'index'])->name('lost-found.index');
    Route::get('lost-found/create', [ItemReportController::class, 'create'])->name('lost-found.create');
    Route::post('lost-found', [ItemReportController::class, 'store'])->name('lost-found.store');
    Route::get('lost-found/{itemReport}/edit', [ItemReportController::class, 'edit'])->name('lost-found.edit');
    Route::put('lost-found/{itemReport}', [ItemReportController::class, 'update'])->name('lost-found.update');
    Route::get('lost-found/{itemReport}/photo', [ItemReportPhotoController::class, 'show'])->name('lost-found.photo');
    Route::post('lost-found/{itemReport}/close', [ItemReportController::class, 'close'])->name('lost-found.close');
    Route::post('lost-found/{itemReport}/claims', [ItemReportController::class, 'storeClaim'])->name('lost-found.claims.store');
    Route::post('lost-found/{itemReport}/return', [ItemReportController::class, 'markReturned'])->name('lost-found.return');
    Route::get('lost-found/{itemReport}', [ItemReportController::class, 'show'])->name('lost-found.show');

    Route::get('requests', [ServiceRequestController::class, 'index'])->name('requests.index');
    Route::get('requests/create', [ServiceRequestController::class, 'create'])->name('requests.create');
    Route::post('requests', [ServiceRequestController::class, 'store'])->name('requests.store');
    Route::put('requests/{serviceRequest}/assignment', [ServiceRequestController::class, 'assign'])->name('requests.assignment.update');
    Route::patch('requests/{serviceRequest}/status', [ServiceRequestController::class, 'transition'])->name('requests.status.update');
    Route::post('requests/{serviceRequest}/reject', [ServiceRequestController::class, 'reject'])->name('requests.reject');
    Route::post('requests/{serviceRequest}/close', [ServiceRequestController::class, 'close'])->name('requests.close');
    Route::post('requests/{serviceRequest}/reopen', [ServiceRequestController::class, 'reopen'])->name('requests.reopen');
    Route::post('requests/{serviceRequest}/feedback', [ServiceRequestController::class, 'feedback'])->name('requests.feedback.store');
    Route::post('requests/{serviceRequest}/cancel', [ServiceRequestController::class, 'cancel'])->name('requests.cancel');
    Route::post('requests/{serviceRequest}/comments', [RequestCommentController::class, 'store'])->name('requests.comments.store');
    Route::get('requests/{serviceRequest}', [ServiceRequestController::class, 'show'])->name('requests.show');
    Route::put('requests/{serviceRequest}', [ServiceRequestController::class, 'update'])->name('requests.update');
    Route::get('attachments/{attachment}/download', [RequestAttachmentController::class, 'download'])->name('attachments.download');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
