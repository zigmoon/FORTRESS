<?php

declare(strict_types=1);

/**
 * Router for PHP's built-in server (development and smoke tests only).
 * Apache uses .htaccess; this file mirrors the important protections.
 */

$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = parse_url($uri, PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';
$path = '/' . ltrim($path, '/');

// Private directories.
if (preg_match('#^/(app|storage|plugins|docs|tests)(/|$)#', $path) === 1) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

// Dotfiles, except the security.txt well-known location.
if (str_contains($path, '/.') && !str_starts_with($path, '/.well-known/')) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

        if (str_contains($path, '..') || str_contains($path, "\0")) {
    http_response_code(400);
    echo 'Bad request';
    return true;
}

$root = dirname(__DIR__);
$candidate = $root . $path;

if ($path !== '/') {
            if (is_dir($candidate)) {
                http_response_code(403);
                echo 'Forbidden';
                return true;
            }
            if (is_file($candidate)) {
                // Sensitive file extensions are never served, even if they exist.
                if (preg_match('#\.(?:md|json|lock|log|sql|db|sqlite|ini|dist|bak|sh|yml|yaml|neon|xml)$#i', $path) === 1) {
                    http_response_code(403);
                    echo 'Forbidden';
                    return true;
                }
                return false;
            }
        }

        require $root . '/index.php';
