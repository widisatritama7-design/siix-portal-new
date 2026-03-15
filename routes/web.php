<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DCC\DepartmentController;
use App\Http\Controllers\DCC\SubmissionController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/login');
})->name('home');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'can:view dashboard']);
    
Route::middleware(['auth', 'verified'])->group(function () {
    // Route untuk dashbord
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    // Route untuk users
    Route::resource('users', UserController::class);
    Route::resource('roles', RoleController::class);
    Route::resource('permissions', PermissionController::class);
    // Route untuk DCC
    Route::prefix('dcc')->name('dcc.')->middleware(['auth'])->group(function () {
        // Submissions routes
        Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
        Route::post('submissions', [SubmissionController::class, 'store'])->name('submissions.store');
        Route::put('submissions/{submission}', [SubmissionController::class, 'update'])->name('submissions.update');
        Route::delete('submissions/{submission}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');
        // Additional routes
        Route::post('submissions/{submission}/update-status', [SubmissionController::class, 'updateStatus'])
            ->name('submissions.update-status');
        Route::get('widgets/submissions', [SubmissionController::class, 'getWidgetData'])
            ->name('submissions.widgets');
        // BULK ACTIONS ROUTES - Tambahkan ini
        Route::post('submissions/bulk-receive', [SubmissionController::class, 'bulkReceive'])
            ->name('submissions.bulk-receive');
        Route::post('submissions/bulk-distribute', [SubmissionController::class, 'bulkMarkDistributed'])
            ->name('submissions.bulk-distribute');
        Route::post('submissions/bulk-delete', [SubmissionController::class, 'bulkDelete'])
            ->name('submissions.bulk-delete');
        Route::resource('departments', DepartmentController::class);
    });

});

require __DIR__.'/settings.php';
