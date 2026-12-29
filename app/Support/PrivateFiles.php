<?php

namespace App\Support;

use Illuminate\Support\Facades\URL;

/**
 * Tenant KYC papers, photos, signatures and police documents (folders tenant-kyc/, tenants/ and
 * tenant-documents/ of the public disk) are never sent straight from /storage: the web server refuses
 * them (a .htaccess in each folder). Pizi links to them only through a signed link that works for one
 * hour, made here and checked by SecureFileController. Before, anyone who had or guessed a link could
 * open an Aadhaar card, forever.
 */
class PrivateFiles
{
    public const FOLDERS = ['tenant-kyc/', 'tenants/', 'tenant-documents/'];

    public static function isPrivate(?string $path): bool
    {
        $path = ltrim((string) $path, '/');
        foreach (self::FOLDERS as $folder) {
            if (str_starts_with($path, $folder)) {
                return true;
            }
        }

        return false;
    }

    /** A link to a stored file: signed and short-lived for a private file, the plain /storage link otherwise. */
    public static function url(?string $path, int $minutes = 60): ?string
    {
        if (!$path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        $path = ltrim($path, '/');
        if (!self::isPrivate($path)) {
            return url('storage/' . $path);
        }

        // Signed without the host and scheme, so the link holds whatever address the app or CDN uses.
        return url(URL::temporarySignedRoute('secure.file', now()->addMinutes($minutes), ['path' => $path], false));
    }
}
