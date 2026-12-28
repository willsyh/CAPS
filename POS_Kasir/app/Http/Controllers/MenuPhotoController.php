<?php

namespace App\Http\Controllers;

use App\Services\ProductImage;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class MenuPhotoController extends Controller
{
    /**
     * Serve a menu photo that is stored in the database.
     */
    public function show(string $file): Response
    {
        $photo = DB::table('menu_photos')->where('path', ProductImage::DIRECTORY.'/'.$file)->first();

        abort_if($photo === null, 404);

        // Every upload gets a new random name, so a URL never changes content.
        return response((string) base64_decode($photo->contents), 200, [
            'Content-Type' => $photo->mime,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
