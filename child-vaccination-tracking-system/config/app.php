<?php

declare(strict_types=1);

/**
 * Web URL path prefix for this application (leading slash, no trailing slash), or '' when served from the site root.
 *
 * Leave null to auto-detect: compares realpath(DOCUMENT_ROOT) with this project’s root directory. That matches typical XAMPP layouts:
 * - htdocs/child-vaccination-tracking-system → APP_BASE = '/child-vaccination-tracking-system'
 * - htdocs with project files at root → APP_BASE = ''
 *
 * Set a string only if auto-detection is wrong for your host (symlinks, proxy, or project outside DOCUMENT_ROOT).
 */
$appBaseOverride = null;

if (!defined('APP_BASE')) {
    if ($appBaseOverride !== null) {
        define('APP_BASE', (string) $appBaseOverride);
    } elseif (PHP_SAPI === 'cli' || empty($_SERVER['DOCUMENT_ROOT'])) {
        define('APP_BASE', '');
    } else {
        $doc = realpath($_SERVER['DOCUMENT_ROOT']);
        $root = realpath(dirname(__DIR__));
        if ($doc && $root && str_starts_with($root, $doc)) {
            $rel = str_replace('\\', '/', substr($root, strlen($doc)));
            $rel = trim($rel, '/');
            define('APP_BASE', $rel === '' ? '' : '/' . $rel);
        } else {
            define('APP_BASE', '');
        }
    }
}

function app_base(): string
{
    return rtrim(APP_BASE, '/');
}

/**
 * Build an absolute URL path from the project root.
 */
function url_for(string $path = ''): string
{
    $path = ltrim($path, '/');
    $base = app_base();
    if ($base === '') {
        return '/' . $path;
    }
    return $base . '/' . $path;
}
