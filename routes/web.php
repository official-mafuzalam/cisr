<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\RequestAttachmentController;
use App\Http\Controllers\ServiceRequestController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::post('admin/users', [UserController::class, 'store'])->name('admin.users.store');
    Route::put('admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
    Route::post('admin/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('admin.users.toggle-active');

    Route::get('requests', [ServiceRequestController::class, 'index'])->name('requests.index');
    Route::get('requests/create', [ServiceRequestController::class, 'create'])->name('requests.create');
    Route::post('requests', [ServiceRequestController::class, 'store'])->name('requests.store');
    Route::get('requests/{serviceRequest}', [ServiceRequestController::class, 'show'])->name('requests.show');
    Route::put('requests/{serviceRequest}', [ServiceRequestController::class, 'update'])->name('requests.update');
    Route::get('attachments/{attachment}/download', [RequestAttachmentController::class, 'download'])->name('attachments.download');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
