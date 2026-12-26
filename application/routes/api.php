<?php

use App\Http\Controllers\WordpressConnectorController;
use Illuminate\Support\Facades\Route;

Route::post('wordpress/pair', [WordpressConnectorController::class, 'pair'])->middleware('throttle:10,1');
Route::post('wordpress/snapshot', [WordpressConnectorController::class, 'sync'])->middleware('throttle:30,1');
