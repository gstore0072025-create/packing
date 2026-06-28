<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PackingController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Halaman utama (langsung ke packing cam)
Route::get('/', function () {
    return view('packing-cam');
});

// Alternatif akses halaman packing
Route::get('/packing', function () {
    return view('packing-cam');
});

// Upload video dari frontend ke controller
Route::post('/upload-video', [PackingController::class, 'upload']);

// (Opsional) kalau nanti pakai resource controller
// Route::resource('packing', PackingController::class);