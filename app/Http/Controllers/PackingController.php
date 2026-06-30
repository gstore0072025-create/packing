<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PackingVideo;

class PackingController extends Controller
{
    public function upload(Request $request)
    {
        
        $request->validate([
            'barcode_id' => 'required|string',
            'video' => 'required|file'
        ]);

        $path = $request->file('video')
                        ->store('packing_videos', 'public');

        PackingVideo::create([
            'barcode_id' => $request->barcode_id,
            'video_path' => $path
        ]);

        return response()->json([
            'video_url' => asset('storage/' . $path)
        ]);

   
    }
    
    public function searchVideo(Request $request)
    {
        $resi = $request->query('resi');

        $data = PackingVideo::where('barcode_id', $resi)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($data);
    }
    

    public function history()
    {
        return PackingVideo::orderBy('created_at', 'desc')->get();
    }
}