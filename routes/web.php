<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/admin', function () {
    return redirect()->route('filament.admin.pages.dashboard');
})->name('admin.dashboard');

require __DIR__ . '/filament-admin.php';
