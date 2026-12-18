<?php

use App\Http\Controllers\PriceController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// Retail price checker.
Route::get('/', [PriceController::class, 'home'])->name('home');

// Full price list.
Route::get('/prices', [PriceController::class, 'index'])->name('prices.index');

// No authorisation on purpose.
Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
