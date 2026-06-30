<?php

use App\Http\Controllers\PackingController;
use Illuminate\Support\Facades\Route;

// Rute untuk mencari data video lama berdasarkan barcode_id
// Gunakan: /api/search-video?resi=NOMOR_RESI_ANDA
Route::get('/search-video', [PackingController::class, 'search']);

// Rute upload tetap ada
Route::post('/upload-video', [PackingController::class, 'upload']);

