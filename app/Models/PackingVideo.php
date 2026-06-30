<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class PackingVideo extends Model
{
    protected $fillable = [
        'barcode_id',
        'video_path'
    ];
}