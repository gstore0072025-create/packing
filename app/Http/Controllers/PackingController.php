<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PackingVideo;

class PackingController extends Controller
{
    public function upload(Request $request)
{
    $path = $request->file('video')
                    ->store('packing_videos', 'public');

    $video = PackingVideo::create([
        'barcode_id' => $request->barcode_id,
        'video_path' => $path
    ]);

    return response()->json([
        'success' => true,
        'video_path' => $path,
        'video_url' => asset('storage/' . $path)
    ]);
}

}