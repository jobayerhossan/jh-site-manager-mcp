<?php

use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [WorkspaceController::class, 'dashboard'])->name('dashboard');
    Route::post('workspace/switch', [WorkspaceController::class, 'switch'])->name('workspace.switch');
    Route::get('modules/{module}', [WorkspaceController::class, 'module'])->name('modules.show');
});

require __DIR__.'/settings.php';
