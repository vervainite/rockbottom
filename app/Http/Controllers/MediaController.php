<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    private const PRODUCT = '/^[a-z0-9-]+-[a-f0-9]{8}\.webp$/';
    private const PROFILE = '/^u\d+-(?:avatar|cover)-[a-f0-9]{8}\.webp$/';

    public function __invoke(string $file): Response
    {
        $file = basename($file);
        $isProfile = (bool) preg_match(self::PROFILE, $file);
        if (!$isProfile && !preg_match(self::PRODUCT, $file)) {
            abort(404);
        }

        $dir = $isProfile ? 'assets/images/profiles' : 'assets/images/products';
        $path = public_path($dir . '/' . $file);
        if (is_file($path)) {
            return response()->file($path, [
                'Cache-Control' => 'public, max-age=31536000, immutable',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $row = DB::table('media')->where('filename', $file)->first(['mime', 'data']);
        if ($row === null) {
            if (!$isProfile) {
                return response()->file(public_path('assets/images/products/mystery-box.png'), [
                    'Cache-Control' => 'public, max-age=3600',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
            abort(404);
        }

        $data = $row->data;
        if (is_resource($data)) {
            $data = (string) stream_get_contents($data);
        }
        $data = (string) $data;

        return response($data, 200, [
            'Content-Type' => (string) $row->mime,
            'Content-Length' => (string) strlen($data),
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
