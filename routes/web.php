<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PackingController;

// Halaman utama
Route::get('/', function () {
    return view('packing-cam');
});

// Upload video
Route::post('/upload-video', [PackingController::class, 'upload']);

// Riwayat video
Route::get('/packing-history', [PackingController::class, 'history']);

