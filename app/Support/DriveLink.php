<?php

namespace App\Support;

class DriveLink
{
    public static function extractFolderId(?string $input): ?string
    {
        if (blank($input)) {
            return null;
        }

        $input = trim($input);

        // Jika hanya ID polos (biasanya alphanumeric, dash, underscore, panjang min 10 tanpa protokol/slash)
        if (preg_match('/^[a-zA-Z0-9_-]{10,}$/', $input) && ! str_contains($input, '/') && ! str_contains($input, '.')) {
            return $input;
        }

        // Jika URL
        if (! filter_var($input, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parsed = parse_url($input);
        $host = strtolower($parsed['host'] ?? '');

        if (! in_array($host, ['drive.google.com', 'docs.google.com'], true)) {
            return null;
        }

        $path = $parsed['path'] ?? '';

        // Match /folders/{id} atau /u/{n}/folders/{id}
        if (preg_match('/\/folders\/([a-zA-Z0-9_-]+)/', $path, $matches)) {
            return $matches[1];
        }

        // Match query string id=...
        if (isset($parsed['query'])) {
            parse_str($parsed['query'], $query);
            if (! empty($query['id'])) {
                return $query['id'];
            }
        }

        return null;
    }

    public static function isValidDriveUrl(?string $url): bool
    {
        if (blank($url)) {
            return false;
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parsed = parse_url($url);
        $host = strtolower($parsed['host'] ?? '');

        return in_array($host, ['drive.google.com', 'docs.google.com'], true);
    }

    public static function folderUrl(?string $folderId): ?string
    {
        if (blank($folderId)) {
            return null;
        }

        return "https://drive.google.com/drive/folders/{$folderId}";
    }
}
