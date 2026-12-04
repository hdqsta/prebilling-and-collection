<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Collection\TaskController as CollectionTaskController;
use App\Http\Controllers\Sales\TaskController;
use Illuminate\Support\Facades\Route;

// Auth
Route::get('/', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Admin: mengelola akun user
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('users', UserController::class)->except(['show', 'destroy']);
    Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggleActive');
});

// Sales: membuat & mengelola task, memutuskan perpanjangan
Route::middleware(['auth', 'role:sales'])->prefix('sales')->group(function () {
    Route::get('/dashboard', [TaskController::class, 'index'])->name('sales.dashboard');

    Route::get('/tasks/create', [TaskController::class, 'create'])->name('sales.tasks.create');
    Route::get('/tasks/export-pdf', [TaskController::class, 'exportPdf'])->name('sales.tasks.exportPdf');
    Route::post('/tasks', [TaskController::class, 'store'])->name('sales.tasks.store');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('sales.tasks.show');
    Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('sales.tasks.edit');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('sales.tasks.update');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('sales.tasks.destroy');

    Route::post('/extensions/{extension}/approve', [TaskController::class, 'approveExtension'])->name('sales.extensions.approve');
    Route::post('/extensions/{extension}/reject', [TaskController::class, 'rejectExtension'])->name('sales.extensions.reject');

    Route::get('/files/{file}/download', [TaskController::class, 'downloadFile'])->name('sales.files.download');
});

// Collection: mengerjakan task yang ditugaskan
Route::middleware(['auth', 'role:collection'])->prefix('collection')->group(function () {
    Route::get('/dashboard', [CollectionTaskController::class, 'index'])->name('collection.dashboard');
    Route::get('/tasks/{task}', [CollectionTaskController::class, 'show'])->name('collection.tasks.show');

    Route::post('/tasks/{task}/update-status', [CollectionTaskController::class, 'updateStatus'])->name('collection.tasks.updateStatus');
    Route::post('/tasks/{task}/update-stage', [CollectionTaskController::class, 'updateStage'])->name('collection.tasks.updateStage');
    Route::post('/tasks/{task}/revert-stage', [CollectionTaskController::class, 'revertStage'])->name('collection.tasks.revertStage');
    Route::post('/tasks/{task}/toggle-priority', [CollectionTaskController::class, 'togglePriority'])->name('collection.tasks.togglePriority');
    Route::post('/tasks/{task}/request-extension', [CollectionTaskController::class, 'requestExtension'])->name('collection.tasks.requestExtension');

    Route::get('/files/{file}/download', [CollectionTaskController::class, 'downloadFile'])->name('collection.files.download');
    Route::post('/tasks/{task}/upload-file', [CollectionTaskController::class, 'uploadFile'])->name('collection.tasks.uploadFile');
    Route::post('/tasks/{task}/replace-file', [CollectionTaskController::class, 'replaceFile'])->name('collection.tasks.replaceFile');
});
