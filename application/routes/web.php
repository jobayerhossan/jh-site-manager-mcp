<?php

use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [WorkspaceController::class, 'dashboard'])->name('dashboard');
    Route::post('workspace/switch', [WorkspaceController::class, 'switch'])->name('workspace.switch');
    Route::get('modules/clients', [InventoryController::class, 'clients'])->name('inventory.clients');
    Route::post('modules/clients', [InventoryController::class, 'storeClient'])->name('inventory.clients.store');
    Route::patch('modules/clients/{client}', [InventoryController::class, 'updateClient'])->whereNumber('client')->name('inventory.clients.update');
    Route::get('modules/websites', [InventoryController::class, 'websites'])->name('inventory.websites');
    Route::post('modules/websites', [InventoryController::class, 'storeWebsite'])->name('inventory.websites.store');
    Route::patch('modules/websites/{website}', [InventoryController::class, 'updateWebsite'])->whereNumber('website')->name('inventory.websites.update');
    Route::get('modules/uptime', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('modules/uptime/{website}', [MonitoringController::class, 'show'])->whereNumber('website')->name('monitoring.show');
    Route::patch('modules/uptime/{website}', [MonitoringController::class, 'configure'])->whereNumber('website')->middleware('throttle:12,1')->name('monitoring.configure');
    Route::get('modules/{module}', [WorkspaceController::class, 'module'])->name('modules.show');
});

require __DIR__.'/settings.php';
