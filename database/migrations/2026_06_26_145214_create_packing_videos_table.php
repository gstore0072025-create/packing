<?php

public function up(): void
{
    Schema::create('packing_videos', function (Blueprint $table) {
        $table->id();
        $table->string('barcode_id');
        $table->string('video_path');
        $table->timestamps(); // Ini otomatis menyimpan tanggal & jam record
    });
}
Lalu jalankan `php artisan migrate`.

#### 2. Buat Controller
Jalankan: `php artisan make:controller PackingController`
```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PackingController extends Controller
{
    public function upload(Request $request)
    {
        $request->validate([
            'barcode_id' => 'required|string',
            'video' => 'required|file|mimetypes:video/webm,video/mp4'
        ]);

        // Simpan file video ke storage/app/public/videos
        $file = $request->file('video');
        $filename = $request->barcode_id . '_' . time() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('videos', $filename, 'public');

        // Simpan data ke MySQL
        DB::table('packing_videos')->insert([
            'barcode_id' => $request->barcode_id,
            'video_path' => $path,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'Video berhasil disimpan']);
    }
}
*(Jangan lupa jalankan `php artisan storage:link` agar file video bisa diakses)*

#### 3. Tambahkan Route (di `routes/web.php` atau `routes/api.php`)
```php
use App\Http\Controllers\PackingController;

// Route untuk menampilkan halaman (tempatkan kode HTML dari atas di file blade ini)
Route::get('/packing', function () {
    return view('packing-cam'); 
});

// Route untuk menerima video
Route::post('/api/upload-video', [PackingController::class, 'upload']);

#### 4. Hubungkan Frontend ke Backend
Pada file HTML yang saya berikan di atas, cari baris **"CONTOH KODE UNTUK UPLOAD KE LARAVEL (AJAX/FETCH)"** di bagian bawah, hapus tanda komentar `/* ... */`, dan pastikan Anda meletakkan tag `<meta name="csrf-token" content="{{ csrf_token() }}">` di bagian `<head>` agar Laravel mengizinkan proses upload tersebut.

**Catatan Penting untuk Produksi:** Agar kamera berfungsi di HP (Android/iOS) atau komputer pengguna, aplikasi web Laravel Anda **harus dijalankan menggunakan HTTPS (SSL)**. Browser modern memblokir akses kamera jika tidak menggunakan koneksi aman (kecuali jika diakses dari `localhost`).