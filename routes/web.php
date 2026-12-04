<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Sales\TaskController;
use App\Http\Controllers\Collection\TaskController as CollectionTaskController; // Gunakan alias untuk menghindari konflik


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Rute untuk halaman login
Route::get('/', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);

// Rute untuk logout
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Grup rute yang hanya bisa diakses oleh role 'sales'
// ... rute yang sudah ada di dalam grup sales
Route::middleware(['auth', 'role:sales'])->prefix('sales')->group(function () {
    // Rute utama dashboard
    Route::get('/dashboard', [TaskController::class, 'index'])->name('sales.dashboard');

    // Rute untuk manajemen task
    Route::get('/tasks/create', [TaskController::class, 'create'])->name('sales.tasks.create');
    Route::post('/tasks', [TaskController::class, 'store'])->name('sales.tasks.store');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('sales.tasks.destroy');
    Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('sales.tasks.edit');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('sales.tasks.update');

    // Rute untuk detail task
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('sales.tasks.show');

    // Rute untuk menyetujui dan menolak perpanjangan
    Route::post('/extensions/{extension}/approve', [TaskController::class, 'approveExtension'])->name('sales.extensions.approve');
    Route::post('/extensions/{extension}/reject', [TaskController::class, 'rejectExtension'])->name('sales.extensions.reject');

    
    // Rute baru untuk download file
    Route::get('/files/{file}/download', [TaskController::class, 'downloadFile'])->name('sales.files.download');
});
// Grup rute yang hanya bisa diakses oleh role 'collection'

Route::middleware(['auth', 'role:collection'])->prefix('collection')->group(function () {
    // ... rute yang sudah ada
    Route::get('/dashboard', [CollectionTaskController::class, 'index'])->name('collection.dashboard');
    Route::get('/tasks/{task}', [CollectionTaskController::class, 'show'])->name('collection.tasks.show');
    Route::post('/tasks/{task}/update-status', [CollectionTaskController::class, 'updateStatus'])->name('collection.tasks.updateStatus');

    // Rute untuk meminta perpanjangan
    Route::post('/tasks/{task}/request-extension', [CollectionTaskController::class, 'requestExtension'])->name('collection.tasks.requestExtension');
    // rute untuk memperbarui stage
    Route::post('/tasks/{task}/update-stage', [CollectionTaskController::class, 'updateStage'])->name('collection.tasks.updateStage');
    Route::post('/tasks/{task}/revert-stage', [CollectionTaskController::class, 'revertStage'])->name('collection.tasks.revertStage');
    Route::get('/files/{file}/download', [CollectionTaskController::class, 'downloadFile'])->name('collection.files.download');
    Route::post('/tasks/{task}/upload-file', [CollectionTaskController::class, 'uploadFile'])->name('collection.tasks.uploadFile');
    Route::post('/tasks/{task}/replace-file', [CollectionTaskController::class, 'replaceFile'])->name('collection.tasks.replaceFile');
    Route::post('/tasks/{task}/toggle-priority', [CollectionTaskController::class, 'togglePriority'])->name('collection.tasks.togglePriority');
});