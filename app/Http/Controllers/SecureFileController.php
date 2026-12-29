<?php

namespace App\Http\Controllers;

use App\Support\PrivateFiles;
use Illuminate\Support\Facades\Storage;

/**
 * Sends one private tenant file (KYC paper, photo, signature, police document) for a signed link made by
 * PrivateFiles::url(). The route checks the signature and the expiry; this checks the file is one of the
 * private ones and really exists.
 */
class SecureFileController extends Controller
{
    private const SHOWN_INLINE = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];

    public function show(string $path)
    {
        $path = ltrim($path, '/');
        abort_if(str_contains($path, '..') || str_contains($path, "\0") || !PrivateFiles::isPrivate($path), 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        $headers = [
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ];

        // A picture or a PDF opens in the browser. Anything else (an old upload from before the type
        // checks) is only downloaded, and can never run as a page on pizi.in.
        if (in_array($disk->mimeType($path), self::SHOWN_INLINE, true)) {
            return $disk->response($path, basename($path), $headers, 'inline');
        }

        return $disk->download($path, basename($path), $headers + ['Content-Security-Policy' => "default-src 'none'; sandbox"]);
    }
}
