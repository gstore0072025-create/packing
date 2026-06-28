<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackingVideo extends Model
{
    // Menggunakan tabel packing_videos
    protected $table = 'packing_videos';

    // Kolom yang boleh diisi secara massal
    protected $fillable = ['barcode_id', 'video_path'];
}